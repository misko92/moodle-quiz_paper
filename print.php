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
use quiz_paper\sheet;

$cmid = required_param('id', PARAM_INT);
$versionid = optional_param('version', 0, PARAM_INT);
$key = optional_param('key', 0, PARAM_BOOL);
$answersheet = optional_param('sheet', -1, PARAM_INT);
$work = optional_param('work', '', PARAM_ALPHA);

$quizobj = quiz_settings::create_for_cmid($cmid);
$cm = $quizobj->get_cm();
$course = $quizobj->get_course();
$context = $quizobj->get_context();
require_login($course, false, $cm);
require_capability('mod/quiz:grade', $context);

// Layout choices are remembered for next time.
if ($answersheet === -1) {
    $answersheet = (int) get_user_preferences('quiz_paper_sheet', 1);
} else {
    $answersheet = $answersheet ? 1 : 0;
    set_user_preference('quiz_paper_sheet', $answersheet);
}
$workmodes = [sheet::WORK_CALC, sheet::WORK_ALL, sheet::WORK_NONE];
if (in_array($work, $workmodes)) {
    set_user_preference('quiz_paper_work', $work);
} else {
    $work = get_user_preferences('quiz_paper_work', sheet::WORK_CALC);
    if (!in_array($work, $workmodes)) {
        $work = sheet::WORK_CALC;
    }
}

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
$contextline = format_string($SITE->fullname, true, ['context' => context_system::instance()]) . ' · ' .
    format_string($course->fullname, true, ['context' => context_course::instance($course->id)]);
$backurl = new moodle_url('/mod/quiz/report.php', ['id' => $cmid, 'mode' => 'paper']);

echo $OUTPUT->header();

// The page is a preview of paper, so it is always shown in light mode, whatever the user's colour mode.
echo html_writer::script("document.documentElement.setAttribute('data-colourmode', 'light');" .
    "document.documentElement.setAttribute('data-bs-theme', 'light');");

// Toolbar: print, back, and the layout choices.
$toolbar = html_writer::tag(
    'button',
    get_string('print', 'quiz_paper'),
    ['type' => 'button', 'class' => 'btn btn-primary me-2', 'onclick' => 'window.print();']
) . html_writer::link($backurl, get_string('back'), ['class' => 'btn btn-secondary me-3']);
if (!$key) {
    $form = html_writer::input_hidden_params($url);
    $form .= html_writer::label(get_string('answersheet', 'quiz_paper'), 'quiz-paper-sheet', true, ['class' => 'me-1']);
    $form .= html_writer::select(
        [1 => get_string('yes'), 0 => get_string('no')],
        'sheet',
        $answersheet,
        false,
        ['id' => 'quiz-paper-sheet', 'class' => 'form-select d-inline-block w-auto me-3', 'onchange' => 'this.form.submit();']
    );
    $form .= html_writer::label(get_string('workspace', 'quiz_paper'), 'quiz-paper-work', true, ['class' => 'me-1']);
    $form .= html_writer::select(
        [
            sheet::WORK_CALC => get_string('workspace_calc', 'quiz_paper'),
            sheet::WORK_ALL => get_string('workspace_all', 'quiz_paper'),
            sheet::WORK_NONE => get_string('workspace_none', 'quiz_paper'),
        ],
        'work',
        $work,
        false,
        ['id' => 'quiz-paper-work', 'class' => 'form-select d-inline-block w-auto me-3', 'onchange' => 'this.form.submit();']
    );
    $form .= html_writer::tag('noscript', html_writer::tag(
        'button',
        get_string('update'),
        ['type' => 'submit', 'class' => 'btn btn-secondary']
    ));
    $toolbar .= html_writer::tag('form', $form, ['method' => 'get', 'action' => $url->out_omit_querystring(),
        'class' => 'd-inline-block']);
}
echo html_writer::div(
    $toolbar . html_writer::div(get_string('printtip', 'quiz_paper'), 'text-muted small mt-2'),
    'quiz-paper-toolbar d-print-none mb-3'
);

if (!$versions) {
    echo $OUTPUT->notification(get_string('noversions', 'quiz_paper'));
    echo $OUTPUT->footer();
    exit;
}

// Page footers: the quiz name and version on every printed page, and page numbers.
$cssstring = function (string $text): string {
    $text = trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return '"' . str_replace(['\\', '"', '<', '>'], ['\\\\', '\\"', '\\3C ', '\\3E '], $text) . '"';
};
$pagetext = $cssstring(get_string('pagefooter', 'quiz_paper')) . ' " " counter(page)';
if (count($versions) == 1) {
    $pagetext .= ' " " ' . $cssstring(get_string('pagefooterof', 'quiz_paper')) . ' " " counter(pages)';
}
$css = "@page { size: auto; margin: 1.4cm 1.5cm 1.6cm; " .
    "@bottom-right { content: {$pagetext}; font: 9pt sans-serif; color: #555; } }\n";
foreach ($versions as $version) {
    $footer = $cssstring($quizname . ' · ' . get_string('versionlabel', 'quiz_paper', $version->code) .
        ($key ? ' · ' . get_string('answerkey', 'quiz_paper') : ''));
    $css .= "@page paper{$version->code} { @bottom-left { content: {$footer}; font: 9pt sans-serif; color: #555; } }\n" .
        ".quiz-paper-print .quiz-paper-sheet.version-{$version->code} { page: paper{$version->code}; }\n";
}
// Whatever comes before the first sheet shares its page, or the browser starts with a blank one.
$css .= ".quiz-paper-print { page: paper" . reset($versions)->code . "; }\n";
echo html_writer::tag('style', $css);

$options = new question_display_options();
$options->readonly = true;
$options->marks = question_display_options::HIDDEN;
$options->flags = question_display_options::HIDDEN;
$options->feedback = question_display_options::HIDDEN;
$options->numpartscorrect = question_display_options::HIDDEN;
$options->generalfeedback = question_display_options::HIDDEN;
$options->rightanswer = question_display_options::HIDDEN;
$options->manualcomment = question_display_options::HIDDEN;
$options->history = question_display_options::HIDDEN;
$options->correctness = question_display_options::HIDDEN;
$options->versioninfo = false;
$options->context = $context;

$first = true;
foreach ($versions as $version) {
    $quba = $manager->load_template($version);
    $slots = $manager->get_paper_slots($version, $quba);

    $sheetclass = 'quiz-paper-sheet version-' . $version->code;
    echo html_writer::start_div($sheetclass . ($first ? '' : ' quiz-paper-newpage'));
    $first = false;

    if ($key) {
        echo sheet::header($contextline, $quizname . ' — ' . get_string('answerkey', 'quiz_paper'), $version->code, false);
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
                )) . ' — ' . sheet::correct_choices_html($qa, $info->kind, $correct);
            } else {
                $answer = s((string) $qa->get_right_answer_summary());
            }
            $table->data[] = [$info->number, $answer];
        }
        echo html_writer::table($table);
        echo html_writer::end_div();
        continue;
    }

    // Points are shown only when questions are not all worth the same.
    $marks = [];
    foreach ($slots as $info) {
        if ($info->number !== null) {
            $marks[] = (float) $quba->get_question_max_mark($info->slot);
        }
    }
    $showpoints = count(array_unique($marks)) > 1;

    echo sheet::header($contextline, $quizname, $version->code, true);
    echo html_writer::tag(
        'p',
        get_string($answersheet ? 'paperinstructionssheet' : 'paperinstructions', 'quiz_paper', $version->code),
        ['class' => 'quiz-paper-instructions']
    );

    $blanks = [];
    foreach ($slots as $info) {
        $qa = $quba->get_question_attempt($info->slot);
        $qtype = $qa->get_question(false)->get_type_name();
        $html = $quba->render_question($info->slot, $options, $info->number ?? '');
        if ($info->kind === manager::KIND_RENDER) {
            [$html, $blanks[$info->slot]] = sheet::blanks($html, true);
        }
        $classes = 'quiz-paper-question kind-' . $info->kind . ' qtype-' . $qtype;
        if (in_array($info->kind, [manager::KIND_SINGLE, manager::KIND_MULTI])) {
            $classes .= ' quiz-paper-cols' . sheet::choice_columns($qa);
        }
        echo html_writer::start_div($classes);
        if ($info->number !== null) {
            $points = '';
            if ($showpoints) {
                $mark = format_float($qa->get_max_mark(), 2, true, true);
                $points = html_writer::span(
                    get_string($mark == 1 ? 'pointone' : 'points', 'quiz_paper', $mark),
                    'quiz-paper-points'
                );
            }
            echo html_writer::div(html_writer::span($info->number . '.', 'quiz-paper-qno') . $points, 'quiz-paper-qhead');
        }
        echo html_writer::div($html, 'quiz-paper-qbody');
        $height = sheet::work_height($work, $info->kind, $qtype, $qa->get_max_mark());
        if ($height > 0) {
            echo html_writer::div('', 'quiz-paper-work', ['style' => 'height: ' . $height . 'cm']);
        }
        echo html_writer::end_div();
    }
    echo html_writer::end_div();

    if ($answersheet) {
        echo html_writer::start_div($sheetclass . ' quiz-paper-newpage quiz-paper-answersheet');
        echo sheet::header($contextline, $quizname . ' — ' . get_string('answersheet', 'quiz_paper'), $version->code, true);
        echo html_writer::tag('p', get_string('answersheetinstructions', 'quiz_paper'), ['class' => 'quiz-paper-instructions']);
        echo sheet::answer_sheet($quba, $slots, $blanks);
        echo html_writer::end_div();
    }
}

echo $OUTPUT->footer();
