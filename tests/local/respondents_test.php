<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_quickpoll\local;

/**
 * Who voted for each option is shown to teachers, and to students only when the teacher chose to.
 *
 * Every user is enrolled in the course with an ordinary role, as on a real site: a capability given
 * through a system role would hide a check made in the wrong context.
 *
 * @package    mod_quickpoll
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_quickpoll\local\result_aggregator
 * @covers     \mod_quickpoll\local\poll_exporter
 * @covers     \mod_quickpoll\local\anonymous_helper
 */
final class respondents_test extends \advanced_testcase {
    /**
     * Builds a poll with one question and one option, a voter who voted, and a classmate.
     *
     * @param array $settings Poll settings.
     * @param bool $anonymous Whether the voter asks to hide their identity.
     * @return array [poll, context, course module id, voter, classmate, course]
     */
    private function create_poll_with_vote(array $settings = [], bool $anonymous = false): array {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('quickpoll', ['course' => $course->id] + $settings);
        $poll = $DB->get_record('quickpoll', ['id' => $module->id], '*', MUST_EXIST);
        $context = \context_module::instance($module->cmid);
        $questionid = $DB->insert_record('quickpoll_questions', (object) [
            'pollid' => $poll->id, 'questiontext' => 'How do you feel today?', 'sortorder' => 0, 'timecreated' => time(),
        ]);
        $optionid = $DB->insert_record('quickpoll_options', (object) [
            'questionid' => $questionid, 'optiontext' => 'Sad', 'sortorder' => 0,
        ]);

        $voter = $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Ana', 'lastname' => 'Voter']);
        $DB->set_field('user', 'picture', 1, ['id' => $voter->id]);
        $classmate = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $this->setUser($voter);
        (new poll_manager($poll, $context))->submit_vote((int) $voter->id, $questionid, $optionid, $anonymous);

        return [$poll, $context, (int) $module->cmid, $voter, $classmate, $course];
    }

    /**
     * Returns the respondents the current user receives for the only option of the poll.
     *
     * @param \stdClass $poll The poll.
     * @param \context_module $context The module context.
     * @param int $cmid The course module id.
     * @return array
     */
    private function respondents_seen(\stdClass $poll, \context_module $context, int $cmid): array {
        $results = poll_exporter::export_results($poll, $cmid, $context, true);
        return $results['questions'][0]['options'][0]['respondents'];
    }

    /**
     * By default a classmate sees how many voted for an option, but not who.
     */
    public function test_classmate_sees_the_count_but_not_who_voted(): void {
        $this->resetAfterTest();
        [$poll, $context, $cmid, , $classmate] = $this->create_poll_with_vote();

        $this->setUser($classmate);
        $results = poll_exporter::export_results($poll, $cmid, $context, true);

        $this->assertSame(1, $results['questions'][0]['options'][0]['count']);
        $this->assertSame([], $results['questions'][0]['options'][0]['respondents']);
    }

    /**
     * Teachers, editing or not, see who voted even when the names are not shown to students.
     */
    public function test_teachers_see_who_voted(): void {
        $this->resetAfterTest();
        [$poll, $context, $cmid, , , $course] = $this->create_poll_with_vote();

        foreach (['editingteacher', 'teacher'] as $role) {
            $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));
            $respondents = $this->respondents_seen($poll, $context, $cmid);
            $this->assertCount(1, $respondents, $role);
            $this->assertSame('Ana Voter', $respondents[0]['fullname'], $role);
        }
    }

    /**
     * When the teacher shows the names to students, a classmate sees who voted.
     */
    public function test_classmate_sees_who_voted_when_the_teacher_shows_names(): void {
        $this->resetAfterTest();
        [$poll, $context, $cmid, , $classmate] = $this->create_poll_with_vote(['showrespondents' => 1]);

        $this->setUser($classmate);
        $respondents = $this->respondents_seen($poll, $context, $cmid);

        $this->assertCount(1, $respondents);
        $this->assertFalse($respondents[0]['anonymous']);
        $this->assertSame('Ana Voter', $respondents[0]['fullname']);
    }

    /**
     * An anonymous vote stays hidden from a classmate and is labelled for screen readers.
     */
    public function test_anonymous_vote_is_hidden_from_classmates_and_labelled(): void {
        $this->resetAfterTest();
        [$poll, $context, $cmid, , $classmate] = $this->create_poll_with_vote(
            ['showrespondents' => 1, 'anonymous' => 1],
            true
        );

        $this->setUser($classmate);
        $respondents = $this->respondents_seen($poll, $context, $cmid);

        $this->assertCount(1, $respondents);
        $this->assertTrue($respondents[0]['anonymous']);
        $this->assertSame('', $respondents[0]['pictureurl']);
        $this->assertSame(get_string('anonymousvote', 'mod_quickpoll'), $respondents[0]['fullname']);
    }

    /**
     * The voter's picture is linked without a token: a token URL only makes sense in the mobile app.
     */
    public function test_picture_url_carries_no_token(): void {
        $this->resetAfterTest();
        [$poll, $context, $cmid, , , $course] = $this->create_poll_with_vote();

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $respondents = $this->respondents_seen($poll, $context, $cmid);

        $this->assertStringContainsString('/pluginfile.php/', $respondents[0]['pictureurl']);
        $this->assertStringNotContainsString('tokenpluginfile.php', $respondents[0]['pictureurl']);
    }

    /**
     * A voter is told that classmates see the name only when the teacher shows the names, and the
     * choice to hide it is offered only then.
     */
    public function test_voter_is_told_when_classmates_see_the_name(): void {
        $this->resetAfterTest();
        $cases = [
            'names hidden' => [['anonymous' => 1], false, false],
            'names shown' => [['showrespondents' => 1], true, false],
            'names shown, anonymity allowed' => [['showrespondents' => 1, 'anonymous' => 1], true, true],
        ];
        foreach ($cases as $name => [$settings, $notice, $toggle]) {
            [$poll, $context, $cmid, , $classmate] = $this->create_poll_with_vote($settings);
            $this->setUser($classmate);

            $data = poll_exporter::export_widget($poll, $cmid, $context, (int) $classmate->id);

            $this->assertSame($notice, $data['respondentsvisible'], $name);
            $this->assertSame($toggle, $data['hasanonymous'], $name);
        }
    }
}
