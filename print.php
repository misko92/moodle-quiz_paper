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

/**
 * Printable paper versions of a quiz, and their answer key.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use mod_quiz\quiz_settings;
use quiz_paper\manager;

$cmid = required_param('id', PARAM_INT);
$versionid = optional_param('version', 0, PARAM_INT);
$key = optional_param('key', 0, PARAM_BOOL);

$quizobj = quiz_settings::create_for_cmid($cmid);
$cm = $quizobj->get_cm();
$course = $quizobj->get_course();
$context = $quizobj->get_context();
require_login($course, false, $cm);
require_capability('mod/quiz:grade', $context);

$manager = new manager($quizobj);
$versions = $versionid ? [$manager->get_version($versionid)] : $manager->get_versions();

$url = new moodle_url('/mod/quiz/report/paper/print.php', ['id' => $cmid]);
if ($versionid) {
    $url->param('version', $versionid);
}
if ($key) {
    $url->param('key', 1);
}
$PAGE->set_url($url);
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(format_string($quizobj->get_quiz()->name) . ': ' .
    get_string($key ? 'answerkey' : 'paper', 'quiz_paper'));
$PAGE->add_body_class('quiz-paper-print');
$PAGE->activityheader->disable();

$quizname = format_string($quizobj->get_quiz()->name, true, ['context' => $context]);
$backurl = new moodle_url('/mod/quiz/report.php', ['id' => $cmid, 'mode' => 'paper']);

echo $OUTPUT->header();
echo html_writer::div(
    html_writer::tag(
        'button',
        get_string('print', 'quiz_paper'),
        ['type' => 'button', 'class' => 'btn btn-primary me-2', 'onclick' => 'window.print();']
    ) .
    html_writer::link($backurl, get_string('back'), ['class' => 'btn btn-secondary me-3']) .
    html_writer::span(get_string('printtip', 'quiz_paper'), 'text-muted small'),
    'quiz-paper-toolbar d-print-none mb-3'
);

if (!$versions) {
    echo $OUTPUT->notification(get_string('noversions', 'quiz_paper'));
    echo $OUTPUT->footer();
    exit;
}

$options = new question_display_options();
$options->readonly = true;
$options->marks = question_display_options::MAX_ONLY;
$options->markdp = $quizobj->get_quiz()->questiondecimalpoints >= 0 ?
    $quizobj->get_quiz()->questiondecimalpoints : $quizobj->get_quiz()->decimalpoints;
$options->flags = question_display_options::HIDDEN;
$options->feedback = question_display_options::HIDDEN;
$options->numpartscorrect = question_display_options::HIDDEN;
$options->generalfeedback = question_display_options::HIDDEN;
$options->rightanswer = question_display_options::HIDDEN;
$options->manualcomment = question_display_options::HIDDEN;
$options->history = question_display_options::HIDDEN;
$options->correctness = question_display_options::HIDDEN;
$options->context = $context;

$first = true;
foreach ($versions as $version) {
    $quba = $manager->load_template($version);
    $slots = $manager->get_paper_slots($version, $quba);

    $classes = 'quiz-paper-sheet' . ($first ? '' : ' quiz-paper-newpage');
    $first = false;
    echo html_writer::start_div($classes);
    echo html_writer::div(
        html_writer::tag('h2', $quizname . ($key ? ' — ' . get_string('answerkey', 'quiz_paper') : '')) .
        html_writer::div(get_string('versionlabel', 'quiz_paper', $version->code), 'quiz-paper-versioncode'),
        'quiz-paper-head'
    );

    if ($key) {
        $table = new html_table();
        $table->attributes['class'] = 'generaltable quiz-paper-key';
        $table->head = ['#', get_string('correctanswer', 'quiz_paper')];
        foreach ($slots as $info) {
            if ($info->number === null) {
                continue;
            }
            $qa = $quba->get_question_attempt($info->slot);
            $question = $qa->get_question();
            if ($info->kind === manager::KIND_MANUAL) {
                $answer = html_writer::tag('em', get_string('markedbyhand', 'quiz_paper'));
            } else if (in_array($info->kind, [manager::KIND_SINGLE, manager::KIND_MULTI, manager::KIND_TRUEFALSE])) {
                $correct = $question->get_correct_response();
                $answer = html_writer::tag('strong', manager::letters_for_response(
                    $info->kind,
                    $correct,
                    manager::uses_numbers($question)
                )) .
                    ' — ' . s($question->summarise_response($correct));
            } else {
                $answer = s((string) $qa->get_right_answer_summary());
            }
            $table->data[] = [$info->number, $answer];
        }
        echo html_writer::table($table);
    } else {
        echo html_writer::div(
            html_writer::span(get_string('namefield', 'quiz_paper')) .
            html_writer::span(get_string('datefield', 'quiz_paper')) .
            html_writer::span(get_string('classfield', 'quiz_paper')),
            'quiz-paper-fields'
        );
        echo html_writer::tag(
            'p',
            get_string('paperinstructions', 'quiz_paper', $version->code),
            ['class' => 'quiz-paper-instructions']
        );
        foreach ($slots as $info) {
            echo html_writer::start_div('quiz-paper-question kind-' . $info->kind);
            echo $quba->render_question($info->slot, $options, $info->number ?? '');
            echo html_writer::end_div();
        }
    }
    echo html_writer::end_div();
}

echo $OUTPUT->footer();
