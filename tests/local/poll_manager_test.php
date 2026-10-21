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
 * Tests for the voting lifecycle of a quickpoll.
 *
 * @package    mod_quickpoll
 * @category   test
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_quickpoll\local;

use mod_quickpoll\exception\poll_exception;

/**
 * Tests for poll_manager::submit_vote().
 *
 * @covers \mod_quickpoll\local\poll_manager
 */
final class poll_manager_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The enrolled student who votes. */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/quickpoll/tests/fixtures/recording_lock_factory.php');
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Inserts a row, filling every required column the test does not care about.
     *
     * @param string $table The table, without prefix.
     * @param array $values The columns the test sets.
     * @return int The new id.
     */
    private function insert_row(string $table, array $values): int {
        global $DB;

        $row = [];
        foreach ($DB->get_columns($table) as $name => $column) {
            if ($column->auto_increment) {
                continue;
            }
            if (array_key_exists($name, $values)) {
                $row[$name] = $values[$name];
            } else if ($column->not_null && !$column->has_default) {
                $row[$name] = in_array($column->meta_type, ['C', 'X'], true) ? 'x' : 0;
            }
        }

        return $DB->insert_record($table, (object) $row);
    }

    /**
     * Creates a poll with one question and two options, and a manager for it.
     *
     * @param array $overrides Poll field overrides.
     * @return array [manager, poll, question id, [option ids]]
     */
    private function create_poll(array $overrides = []): array {
        global $DB;

        $module = $this->getDataGenerator()->create_module('quickpoll', array_merge(
            ['course' => $this->course->id],
            $overrides
        ));
        $poll = $DB->get_record('quickpoll', ['id' => $module->id], '*', MUST_EXIST);
        $questionid = $this->insert_row('quickpoll_questions', ['pollid' => $poll->id]);
        $options = [
            $this->insert_row('quickpoll_options', ['questionid' => $questionid]),
            $this->insert_row('quickpoll_options', ['questionid' => $questionid]),
        ];

        return [new poll_manager($poll, \context_module::instance($module->cmid)), $poll, $questionid, $options];
    }

    /**
     * The duplicate check and the insert sit between the acquire and the release of the voter's lock.
     * PHPUnit cannot race two submissions; what it shows is the order of the locks, which is what makes a
     * second simultaneous submission wait for the first row before it looks for an earlier vote.
     *
     * @return void
     */
    public function test_a_vote_is_checked_and_stored_under_the_voters_lock(): void {
        [$manager, $poll, $questionid, $options] = $this->create_poll();
        \mod_quickpoll_recording_lock_factory::install();

        $manager->submit_vote((int) $this->student->id, $questionid, $options[0], false);

        $key = 'vote_' . $poll->id . '_' . $this->student->id;
        $events = \mod_quickpoll_recording_lock_factory::events_for('mod_quickpoll');
        $this->assertSame(["acquire {$key}", "release {$key}"], $events);
    }

    /**
     * When the voter's lock cannot be had the vote is refused and nothing is stored; the same vote goes
     * through once the lock is free.
     *
     * @return void
     */
    public function test_a_busy_lock_stores_nothing_and_the_vote_can_be_retried(): void {
        global $DB;

        [$manager, $poll, $questionid, $options] = $this->create_poll();
        \mod_quickpoll_recording_lock_factory::install(
            ['mod_quickpoll/vote_' . $poll->id . '_' . $this->student->id]
        );

        try {
            $manager->submit_vote((int) $this->student->id, $questionid, $options[0], false);
            $this->fail('A vote that cannot take the lock must be refused.');
        } catch (poll_exception $exception) {
            $this->assertSame('errorvotebusy', $exception->errorcode);
        }
        $this->assertSame(0, $DB->count_records('quickpoll_answers'));

        \mod_quickpoll_recording_lock_factory::install();
        $manager->submit_vote((int) $this->student->id, $questionid, $options[0], false);
        $this->assertSame(1, $DB->count_records('quickpoll_answers'));
    }

    /**
     * Two submissions that reach the server one after the other, the case the lock turns the simultaneous
     * one into: the second finds the first and is refused, so the vote is counted once.
     *
     * @return void
     */
    public function test_a_second_vote_for_the_same_question_is_refused(): void {
        global $DB;

        [$manager, , $questionid, $options] = $this->create_poll();
        $manager->submit_vote((int) $this->student->id, $questionid, $options[0], false);

        try {
            $manager->submit_vote((int) $this->student->id, $questionid, $options[1], false);
            $this->fail('A second vote for the same question must be refused.');
        } catch (poll_exception $exception) {
            $this->assertSame('errorvoteduplicate', $exception->errorcode);
        }
        $this->assertSame(1, $DB->count_records('quickpoll_answers'));
    }

    /**
     * A multiple-choice poll accepts different options of the same question and refuses the same one twice.
     *
     * @return void
     */
    public function test_a_multiple_choice_poll_accepts_each_option_once(): void {
        global $DB;

        [$manager, , $questionid, $options] = $this->create_poll(['allowmultiple' => 1]);
        $manager->submit_vote((int) $this->student->id, $questionid, $options[0], false);
        $manager->submit_vote((int) $this->student->id, $questionid, $options[1], false);

        try {
            $manager->submit_vote((int) $this->student->id, $questionid, $options[0], false);
            $this->fail('The same option must not be counted twice.');
        } catch (poll_exception $exception) {
            $this->assertSame('errorvoteduplicate', $exception->errorcode);
        }
        $this->assertSame(2, $DB->count_records('quickpoll_answers'));
    }
}
