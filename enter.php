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
 * Enter answers from a paper quiz: by a teacher for any student, or by students for themselves.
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
$userid = optional_param('userid', 0, PARAM_INT);
$versionid = optional_param('version', 0, PARAM_INT);
$code = optional_param('code', '', PARAM_TEXT);
$action = optional_param('action', '', PARAM_ALPHA);

$quizobj = quiz_settings::create_for_cmid($cmid);
$cm = $quizobj->get_cm();
$course = $quizobj->get_course();
$context = $quizobj->get_context();
$quiz = $quizobj->get_quiz();
require_login($course, false, $cm);

$manager = new manager($quizobj);
$settings = $manager->get_settings();
$isteacher = has_capability('mod/quiz:grade', $context);
$url = new moodle_url('/mod/quiz/report/paper/enter.php', ['id' => $cmid]);
$PAGE->set_url($url);
$PAGE->set_title(format_string($quiz->name) . ': ' . get_string('enteranswers', 'quiz_paper'));
$PAGE->set_heading($course->fullname);
$PAGE->add_body_class('quiz-paper-enter');
$reporturl = new moodle_url('/mod/quiz/report.php', ['id' => $cmid, 'mode' => 'paper']);
$viewurl = new moodle_url('/mod/quiz/view.php', ['id' => $cmid]);

if ($isteacher) {
    $student = $userid ? core_user::get_user($userid, '*', MUST_EXIST) : null;
} else {
    // Students enter their own answers, only while entry is open.
    require_capability('mod/quiz:attempt', $context);
    $userid = $USER->id;
    $student = $USER;
    if (!$manager->student_entry_open(time())) {
        throw new moodle_exception('entryclosed', 'quiz_paper', $viewurl);
    }
    if ($manager->has_entry($USER->id)) {
        redirect($viewurl, get_string('alreadyentered', 'quiz_paper'));
    }
    if ($settings->requireseb) {
        require_once($CFG->dirroot . '/mod/quiz/accessrule/seb/rule.php');
        $rule = quizaccess_seb::make($quizobj, time(), false);
        if (!$rule) {
            throw new moodle_exception('requireseb_missing', 'quiz_paper', $viewurl);
        }
        $message = $rule->prevent_access();
        if ($message) {
            echo $OUTPUT->header();
            echo $OUTPUT->box($message, 'generalbox quiz-paper-seb');
            echo $OUTPUT->footer();
            exit;
        }
    }
}

$versions = $manager->get_versions();
if (!$versions) {
    throw new moodle_exception('noversions', 'quiz_paper', $isteacher ? $reporturl : $viewurl);
}
$version = ($versionid && isset($versions[$versionid])) ? $versions[$versionid] : null;

// Students: check the entry code, if there is one.
$needcode = !$isteacher && trim((string) $settings->entrycode) !== '';
$codeerror = false;
if ($needcode && $version) {
    $expected = core_text::strtolower(trim((string) $settings->entrycode));
    if (!hash_equals($expected, core_text::strtolower(trim($code)))) {
        $codeerror = true;
        $version = null;
    }
}

// Save.
$typed = [];
$errors = [];
if ($action === 'submit' && $version && $student) {
    require_sesskey();
    if ($manager->has_entry($student->id)) {
        throw new moodle_exception('studentalreadyentered', 'quiz_paper', $reporturl, fullname($student));
    }
    $postdata = (array) data_submitted();
    [$responses, $errors, $marks] = $manager->responses_from_post($version, $postdata);
    if (!$errors) {
        // Only teachers give marks for hand-marked questions.
        $entry = $manager->submit_paper_attempt(
            $version,
            $student->id,
            $responses,
            $USER->id,
            null,
            $isteacher ? $marks : []
        );
        if ($isteacher) {
            redirect(
                new moodle_url($url, ['version' => $version->id]),
                get_string('entrysaved', 'quiz_paper', fullname($student)),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect($viewurl, get_string('entrysavedself', 'quiz_paper'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    foreach ($postdata as $name => $value) {
        if (preg_match('/^paper(?:mark)?_(\d+)$/', $name, $m)) {
            $typed[$name] = clean_param($value, PARAM_TEXT);
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('enteranswers', 'quiz_paper'), 2);

// Step 1: choose student (teachers) and version.
if (!$version || !$student) {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out_omit_querystring(),
        'class' => 'quiz-paper-choose mb-4']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $cmid]);
    if ($isteacher) {
        $enrolled = get_enrolled_users($context, 'mod/quiz:attempt', 0, 'u.*', 'u.lastname, u.firstname');
        $entered = [];
        foreach ($manager->get_entries() as $entry) {
            $entered[$entry->userid] = $entry->versioncode;
        }
        $options = [];
        foreach ($enrolled as $user) {
            $label = fullname($user);
            if (isset($entered[$user->id])) {
                $label .= ' — ' . get_string('enteredalready', 'quiz_paper', $entered[$user->id]);
            }
            $options[$user->id] = $label;
        }
        echo html_writer::div(
            html_writer::label(get_string('student', 'quiz_paper'), 'quiz_paper_userid', false, ['class' => 'form-label']) .
            html_writer::select(
                $options,
                'userid',
                $userid,
                ['' => get_string('choosedots')],
                ['id' => 'quiz_paper_userid', 'class' => 'form-select w-auto', 'required' => 'required']
            ),
            'mb-3'
        );
    }
    $voptions = [];
    foreach ($versions as $v) {
        $voptions[$v->id] = get_string('versionlabel', 'quiz_paper', $v->code);
    }
    echo html_writer::div(
        html_writer::label(get_string('whichversion', 'quiz_paper'), 'quiz_paper_version', false, ['class' => 'form-label']) .
        html_writer::select(
            $voptions,
            'version',
            $versionid,
            ['' => get_string('choosedots')],
            ['id' => 'quiz_paper_version', 'class' => 'form-select w-auto', 'required' => 'required']
        ),
        'mb-3'
    );
    if ($needcode) {
        echo html_writer::div(
            html_writer::label(get_string('entrycode', 'quiz_paper'), 'quiz_paper_code', false, ['class' => 'form-label']) .
            html_writer::empty_tag('input', ['type' => 'text', 'name' => 'code', 'id' => 'quiz_paper_code',
                'class' => 'form-control w-auto', 'autocomplete' => 'off', 'required' => 'required']) .
            ($codeerror && $code !== '' ? html_writer::div(get_string('wrongcode', 'quiz_paper'), 'text-danger') : ''),
            'mb-3'
        );
    }
    echo html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary',
        'value' => get_string('continue')]);
    echo html_writer::end_tag('form');
    if ($isteacher) {
        echo html_writer::link($reporturl, get_string('backtoreport', 'quiz_paper'));
    }
    echo $OUTPUT->footer();
    exit;
}

// Step 2: the answer form.
$quba = $manager->load_template($version);
$slots = $manager->get_paper_slots($version, $quba);

$intro = new stdClass();
$intro->version = $version->code;
$intro->name = fullname($student);
echo $OUTPUT->notification(get_string($isteacher ? 'enteringfor' : 'enteringself', 'quiz_paper', $intro), 'info', false);
if ($errors) {
    echo $OUTPUT->notification(get_string('cannotread', 'quiz_paper', implode(', ', $errors)), 'error', false);
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out_omit_querystring(),
    'class' => 'quiz-paper-entryform', 'autocomplete' => 'off']);
$hidden = ['id' => $cmid, 'userid' => $student->id, 'version' => $version->id, 'action' => 'submit',
    'sesskey' => sesskey(), 'code' => $code];
foreach ($hidden as $name => $value) {
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
}

$letterslots = array_filter($slots, fn($s) => in_array(
    $s->kind,
    [manager::KIND_SINGLE, manager::KIND_MULTI, manager::KIND_TRUEFALSE]
));
$renderslots = array_filter($slots, fn($s) => $s->kind === manager::KIND_RENDER);
$manualslots = array_filter($slots, fn($s) => $s->kind === manager::KIND_MANUAL);

if ($letterslots) {
    echo $OUTPUT->heading(get_string('lettersheading', 'quiz_paper'), 3);
    echo html_writer::tag('p', get_string('lettershelp', 'quiz_paper'), ['class' => 'text-muted']);
    echo html_writer::start_div('quiz-paper-lettergrid');
    foreach ($letterslots as $info) {
        $numbers = manager::uses_numbers($quba->get_question_attempt($info->slot)->get_question(false));
        $last = manager::position_label($info->choices - 1, $numbers);
        if ($info->kind === manager::KIND_TRUEFALSE) {
            $pattern = '[TtFfAaBb]|[Tt][Rr][Uu][Ee]|[Ff][Aa][Ll][Ss][Ee]';
            $hint = 'T / F';
            $placeholder = $hint;
        } else {
            $letter = manager::position_label($info->choices - 1, false);
            $class = 'A-' . $letter . core_text::strtolower('a-' . $letter) . '1-' . min(9, $info->choices);
            $pattern = $info->kind === manager::KIND_SINGLE ? "[$class]" : "[$class ,]*";
            $first = manager::position_label(0, $numbers);
            $placeholder = $first . "–" . $last;
            $hint = $info->kind === manager::KIND_SINGLE ? $placeholder : get_string('multihint', 'quiz_paper', $placeholder);
        }
        $id = 'paper_' . $info->slot;
        $bad = in_array($info->number, $errors);
        echo html_writer::div(
            html_writer::label($info->number . '.', $id, false, ['class' => 'quiz-paper-qnum']) .
            html_writer::empty_tag('input', ['type' => 'text', 'name' => $id, 'id' => $id,
                'value' => $typed[$id] ?? '', 'pattern' => $pattern, 'title' => $hint, 'placeholder' => $placeholder,
                'class' => 'form-control quiz-paper-letter' . ($bad ? ' is-invalid' : ''),
                'size' => $info->kind === manager::KIND_MULTI ? 6 : 3, 'autocapitalize' => 'characters']),
            'quiz-paper-lettercell'
        );
    }
    echo html_writer::end_div();
}

if ($renderslots) {
    echo $OUTPUT->heading(get_string('otherheading', 'quiz_paper'), 3);
    if ($errors) {
        echo html_writer::tag('p', get_string('retypeother', 'quiz_paper'), ['class' => 'text-danger']);
    }
    $options = new question_display_options();
    $options->marks = question_display_options::HIDDEN;
    $options->flags = question_display_options::HIDDEN;
    $options->feedback = question_display_options::HIDDEN;
    $options->numpartscorrect = question_display_options::HIDDEN;
    $options->generalfeedback = question_display_options::HIDDEN;
    $options->rightanswer = question_display_options::HIDDEN;
    $options->manualcomment = question_display_options::HIDDEN;
    $options->history = question_display_options::HIDDEN;
    $options->correctness = question_display_options::HIDDEN;
    $options->context = $context;
    foreach ($renderslots as $info) {
        [$html] = sheet::blanks($quba->render_question($info->slot, $options, $info->number), false);
        echo html_writer::div($html, 'quiz-paper-renderq');
    }
}

if ($manualslots) {
    if ($isteacher) {
        echo $OUTPUT->heading(get_string('manualheading', 'quiz_paper'), 3);
        echo html_writer::tag('p', get_string('manualhelp', 'quiz_paper'), ['class' => 'text-muted']);
        echo html_writer::start_div('quiz-paper-lettergrid');
        foreach ($manualslots as $info) {
            $id = 'papermark_' . $info->slot;
            $max = format_float($quba->get_question_max_mark($info->slot), -1);
            echo html_writer::div(
                html_writer::label($info->number . '.', $id, false, ['class' => 'quiz-paper-qnum']) .
                html_writer::empty_tag('input', ['type' => 'text', 'name' => $id, 'id' => $id, 'inputmode' => 'decimal',
                    'value' => $typed[$id] ?? '', 'size' => 4,
                    'class' => 'form-control quiz-paper-letter' . (in_array($info->number, $errors) ? ' is-invalid' : '')]) .
                html_writer::span('/ ' . $max),
                'quiz-paper-lettercell'
            );
        }
        echo html_writer::end_div();
    } else {
        $numbers = implode(', ', array_map(fn($s) => $s->number, $manualslots));
        echo $OUTPUT->notification(get_string('manualnote', 'quiz_paper', $numbers), 'info', false);
    }
}

$confirm = get_string($isteacher ? 'confirmsubmitteacher' : 'confirmsubmitself', 'quiz_paper');
echo html_writer::div(
    html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary me-2',
        'value' => get_string('submitanswers', 'quiz_paper'),
        'onclick' => 'return confirm(' . json_encode($confirm) . ');']) .
    html_writer::link($isteacher ? $url : $viewurl, get_string('cancel'), ['class' => 'btn btn-secondary']),
    'mt-4'
);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
