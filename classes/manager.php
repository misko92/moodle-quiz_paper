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
use question_engine;
use question_usage_by_activity;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/locallib.php');

/**
 * Paper versions, answer entry and the attempts they create.
 *
 * A version is a template question usage, started once and never answered: it fixes which
 * question each random slot drew, every question's variant (Formulas random values) and every
 * answer shuffle. Printing renders that usage; entering answers builds a real quiz attempt that
 * starts each question "based on" the template, so the attempt matches the paper exactly.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var int most versions a teacher can make. */
    public const MAX_VERSIONS = 10;

    /** @var string slot answered with one letter (single-answer multiple choice). */
    public const KIND_SINGLE = 'single';
    /** @var string slot answered with several letters (multiple-answer multiple choice). */
    public const KIND_MULTI = 'multi';
    /** @var string slot answered with T or F. */
    public const KIND_TRUEFALSE = 'truefalse';
    /** @var string slot answered through the question's own inputs. */
    public const KIND_RENDER = 'render';
    /** @var string slot marked by hand (essay, drawing). */
    public const KIND_MANUAL = 'manual';
    /** @var string not a question (description). */
    public const KIND_INFO = 'info';

    /** @var quiz_settings */
    protected $quizobj;

    /**
     * Constructor.
     *
     * @param quiz_settings $quizobj the quiz.
     */
    public function __construct(quiz_settings $quizobj) {
        $this->quizobj = $quizobj;
    }

    /**
     * The quiz.
     *
     * @return quiz_settings
     */
    public function get_quizobj(): quiz_settings {
        return $this->quizobj;
    }

    /**
     * Paper settings for this quiz, with defaults when none are saved.
     *
     * @return stdClass
     */
    public function get_settings(): stdClass {
        global $DB;
        $record = $DB->get_record('quiz_paper', ['quizid' => $this->quizobj->get_quizid()]);
        if (!$record) {
            $record = (object) [
                'quizid' => $this->quizobj->get_quizid(),
                'studententry' => 0,
                'entrystart' => 0,
                'entryend' => 0,
                'entrycode' => '',
                'requireseb' => 0,
                'timemodified' => 0,
            ];
        }
        return $record;
    }

    /**
     * Save paper settings.
     *
     * @param stdClass $data form data.
     */
    public function save_settings(stdClass $data): void {
        global $DB;
        $record = $this->get_settings();
        $record->studententry = empty($data->studententry) ? 0 : 1;
        $record->entrystart = (int) ($data->entrystart ?? 0);
        $record->entryend = (int) ($data->entryend ?? 0);
        $record->entrycode = trim((string) ($data->entrycode ?? ''));
        $record->requireseb = empty($data->requireseb) ? 0 : 1;
        $record->timemodified = time();
        if (empty($record->id)) {
            $DB->insert_record('quiz_paper', $record);
        } else {
            $DB->update_record('quiz_paper', $record);
        }
    }

    /**
     * Is the student entry window open?
     *
     * @param int $now time to check.
     * @return bool
     */
    public function student_entry_open(int $now): bool {
        $settings = $this->get_settings();
        if (empty($settings->studententry)) {
            return false;
        }
        if ($settings->entrystart && $now < $settings->entrystart) {
            return false;
        }
        if ($settings->entryend && $now > $settings->entryend) {
            return false;
        }
        return true;
    }

    /**
     * The quiz's versions, in letter order.
     *
     * @return stdClass[] keyed by id.
     */
    public function get_versions(): array {
        global $DB;
        return $DB->get_records('quiz_paper_version', ['quizid' => $this->quizobj->get_quizid()], 'code ASC');
    }

    /**
     * One version of this quiz.
     *
     * @param int $versionid
     * @return stdClass
     */
    public function get_version(int $versionid): stdClass {
        global $DB;
        return $DB->get_record(
            'quiz_paper_version',
            ['id' => $versionid, 'quizid' => $this->quizobj->get_quizid()],
            '*',
            MUST_EXIST
        );
    }

    /**
     * Version letter for a 0-based index.
     *
     * @param int $index
     * @return string
     */
    public static function version_code(int $index): string {
        return chr(ord('A') + $index);
    }

    /**
     * Replace all versions with $count new ones.
     *
     * Attempts already made from old versions are not touched: they hold their own copy of the questions.
     *
     * @param int $count number of versions.
     */
    public function create_versions(int $count): void {
        global $DB, $USER;

        $count = max(1, min(self::MAX_VERSIONS, $count));
        $transaction = $DB->start_delegated_transaction();
        $this->delete_versions();

        $this->quizobj->preload_questions();
        $this->quizobj->load_questions();
        $quiz = $this->quizobj->get_quiz();
        $timenow = time();
        for ($i = 0; $i < $count; $i++) {
            $quba = question_engine::make_questions_usage_by_activity('quiz_paper', $this->quizobj->get_context());
            $quba->set_preferred_behaviour($quiz->preferredbehaviour);
            // A preview attempt object only carries the user and the layout; it is never saved.
            $attempt = quiz_create_attempt($this->quizobj, 1, null, $timenow, true, $USER->id);
            $attempt = quiz_start_new_attempt($this->quizobj, $quba, $attempt, 1, $timenow);
            question_engine::save_questions_usage_by_activity($quba);

            $DB->insert_record('quiz_paper_version', (object) [
                'quizid' => $quiz->id,
                'code' => self::version_code($i),
                'usageid' => $quba->get_id(),
                'layout' => $attempt->layout,
                'timecreated' => $timenow,
            ]);
        }
        $transaction->allow_commit();
    }

    /**
     * Delete all versions and their template usages.
     */
    public function delete_versions(): void {
        global $DB;
        foreach ($this->get_versions() as $version) {
            question_engine::delete_questions_usage_by_activity($version->usageid);
            $DB->delete_records('quiz_paper_version', ['id' => $version->id]);
        }
    }

    /**
     * Load a version's template usage.
     *
     * @param stdClass $version
     * @return question_usage_by_activity
     */
    public function load_template(stdClass $version): question_usage_by_activity {
        return question_engine::load_questions_usage_by_activity($version->usageid);
    }

    /**
     * Slots of a version in paper order, with question numbers and how each is answered.
     *
     * @param stdClass $version
     * @param question_usage_by_activity $quba the version's template usage.
     * @return stdClass[] each: slot, number (null for descriptions), kind, choices (for letter kinds).
     */
    public function get_paper_slots(stdClass $version, question_usage_by_activity $quba): array {
        $slots = [];
        $number = 0;
        foreach (explode(',', $version->layout) as $slot) {
            $slot = (int) $slot;
            if ($slot === 0) {
                continue;
            }
            $qa = $quba->get_question_attempt($slot);
            $question = $qa->get_question(false);
            $info = (object) ['slot' => $slot, 'number' => null, 'kind' => self::KIND_INFO, 'choices' => 0];
            if ($question->length > 0) {
                $number += 1;
                $info->number = $number;
                $info->kind = self::kind_of($qa);
                if ($info->kind === self::KIND_SINGLE || $info->kind === self::KIND_MULTI) {
                    $info->choices = count($question->get_order($qa));
                } else if ($info->kind === self::KIND_TRUEFALSE) {
                    $info->choices = 2;
                }
            }
            $slots[] = $info;
        }
        return $slots;
    }

    /**
     * How a question's paper answer is typed in.
     *
     * @param \question_attempt $qa
     * @return string one of the KIND_ constants.
     */
    public static function kind_of(\question_attempt $qa): string {
        $question = $qa->get_question(false);
        if ($question->length == 0) {
            return self::KIND_INFO;
        }
        if ($qa->get_behaviour_name() === 'manualgraded') {
            return self::KIND_MANUAL;
        }
        if ($question instanceof \qtype_multichoice_single_question) {
            return self::KIND_SINGLE;
        }
        if ($question instanceof \qtype_multichoice_multi_question) {
            return self::KIND_MULTI;
        }
        if ($question instanceof \qtype_truefalse_question) {
            return self::KIND_TRUEFALSE;
        }
        return self::KIND_RENDER;
    }

    /**
     * Does this question label its choices with numbers (1, 2, 3 or i, ii, iii) rather than letters?
     *
     * @param \question_definition $question
     * @return bool
     */
    public static function uses_numbers(\question_definition $question): bool {
        return in_array($question->answernumbering ?? '', ['123', 'iii', 'IIII'], true);
    }

    /**
     * Label for a 0-based choice position, as typed on the entry form.
     *
     * @param int $pos
     * @param bool $numbers
     * @return string
     */
    public static function position_label(int $pos, bool $numbers): string {
        return $numbers ? (string) ($pos + 1) : chr(ord('A') + $pos);
    }

    /**
     * Turn a typed letter answer into a question response.
     *
     * Letters A, B, C… or numbers 1, 2, 3… count choices in printed order. T/F (or A/B) for true/false.
     *
     * @param string $kind KIND_SINGLE, KIND_MULTI or KIND_TRUEFALSE.
     * @param int $choices number of choices.
     * @param string $typed what was typed.
     * @return array|null response (empty array = left blank), or null if it can't be read.
     */
    public static function parse_letters(string $kind, int $choices, string $typed): ?array {
        $typed = \core_text::strtoupper(trim($typed));
        $typed = preg_replace('/[\s,;\/]+/', '', $typed);
        if ($typed === '') {
            return [];
        }
        if ($kind === self::KIND_TRUEFALSE) {
            if ($typed === 'T' || $typed === 'TRUE' || $typed === 'A') {
                return ['answer' => 1];
            }
            if ($typed === 'F' || $typed === 'FALSE' || $typed === 'B') {
                return ['answer' => 0];
            }
            return null;
        }

        $positions = [];
        foreach (preg_split('//u', $typed, -1, PREG_SPLIT_NO_EMPTY) as $char) {
            if ($char >= 'A' && $char <= 'Z') {
                $pos = ord($char) - ord('A');
            } else if ($char >= '1' && $char <= '9') {
                $pos = ord($char) - ord('1');
            } else {
                return null;
            }
            if ($pos >= $choices) {
                return null;
            }
            $positions[$pos] = true;
        }

        if ($kind === self::KIND_SINGLE) {
            if (count($positions) !== 1) {
                return null;
            }
            return ['answer' => array_key_first($positions)];
        }
        $response = [];
        foreach (array_keys($positions) as $pos) {
            $response['choice' . $pos] = 1;
        }
        return $response;
    }

    /**
     * The letter(s) for a correct letter-kind response, for the answer key.
     *
     * @param string $kind
     * @param array $response a correct response.
     * @param bool $numbers label choices 1, 2, 3 instead of A, B, C.
     * @return string
     */
    public static function letters_for_response(string $kind, array $response, bool $numbers = false): string {
        if ($kind === self::KIND_TRUEFALSE) {
            return !empty($response['answer']) ? 'T' : 'F';
        }
        if ($kind === self::KIND_SINGLE) {
            return isset($response['answer']) ? self::position_label((int) $response['answer'], $numbers) : '';
        }
        $labels = [];
        foreach ($response as $key => $value) {
            if ($value && preg_match('/^choice(\d+)$/', $key, $m)) {
                $labels[] = self::position_label((int) $m[1], $numbers);
            }
        }
        return implode($numbers ? ',' : '', $labels);
    }

    /**
     * Read the typed answers for a version from submitted form data.
     *
     * Letter slots come from fields named "paper_<slot>"; other slots from the template question's own
     * inputs. Manually graded slots are left out (they are marked by hand afterwards).
     *
     * @param stdClass $version
     * @param array $postdata submitted data.
     * @return array [responses keyed by slot, list of question numbers that could not be read,
     *      marks for hand-marked questions keyed by slot (from fields "papermark_<slot>")]
     */
    public function responses_from_post(stdClass $version, array $postdata): array {
        $quba = $this->load_template($version);
        $responses = [];
        $errors = [];
        $marks = [];
        foreach ($this->get_paper_slots($version, $quba) as $info) {
            switch ($info->kind) {
                case self::KIND_SINGLE:
                case self::KIND_MULTI:
                case self::KIND_TRUEFALSE:
                    $typed = clean_param($postdata['paper_' . $info->slot] ?? '', PARAM_TEXT);
                    $response = self::parse_letters($info->kind, $info->choices, $typed);
                    if ($response === null) {
                        $errors[] = $info->number;
                    } else if ($response) {
                        $responses[$info->slot] = $response;
                    }
                    break;
                case self::KIND_RENDER:
                    $response = $quba->extract_responses($info->slot, $postdata);
                    foreach (array_keys($response) as $key) {
                        if (substr($key, 0, 1) === '-' || substr($key, 0, 1) === ':') {
                            unset($response[$key]);
                        }
                    }
                    if ($response) {
                        $responses[$info->slot] = $response;
                    }
                    break;
                case self::KIND_MANUAL:
                    $typed = trim(clean_param($postdata['papermark_' . $info->slot] ?? '', PARAM_TEXT));
                    if ($typed === '') {
                        break;
                    }
                    $mark = unformat_float($typed, true);
                    $max = $quba->get_question_max_mark($info->slot);
                    if ($mark === false || $mark === null || $mark < 0 || $mark > $max) {
                        $errors[] = $info->number;
                    } else {
                        $marks[$info->slot] = $mark;
                    }
                    break;
            }
        }
        return [$responses, $errors, $marks];
    }

    /**
     * Create, submit and grade a real quiz attempt for a student from their paper answers.
     *
     * @param stdClass $version the version the student had.
     * @param int $userid the student.
     * @param array $responses responses keyed by slot (from responses_from_post).
     * @param int $enteredby who typed them in.
     * @param int|null $timenow
     * @param array $marks marks for hand-marked questions, keyed by slot.
     * @return stdClass the quiz_paper_entry record.
     */
    public function submit_paper_attempt(
        stdClass $version,
        int $userid,
        array $responses,
        int $enteredby,
        ?int $timenow = null,
        array $marks = []
    ): stdClass {
        global $DB;

        $timenow = $timenow ?? time();
        $quiz = $this->quizobj->get_quiz();
        $template = $this->load_template($version);

        $transaction = $DB->start_delegated_transaction();

        $quba = question_engine::make_questions_usage_by_activity('mod_quiz', $this->quizobj->get_context());
        $quba->set_preferred_behaviour($quiz->preferredbehaviour);
        foreach ($template->get_attempt_iterator() as $slot => $oldqa) {
            $newslot = $quba->add_question($oldqa->get_question(false), $oldqa->get_max_mark());
            if ($newslot != $slot) {
                throw new \coding_exception('Slot numbers have got confused.');
            }
            $quba->start_question_based_on($newslot, $oldqa);
        }

        $lastattempt = $DB->get_records(
            'quiz_attempts',
            ['quiz' => $quiz->id, 'userid' => $userid, 'preview' => 0],
            'attempt DESC',
            '*',
            0,
            1
        );
        $lastattempt = $lastattempt ? reset($lastattempt) : null;
        $attemptnumber = $lastattempt ? $lastattempt->attempt + 1 : 1;
        if ($lastattempt) {
            // Only used by "each attempt builds on the last"; our questions come from the paper instead.
            $lastattempt = clone $lastattempt;
            unset($lastattempt->id);
        }
        $attempt = quiz_create_attempt($this->quizobj, $attemptnumber, $lastattempt, $timenow, false, $userid);
        unset($attempt->id, $attempt->uniqueid, $attempt->state);
        $attempt->layout = $version->layout;
        $attempt = quiz_attempt_save_started($this->quizobj, $quba, $attempt, $timenow);

        $attemptobj = quiz_attempt::create($attempt->id);
        // The new usage was saved as-is, so its sequence checks match the attempt's own copy.
        $postdata = $this->build_post_data($quba, $responses);
        if ($postdata) {
            $attemptobj->process_submitted_actions($timenow, false, $postdata);
        }
        $attemptobj->process_submit($timenow, false);
        $attemptobj->process_grade_submission($timenow);
        if ($marks) {
            // Marks the teacher gave from the paper, as the manual grading page would post them.
            $attemptobj = quiz_attempt::create($attempt->id);
            $attemptobj->process_submitted_actions(
                $timenow,
                false,
                $this->build_mark_post_data($attemptobj->get_question_usage(), $marks)
            );
        }

        $entry = (object) [
            'quizid' => $quiz->id,
            'userid' => $userid,
            'versioncode' => $version->code,
            'attemptid' => $attempt->id,
            'enteredby' => $enteredby,
            'timecreated' => $timenow,
        ];
        $entry->id = $DB->insert_record('quiz_paper_entry', $entry);

        $transaction->allow_commit();
        return $entry;
    }

    /**
     * Post data for a usage, as the attempt form would send it.
     *
     * @param question_usage_by_activity $quba
     * @param array $responses keyed by slot.
     * @return array empty if there is nothing to send.
     */
    protected function build_post_data(question_usage_by_activity $quba, array $responses): array {
        if (!$responses) {
            return [];
        }
        $postdata = ['slots' => implode(',', array_keys($responses))];
        foreach ($responses as $slot => $response) {
            $qa = $quba->get_question_attempt($slot);
            $prefix = $qa->get_field_prefix();
            foreach ($response as $name => $value) {
                $postdata[$prefix . $name] = $value;
            }
            $postdata[$prefix . ':sequencecheck'] = $qa->get_sequence_check_count();
        }
        return $postdata;
    }

    /**
     * Post data giving manual marks, as the quiz's manual grading page sends it.
     *
     * @param question_usage_by_activity $quba
     * @param array $marks keyed by slot.
     * @return array
     */
    protected function build_mark_post_data(question_usage_by_activity $quba, array $marks): array {
        $postdata = ['slots' => implode(',', array_keys($marks))];
        foreach ($marks as $slot => $mark) {
            $qa = $quba->get_question_attempt($slot);
            $prefix = $qa->get_field_prefix();
            $postdata[$prefix . '-comment'] = get_string('markedfrompaper', 'quiz_paper');
            // The comment is a files field: it is only read when it has a draft area, even an empty one.
            $postdata[$prefix . '-comment:itemid'] = file_get_unused_draft_itemid();
            $postdata[$prefix . '-commentformat'] = FORMAT_HTML;
            $postdata[$prefix . '-mark'] = $mark;
            $postdata[$prefix . '-maxmark'] = $qa->get_max_mark();
            $postdata[$prefix . ':sequencecheck'] = $qa->get_sequence_check_count();
        }
        return $postdata;
    }

    /**
     * Paper entries for this quiz whose attempts still exist. Entries for deleted attempts are removed.
     *
     * @param int|null $userid only this student.
     * @return stdClass[] entries with attempt fields: state, sumgrades.
     */
    public function get_entries(?int $userid = null): array {
        global $DB;
        $params = ['quizid' => $this->quizobj->get_quizid()];
        $where = 'e.quizid = :quizid';
        if ($userid) {
            $where .= ' AND e.userid = :userid';
            $params['userid'] = $userid;
        }
        $entries = $DB->get_records_sql(
            "SELECT e.*, a.id AS attemptexists, a.state, a.sumgrades, a.uniqueid, a.layout
               FROM {quiz_paper_entry} e
          LEFT JOIN {quiz_attempts} a ON a.id = e.attemptid
              WHERE $where
           ORDER BY e.timecreated DESC",
            $params
        );
        foreach ($entries as $id => $entry) {
            if (empty($entry->attemptexists)) {
                $DB->delete_records('quiz_paper_entry', ['id' => $id]);
                unset($entries[$id]);
            }
        }
        return $entries;
    }

    /**
     * What a paper attempt recorded, question by question, for checking against the paper.
     *
     * Letter-answered questions show the letters typed; others the question's own response summary.
     *
     * @param int $uniqueid the attempt's question usage id.
     * @param string $layout the attempt layout.
     * @return array of [question number, answer text]
     */
    public function summarise_attempt(int $uniqueid, string $layout): array {
        $quba = question_engine::load_questions_usage_by_activity($uniqueid);
        $rows = [];
        $number = 0;
        foreach (explode(',', $layout) as $slot) {
            $slot = (int) $slot;
            if ($slot === 0) {
                continue;
            }
            $qa = $quba->get_question_attempt($slot);
            $kind = self::kind_of($qa);
            if ($kind === self::KIND_INFO) {
                continue;
            }
            $number += 1;
            if ($kind === self::KIND_MANUAL) {
                $text = get_string('markedbyhand', 'quiz_paper');
            } else if (in_array($kind, [self::KIND_SINGLE, self::KIND_MULTI, self::KIND_TRUEFALSE])) {
                $text = self::letters_for_response(
                    $kind,
                    $qa->get_last_qt_data(),
                    self::uses_numbers($qa->get_question(false))
                );
            } else {
                $text = (string) $qa->get_response_summary();
            }
            $rows[] = [$number, $text === '' ? '–' : $text];
        }
        return $rows;
    }

    /**
     * Has this student already got a paper entry?
     *
     * @param int $userid
     * @return bool
     */
    public function has_entry(int $userid): bool {
        return (bool) $this->get_entries($userid);
    }

    /**
     * Delete a paper entry and the attempt it made.
     *
     * @param int $entryid
     */
    public function delete_entry(int $entryid): void {
        global $DB;
        $entry = $DB->get_record(
            'quiz_paper_entry',
            ['id' => $entryid, 'quizid' => $this->quizobj->get_quizid()],
            '*',
            MUST_EXIST
        );
        $attempt = $DB->get_record('quiz_attempts', ['id' => $entry->attemptid]);
        if ($attempt) {
            quiz_delete_attempt($attempt, $this->quizobj->get_quiz());
        }
        $DB->delete_records('quiz_paper_entry', ['id' => $entry->id]);
    }

    /**
     * Remove everything this plugin stores for a quiz (used when the quiz is deleted).
     *
     * @param int $quizid
     */
    public static function delete_quiz_data(int $quizid): void {
        global $DB;
        $usageids = $DB->get_fieldset_select('quiz_paper_version', 'usageid', 'quizid = ?', [$quizid]);
        foreach ($usageids as $usageid) {
            question_engine::delete_questions_usage_by_activity($usageid);
        }
        $DB->delete_records('quiz_paper_version', ['quizid' => $quizid]);
        $DB->delete_records('quiz_paper_entry', ['quizid' => $quizid]);
        $DB->delete_records('quiz_paper', ['quizid' => $quizid]);
    }
}
