<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace quiz_paper;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;

/**
 * Tests for the Paper quiz manager.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quiz_paper\manager
 */
final class manager_test extends \advanced_testcase {
    /**
     * Make a quiz with a mix of question types.
     *
     * @param array $qtypes list of [qtype, which].
     * @return array [quiz_settings, course, student]
     */
    protected function make_quiz(array $qtypes): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $quizgen = $generator->get_plugin_generator('mod_quiz');
        $quiz = $quizgen->create_instance(['course' => $course->id, 'questionsperpage' => 0, 'grade' => 100,
            'sumgrades' => 0, 'shuffleanswers' => 1, 'preferredbehaviour' => 'deferredfeedback']);
        $qgen = $generator->get_plugin_generator('core_question');
        $cat = $qgen->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        foreach ($qtypes as [$qtype, $which]) {
            $question = $qgen->create_question($qtype, $which, ['category' => $cat->id]);
            quiz_add_quiz_question($question->id, $quiz, 0, 1);
        }
        quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        return [quiz_settings::create($quiz->id), $course, $student];
    }

    /**
     * Post data that answers every question of a version correctly, as the entry form would send it.
     *
     * @param manager $manager
     * @param \stdClass $version
     * @return array
     */
    protected function correct_post(manager $manager, \stdClass $version): array {
        $quba = $manager->load_template($version);
        $post = [];
        foreach ($manager->get_paper_slots($version, $quba) as $info) {
            $qa = $quba->get_question_attempt($info->slot);
            $correct = $qa->get_question()->get_correct_response();
            if (in_array($info->kind, [manager::KIND_SINGLE, manager::KIND_MULTI, manager::KIND_TRUEFALSE])) {
                $post['paper_' . $info->slot] = manager::letters_for_response($info->kind, $correct);
            } else if ($info->kind === manager::KIND_RENDER) {
                foreach ($correct as $name => $value) {
                    $post[$qa->get_field_prefix() . $name] = $value;
                }
            }
        }
        return $post;
    }

    public function test_parse_letters(): void {
        $this->assertSame(['answer' => 1], manager::parse_letters(manager::KIND_SINGLE, 4, 'b'));
        $this->assertSame(['answer' => 2], manager::parse_letters(manager::KIND_SINGLE, 4, ' 3 '));
        $this->assertNull(manager::parse_letters(manager::KIND_SINGLE, 4, 'E'));
        $this->assertNull(manager::parse_letters(manager::KIND_SINGLE, 4, 'AB'));
        $this->assertSame([], manager::parse_letters(manager::KIND_SINGLE, 4, ''));
        $this->assertSame(['choice0' => 1, 'choice2' => 1], manager::parse_letters(manager::KIND_MULTI, 4, 'a, c'));
        $this->assertSame(['answer' => 1], manager::parse_letters(manager::KIND_TRUEFALSE, 2, 'true'));
        $this->assertSame(['answer' => 0], manager::parse_letters(manager::KIND_TRUEFALSE, 2, 'f'));
        $this->assertNull(manager::parse_letters(manager::KIND_TRUEFALSE, 2, 'x'));
        $this->assertSame('C', manager::letters_for_response(manager::KIND_SINGLE, ['answer' => 2]));
        $this->assertSame('AD', manager::letters_for_response(manager::KIND_MULTI, ['choice0' => 1, 'choice3' => 1]));
    }

    public function test_versions_and_correct_paper_attempt(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$quizobj, , $student] = $this->make_quiz([
            ['truefalse', 'true'],
            ['multichoice', 'one_of_four'],
            ['multichoice', 'two_of_four'],
            ['shortanswer', 'frogtoad'],
            ['essay', 'plain'],
        ]);
        $manager = new manager($quizobj);
        $manager->create_versions(3);
        $versions = array_values($manager->get_versions());
        $this->assertCount(3, $versions);
        $this->assertSame(['A', 'B', 'C'], array_column($versions, 'code'));

        $version = $versions[1];
        $kinds = array_column($manager->get_paper_slots($version, $manager->load_template($version)), 'kind');
        $this->assertSame([manager::KIND_TRUEFALSE, manager::KIND_SINGLE, manager::KIND_MULTI,
            manager::KIND_RENDER, manager::KIND_MANUAL], $kinds);

        $post = $this->correct_post($manager, $version);
        $post['papermark_5'] = '0.5';
        [$responses, $errors, $marks] = $manager->responses_from_post($version, $post);
        $this->assertSame([], $errors);
        $this->assertEquals([5 => 0.5], $marks);
        $entry = $manager->submit_paper_attempt($version, $student->id, $responses, $USER->id, null, $marks);

        $attempt = $DB->get_record('quiz_attempts', ['id' => $entry->attemptid]);
        $this->assertEquals($student->id, $attempt->userid);
        $this->assertEquals(quiz_attempt::FINISHED, $attempt->state);
        $this->assertEquals(0, $attempt->preview);
        $this->assertEquals($version->layout, $attempt->layout);

        // Everything right; the essay got the teacher's mark from the paper.
        $attemptobj = quiz_attempt::create($attempt->id);
        $quba = $attemptobj->get_question_usage();
        foreach ([1, 2, 3, 4] as $slot) {
            $this->assertEquals($quba->get_question_max_mark($slot), $quba->get_question_mark($slot), "slot $slot");
        }
        $this->assertEquals(0.5, $quba->get_question_mark(5));
        $expected = 0;
        foreach ([1, 2, 3, 4] as $slot) {
            $expected += $quba->get_question_max_mark($slot);
        }
        $this->assertEquals($expected + 0.5, $attempt->sumgrades);

        // A mark above the maximum is refused.
        [, $errors] = $manager->responses_from_post($version, ['papermark_5' => '99']);
        $this->assertSame([5], $errors);

        // Same answer order as the printed version.
        $template = $manager->load_template($version);
        $this->assertSame(
            $template->get_question_attempt(2)->get_step(0)->get_qt_var('_order'),
            $quba->get_question_attempt(2)->get_step(0)->get_qt_var('_order')
        );

        $this->assertTrue($manager->has_entry($student->id));
        $summary = $manager->summarise_attempt($attempt->uniqueid, $attempt->layout);
        $this->assertCount(5, $summary);
        $this->assertSame('T', $summary[0][1]);
    }

    public function test_unreadable_and_blank_answers(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$quizobj, , $student] = $this->make_quiz([
            ['multichoice', 'one_of_four'],
            ['truefalse', 'true'],
        ]);
        $manager = new manager($quizobj);
        $manager->create_versions(1);
        $version = current($manager->get_versions());
        $slots = $manager->get_paper_slots($version, $manager->load_template($version));

        [, $errors] = $manager->responses_from_post($version, ['paper_' . $slots[0]->slot => 'Z']);
        $this->assertSame([1], $errors);

        // Blank paper: attempt is still made, with zero marks.
        [$responses, $errors] = $manager->responses_from_post($version, []);
        $this->assertSame([], $responses);
        $entry = $manager->submit_paper_attempt($version, $student->id, $responses, $USER->id);
        $attempt = $DB->get_record('quiz_attempts', ['id' => $entry->attemptid]);
        $this->assertEquals(quiz_attempt::FINISHED, $attempt->state);
        $this->assertEquals(0, $attempt->sumgrades);

        $manager->delete_entry($entry->id);
        $this->assertFalse($DB->record_exists('quiz_attempts', ['id' => $entry->attemptid]));
        $this->assertFalse($manager->has_entry($student->id));
    }

    public function test_formulas_random_values_match_paper(): void {
        global $DB, $USER;
        if (!\question_bank::is_qtype_installed('formulas')) {
            $this->markTestSkipped('qtype_formulas is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        [$quizobj, , $student] = $this->make_quiz([['formulas', 'test4']]);
        $manager = new manager($quizobj);
        $manager->create_versions(2);
        foreach ($manager->get_versions() as $version) {
            [$responses, $errors] = $manager->responses_from_post($version, $this->correct_post($manager, $version));
            $this->assertSame([], $errors);
            $user = $this->getDataGenerator()->create_and_enrol($quizobj->get_course(), 'student');
            $entry = $manager->submit_paper_attempt($version, $user->id, $responses, $USER->id);
            $attempt = $DB->get_record('quiz_attempts', ['id' => $entry->attemptid]);
            $quba = \question_engine::load_questions_usage_by_activity($attempt->uniqueid);
            $template = $manager->load_template($version);
            $this->assertSame(
                $template->get_question_attempt(1)->get_step(0)->get_qt_var('_seed'),
                $quba->get_question_attempt(1)->get_step(0)->get_qt_var('_seed')
            );
            // Answers worked out from the printed numbers get full marks.
            $this->assertEquals($quba->get_question_max_mark(1), $quba->get_question_mark(1));
        }
    }

    public function test_student_entry_window(): void {
        $this->resetAfterTest();
        [$quizobj] = $this->make_quiz([['truefalse', 'true']]);
        $manager = new manager($quizobj);
        $now = time();
        $this->assertFalse($manager->student_entry_open($now));
        $manager->save_settings((object) ['studententry' => 1, 'entrystart' => $now - 60, 'entryend' => $now + 60]);
        $this->assertTrue($manager->student_entry_open($now));
        $this->assertFalse($manager->student_entry_open($now + 120));
        $this->assertFalse($manager->student_entry_open($now - 120));
    }

    public function test_quiz_deletion_cleans_up(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$quizobj] = $this->make_quiz([['truefalse', 'true']]);
        $manager = new manager($quizobj);
        $manager->create_versions(2);
        $usageids = $DB->get_fieldset_select('quiz_paper_version', 'usageid', 'quizid = ?', [$quizobj->get_quizid()]);
        \core_courseformat\formatactions::cm($quizobj->get_courseid())->delete($quizobj->get_cmid());
        $this->assertFalse($DB->record_exists('quiz_paper_version', ['quizid' => $quizobj->get_quizid()]));
        foreach ($usageids as $usageid) {
            $this->assertFalse($DB->record_exists('question_usages', ['id' => $usageid]));
        }
    }
}
