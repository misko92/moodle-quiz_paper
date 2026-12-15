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

namespace quiz_paper\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider. The quiz attempts themselves are covered by mod_quiz.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('quiz_paper_entry', [
            'userid' => 'privacy:metadata:quiz_paper_entry:userid',
            'versioncode' => 'privacy:metadata:quiz_paper_entry:versioncode',
            'attemptid' => 'privacy:metadata:quiz_paper_entry:attemptid',
            'enteredby' => 'privacy:metadata:quiz_paper_entry:enteredby',
            'timecreated' => 'privacy:metadata:quiz_paper_entry:timecreated',
        ], 'privacy:metadata:quiz_paper_entry');
        $collection->add_user_preference('quiz_paper_sheet', 'privacy:metadata:preference:sheet');
        $collection->add_user_preference('quiz_paper_work', 'privacy:metadata:preference:work');
        return $collection;
    }

    /**
     * Export the user's print layout choices.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        $sheet = get_user_preferences('quiz_paper_sheet', null, $userid);
        if ($sheet !== null) {
            \core_privacy\local\request\writer::export_user_preference(
                'quiz_paper',
                'quiz_paper_sheet',
                $sheet ? get_string('yes') : get_string('no'),
                get_string('privacy:metadata:preference:sheet', 'quiz_paper')
            );
        }
        $work = get_user_preferences('quiz_paper_work', null, $userid);
        if ($work !== null) {
            \core_privacy\local\request\writer::export_user_preference(
                'quiz_paper',
                'quiz_paper_work',
                $work,
                get_string('privacy:metadata:preference:work', 'quiz_paper')
            );
        }
    }

    /**
     * Contexts with data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {quiz_paper_entry} e
                  JOIN {course_modules} cm ON cm.instance = e.quizid
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :modlevel
                 WHERE e.userid = :userid OR e.enteredby = :enteredby";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, ['modlevel' => CONTEXT_MODULE, 'userid' => $userid, 'enteredby' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $params = ['cmid' => $context->instanceid];
        $base = "FROM {quiz_paper_entry} e
                 JOIN {course_modules} cm ON cm.instance = e.quizid
                 JOIN {modules} m ON m.id = cm.module AND m.name = 'quiz'
                WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', "SELECT e.userid $base", $params);
        $userlist->add_from_sql('enteredby', "SELECT e.enteredby $base", $params);
    }

    /**
     * Quiz id for a module context, or null.
     *
     * @param \context $context
     * @return int|null
     */
    protected static function quizid_for_context(\context $context): ?int {
        if (!$context instanceof \context_module) {
            return null;
        }
        $cm = get_coursemodule_from_id('quiz', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }

    /**
     * Export a user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $quizid = self::quizid_for_context($context);
            if (!$quizid) {
                continue;
            }
            $entries = $DB->get_records_select(
                'quiz_paper_entry',
                'quizid = ? AND (userid = ? OR enteredby = ?)',
                [$quizid, $userid, $userid]
            );
            $data = [];
            foreach ($entries as $entry) {
                $data[] = (object) [
                    'version' => $entry->versioncode,
                    'attemptid' => $entry->attemptid,
                    'ownpaper' => transform::yesno($entry->userid == $userid),
                    'enteredbyyou' => transform::yesno($entry->enteredby == $userid),
                    'timecreated' => transform::datetime($entry->timecreated),
                ];
            }
            if ($data) {
                writer::with_context($context)->export_data(
                    [get_string('paper', 'quiz_paper')],
                    (object) ['entries' => $data]
                );
            }
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $quizid = self::quizid_for_context($context);
        if ($quizid) {
            $DB->delete_records('quiz_paper_entry', ['quizid' => $quizid]);
        }
    }

    /**
     * Delete a user's data. Rows the user only typed in for others keep the row, without their id.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $quizid = self::quizid_for_context($context);
            if (!$quizid) {
                continue;
            }
            $DB->delete_records('quiz_paper_entry', ['quizid' => $quizid, 'userid' => $userid]);
            $DB->set_field('quiz_paper_entry', 'enteredby', 0, ['quizid' => $quizid, 'enteredby' => $userid]);
        }
    }

    /**
     * Delete data for several users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $quizid = self::quizid_for_context($userlist->get_context());
        if (!$quizid) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['quizid'] = $quizid;
        $DB->delete_records_select('quiz_paper_entry', "quizid = :quizid AND userid $insql", $params);
        $DB->set_field_select('quiz_paper_entry', 'enteredby', 0, "quizid = :quizid AND enteredby $insql", $params);
    }
}
