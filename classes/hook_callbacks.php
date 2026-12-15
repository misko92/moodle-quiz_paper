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

use core\hook\output\before_http_headers;

/**
 * Hook callbacks.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * On a quiz's main page, show students an "Enter your paper answers" button while entry is open.
     *
     * @param before_http_headers $hook
     */
    public static function before_http_headers(before_http_headers $hook): void {
        global $PAGE, $DB, $USER;

        if ($PAGE->pagetype !== 'mod-quiz-view') {
            return;
        }
        // Not empty($PAGE->cm): moodle_page has no __isset, so empty() is always true.
        $cm = $PAGE->cm;
        if (!$cm || $cm->modname !== 'quiz') {
            return;
        }
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        $settings = $DB->get_record('quiz_paper', ['quizid' => $cm->instance, 'studententry' => 1]);
        if (!$settings) {
            return;
        }
        $context = \context_module::instance($cm->id);
        if (!has_capability('mod/quiz:attempt', $context) || has_capability('mod/quiz:grade', $context)) {
            return;
        }
        $now = time();
        if (($settings->entrystart && $now < $settings->entrystart) || ($settings->entryend && $now > $settings->entryend)) {
            return;
        }
        $entered = $DB->record_exists_sql(
            "SELECT 1
               FROM {quiz_paper_entry} e
               JOIN {quiz_attempts} a ON a.id = e.attemptid
              WHERE e.quizid = ? AND e.userid = ?",
            [$cm->instance, $USER->id]
        );
        if ($entered) {
            \core\notification::info(get_string('alreadyentered', 'quiz_paper'));
            return;
        }
        $url = new \moodle_url('/mod/quiz/report/paper/enter.php', ['id' => $cm->id]);
        $button = \html_writer::link(
            $url,
            get_string('enteryouranswers', 'quiz_paper'),
            ['class' => 'btn btn-primary ms-2']
        );
        \core\notification::info(get_string('entryopen', 'quiz_paper') . ' ' . $button);
    }
}
