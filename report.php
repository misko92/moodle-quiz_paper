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
 * Paper quiz report: print versions, enter paper answers, review entries.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\local\reports\report_base;
use mod_quiz\quiz_settings;
use quiz_paper\manager;

/**
 * The Paper quiz report.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quiz_paper_report extends report_base {
    /**
     * Display the report.
     *
     * @param stdClass $quiz
     * @param stdClass $cm
     * @param stdClass $course
     * @return bool
     */
    public function display($quiz, $cm, $course) {
        global $OUTPUT, $PAGE, $DB;

        $context = context_module::instance($cm->id);
        require_capability('mod/quiz:grade', $context);
        $canmanage = has_capability('mod/quiz:manage', $context);

        $quizobj = quiz_settings::create($quiz->id);
        $manager = new manager($quizobj);
        $baseurl = new moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'paper']);

        // Actions.
        $action = optional_param('action', '', PARAM_ALPHA);
        if ($action === 'createversions' && $canmanage && confirm_sesskey()) {
            $count = required_param('count', PARAM_INT);
            $manager->create_versions($count);
            redirect($baseurl, get_string('versionscreated', 'quiz_paper'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        if ($action === 'deleteentry' && confirm_sesskey()) {
            $entryid = required_param('entryid', PARAM_INT);
            if (optional_param('confirm', 0, PARAM_BOOL)) {
                require_capability('mod/quiz:deleteattempts', $context);
                $manager->delete_entry($entryid);
                redirect(
                    $baseurl,
                    get_string('entrydeleted', 'quiz_paper'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
            }
            $this->print_header_and_tabs($cm, $course, $quiz, 'paper');
            echo $OUTPUT->confirm(
                get_string('confirmdeleteentry', 'quiz_paper'),
                new moodle_url($baseurl, ['action' => 'deleteentry', 'entryid' => $entryid, 'confirm' => 1,
                    'sesskey' => sesskey()]),
                $baseurl
            );
            return true;
        }

        $sebavailable = $this->quiz_has_seb($quizobj);
        $settingsform = new \quiz_paper\form\settings_form($baseurl, ['sebavailable' => $sebavailable]);
        if ($canmanage && ($data = $settingsform->get_data())) {
            $manager->save_settings($data);
            redirect($baseurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
        }

        $this->print_header_and_tabs($cm, $course, $quiz, 'paper');
        echo $OUTPUT->heading(get_string('paper', 'quiz_paper'), 2);
        echo html_writer::tag('p', get_string('intro', 'quiz_paper'));

        // 1. Versions.
        echo $OUTPUT->heading(get_string('versions', 'quiz_paper'), 3);
        $versions = $manager->get_versions();
        if ($versions) {
            $printurl = new moodle_url('/mod/quiz/report/paper/print.php', ['id' => $cm->id]);
            $links = [];
            foreach ($versions as $version) {
                $links[] = html_writer::link(
                    new moodle_url($printurl, ['version' => $version->id]),
                    get_string('printversion', 'quiz_paper', $version->code),
                    ['class' => 'btn btn-secondary me-2 mb-2']
                );
            }
            $links[] = html_writer::link(
                $printurl,
                get_string('printall', 'quiz_paper'),
                ['class' => 'btn btn-primary me-2 mb-2']
            );
            $links[] = html_writer::link(
                new moodle_url($printurl, ['key' => 1]),
                get_string('answerkey', 'quiz_paper'),
                ['class' => 'btn btn-outline-primary me-2 mb-2']
            );
            echo html_writer::div(implode('', $links));
            $first = reset($versions);
            echo html_writer::tag('p', get_string('versionsmade', 'quiz_paper', (object) [
                'count' => count($versions),
                'time' => userdate($first->timecreated),
            ]), ['class' => 'text-muted']);
            $structuretime = $DB->get_field('quiz', 'timemodified', ['id' => $quiz->id]);
            if ($structuretime > $first->timecreated) {
                echo $OUTPUT->notification(get_string('quizchangedsinceversions', 'quiz_paper'), 'warning');
            }
        } else {
            echo html_writer::tag('p', get_string('noversions', 'quiz_paper'));
        }
        if ($canmanage) {
            echo $this->versions_form($baseurl, count($versions));
        }

        // 2. Entering answers.
        echo $OUTPUT->heading(get_string('enteranswers', 'quiz_paper'), 3);
        if ($versions) {
            echo html_writer::link(
                new moodle_url('/mod/quiz/report/paper/enter.php', ['id' => $cm->id]),
                get_string('enterforstudent', 'quiz_paper'),
                ['class' => 'btn btn-primary mb-3']
            );
        } else {
            echo html_writer::tag('p', get_string('makeversionsfirst', 'quiz_paper'), ['class' => 'text-muted']);
        }
        if ($canmanage) {
            $settings = $manager->get_settings();
            $settingsform->set_data($settings);
            $settingsform->display();
        }

        // 3. Entries.
        echo $OUTPUT->heading(get_string('entries', 'quiz_paper'), 3);
        echo $this->entries_table($manager, $quizobj, $baseurl, $context);

        return true;
    }

    /**
     * Does this quiz have Safe Exam Browser switched on?
     *
     * @param quiz_settings $quizobj
     * @return bool
     */
    protected function quiz_has_seb(quiz_settings $quizobj): bool {
        $manager = new \quizaccess_seb\seb_access_manager($quizobj);
        return $manager->seb_required();
    }

    /**
     * The form that (re)creates versions.
     *
     * @param moodle_url $baseurl
     * @param int $existing how many versions exist now.
     * @return string HTML
     */
    protected function versions_form(moodle_url $baseurl, int $existing): string {
        $options = [];
        for ($i = 1; $i <= manager::MAX_VERSIONS; $i++) {
            $options[$i] = get_string('versionscount', 'quiz_paper', (object) [
                'count' => $i,
                'last' => manager::version_code($i - 1),
            ]);
        }
        $html = html_writer::start_tag('form', ['method' => 'post', 'action' => $baseurl->out_omit_querystring(),
            'class' => 'd-flex flex-wrap align-items-center gap-2 mb-3']);
        foreach ($baseurl->params() as $name => $value) {
            $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
        }
        $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'createversions']);
        $html .= html_writer::label(get_string('numberofversions', 'quiz_paper'), 'quiz_paper_count');
        $html .= html_writer::select(
            $options,
            'count',
            $existing ?: 2,
            false,
            ['id' => 'quiz_paper_count', 'class' => 'form-select w-auto']
        );
        $label = $existing ? get_string('remakeversions', 'quiz_paper') : get_string('makeversions', 'quiz_paper');
        $attributes = ['type' => 'submit', 'class' => 'btn btn-secondary', 'value' => $label];
        if ($existing) {
            $attributes['onclick'] = 'return confirm(' . json_encode(get_string('confirmremake', 'quiz_paper')) . ');';
        }
        $html .= html_writer::empty_tag('input', $attributes);
        $html .= html_writer::end_tag('form');
        return $html;
    }

    /**
     * Table of paper entries.
     *
     * @param manager $manager
     * @param quiz_settings $quizobj
     * @param moodle_url $baseurl
     * @param context $context
     * @return string HTML
     */
    protected function entries_table(
        manager $manager,
        quiz_settings $quizobj,
        moodle_url $baseurl,
        context $context
    ): string {
        global $DB;
        $entries = $manager->get_entries();
        if (!$entries) {
            return html_writer::tag('p', get_string('noentries', 'quiz_paper'));
        }
        $quiz = $quizobj->get_quiz();
        $userids = [];
        foreach ($entries as $entry) {
            $userids[$entry->userid] = $entry->userid;
            $userids[$entry->enteredby] = $entry->enteredby;
        }
        $users = $DB->get_records_list(
            'user',
            'id',
            $userids,
            '',
            'id, ' . implode(', ', \core_user\fields::get_name_fields())
        );
        $candelete = has_capability('mod/quiz:deleteattempts', $context);

        $table = new html_table();
        $table->attributes['class'] = 'generaltable quiz-paper-entries';
        $table->head = [
            get_string('student', 'quiz_paper'),
            get_string('version', 'quiz_paper'),
            get_string('enteredby', 'quiz_paper'),
            get_string('gradenoun'),
            get_string('answersentered', 'quiz_paper'),
            '',
        ];
        foreach ($entries as $entry) {
            $student = isset($users[$entry->userid]) ? fullname($users[$entry->userid]) : '?';
            if ($entry->enteredby == $entry->userid) {
                $by = get_string('self', 'quiz_paper');
            } else {
                $by = isset($users[$entry->enteredby]) ? fullname($users[$entry->enteredby]) : '?';
            }
            $by .= html_writer::div(
                userdate($entry->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
                'small text-muted'
            );

            if ($entry->sumgrades === null) {
                $grade = get_string('requiresgrading', 'question');
            } else {
                $grade = quiz_format_grade($quiz, quiz_rescale_grade($entry->sumgrades, $quiz, false)) .
                    ' / ' . quiz_format_grade($quiz, $quiz->grade);
            }

            $items = [];
            foreach ($manager->summarise_attempt($entry->uniqueid, $entry->layout) as [$number, $text]) {
                $items[] = html_writer::tag('li', html_writer::tag('strong', $number . '.') . ' ' . s($text));
            }
            $answers = html_writer::tag(
                'details',
                html_writer::tag('summary', get_string('showanswers', 'quiz_paper', count($items))) .
                html_writer::tag('ol', implode('', $items), ['class' => 'list-unstyled quiz-paper-answerlist'])
            );

            $actions = html_writer::link(
                new moodle_url('/mod/quiz/review.php', ['attempt' => $entry->attemptid]),
                get_string('review', 'quiz')
            );
            if ($candelete) {
                $actions .= ' | ' . html_writer::link(new moodle_url($baseurl, ['action' => 'deleteentry',
                    'entryid' => $entry->id, 'sesskey' => sesskey()]), get_string('delete'));
            }

            $table->data[] = [s($student), s($entry->versioncode), $by, $grade, $answers, $actions];
        }
        return html_writer::table($table);
    }
}
