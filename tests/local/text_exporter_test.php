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

/**
 * Tests that the question and option texts are escaped exactly once.
 *
 * @package    mod_quickpoll
 * @category   test
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_quickpoll\local;

/**
 * A question or option with an ampersand must reach the page escaped once: format_string() already
 * returns HTML, so the double-mustache tag of the widget would print "&amp;amp;".
 *
 * @package    mod_quickpoll
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_quickpoll\local\poll_exporter
 * @covers     \mod_quickpoll\local\text
 */
final class text_exporter_test extends \advanced_testcase {
    /**
     * Data provider: the two values of formatstringstriptags.
     *
     * @return array
     */
    public static function striptags_provider(): array {
        return ['strip tags on' => [1], 'strip tags off' => [0]];
    }

    /**
     * Builds a poll whose question and option are named with an ampersand, and a student who may see it.
     *
     * @return array [poll, context, student, course module id]
     */
    private function create_poll(): array {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $module = $this->getDataGenerator()->create_module('quickpoll', ['course' => $course->id, 'showresults' => 1]);
        $poll = $DB->get_record('quickpoll', ['id' => $module->id], '*', MUST_EXIST);
        $questionid = $DB->insert_record('quickpoll_questions', (object) [
            'pollid' => $poll->id, 'questiontext' => 'Q & A > 3', 'sortorder' => 0, 'timecreated' => time(),
        ]);
        $DB->insert_record('quickpoll_options', (object) [
            'questionid' => $questionid, 'optiontext' => 'Tom & Jerry', 'sortorder' => 0,
        ]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        return [$poll, \context_module::instance($module->cmid), $student, (int) $module->cmid];
    }

    /**
     * The widget shows the question and the option escaped once.
     *
     * @dataProvider striptags_provider
     * @param int $striptags Value of formatstringstriptags.
     */
    public function test_widget_escapes_the_texts_once(int $striptags): void {
        global $PAGE;

        $this->resetAfterTest();
        set_config('formatstringstriptags', $striptags);
        [$poll, $context, $student, $cmid] = $this->create_poll();

        $data = poll_exporter::export_widget($poll, $cmid, $context, (int) $student->id);
        $html = $PAGE->get_renderer('core')->render_from_template('mod_quickpoll/poll_widget', $data);

        $this->assertSame('Q & A > 3', $data['questions'][0]['text']);
        $this->assertStringContainsString('Q &amp; A &gt; 3', $html);
        $this->assertStringContainsString('Tom &amp; Jerry', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * The results payload carries the same plain texts.
     *
     * @dataProvider striptags_provider
     * @param int $striptags Value of formatstringstriptags.
     */
    public function test_results_carry_plain_texts(int $striptags): void {
        $this->resetAfterTest();
        set_config('formatstringstriptags', $striptags);
        [$poll, $context, , $cmid] = $this->create_poll();
        $this->setAdminUser();

        $results = poll_exporter::export_results($poll, $cmid, $context, true);

        $this->assertSame('Q & A > 3', $results['questions'][0]['text']);
        $this->assertSame('Tom & Jerry', $results['questions'][0]['options'][0]['text']);
    }
}
