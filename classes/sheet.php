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

use html_writer;

/**
 * Paper layout helpers: answer blanks, work space and the answer sheet.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sheet {
    /** @var string no work space. */
    const WORK_NONE = 'none';
    /** @var string work space under calculation questions. */
    const WORK_CALC = 'calc';
    /** @var string work space under every question. */
    const WORK_ALL = 'all';

    /** @var string[] question types that are calculations. */
    const CALC_QTYPES = ['formulas', 'numerical', 'calculated', 'calculatedsimple', 'calculatedmulti'];

    /** @var string[] question types answered by drawing on the question itself. */
    const DRAW_QTYPES = ['simpledraw', 'drawing', 'ddmarker', 'ddimageortext'];

    /** @var string the answer boxes in a rendered question, in document order. */
    const BLANK_PATTERN = '~<input\b[^>]*>|<select\b[^>]*>.*?</select>|<span class="place\d+ drop\b[^"]*">~si';

    /**
     * Find the answer boxes of a rendered question and label them a, b, c… when there is more than one.
     *
     * In paper mode, text boxes become write-in blanks and drop-down menus become a blank with their
     * choices printed next to it. Otherwise (the entry form) the boxes are kept and only labelled.
     *
     * @param string $html the rendered question.
     * @param bool $paper true for the printed paper.
     * @return array [string $html, stdClass[] $blanks] each blank: label ('' if only one), wide (bool), unit (bool).
     */
    public static function blanks(string $html, bool $paper): array {
        $blanks = [];
        preg_replace_callback(self::BLANK_PATTERN, function ($m) use (&$blanks) {
            $blank = self::describe_blank($m[0]);
            if ($blank) {
                $blanks[] = $blank;
            }
            return $m[0];
        }, $html);

        $count = count($blanks);
        foreach ($blanks as $i => $blank) {
            $blank->label = $count > 1 ? self::blank_label($i) : '';
        }

        $i = 0;
        $html = preg_replace_callback(self::BLANK_PATTERN, function ($m) use (&$i, $blanks, $paper) {
            $tag = $m[0];
            if (!self::describe_blank($tag)) {
                return $tag;
            }
            $blank = $blanks[$i++];
            $label = $blank->label === '' ? '' : html_writer::span($blank->label, 'quiz-paper-blanklabel');
            if (str_starts_with(strtolower($tag), '<span')) {
                // A drag-and-drop gap stays a box; on paper it gets its label. The entry form leaves
                // these alone, because the drag-and-drop script owns their contents.
                return $paper ? $tag . $label : $tag;
            }
            if (!$paper) {
                return $label . $tag;
            }
            $out = html_writer::span($label, 'quiz-paper-blank' . ($blank->wide ? ' wide' : ''));
            if ($blank->choices) {
                $out .= ' ' . html_writer::span(
                    '(' . implode(' / ', array_map('s', $blank->choices)) . ')',
                    'quiz-paper-choices'
                );
            }
            return $out;
        }, $html);

        return [$html, $blanks];
    }

    /**
     * What kind of answer box an HTML tag is, if it is one.
     *
     * @param string $tag an input, select or drop-zone tag.
     * @return \stdClass|null label, wide, unit, choices.
     */
    protected static function describe_blank(string $tag): ?\stdClass {
        $blank = (object) ['label' => '', 'wide' => false, 'unit' => false, 'choices' => []];
        if (preg_match('~^<input\b~i', $tag)) {
            if (!preg_match('~\btype="(text|number)"~i', $tag)) {
                return null;
            }
            $blank->wide = preg_match('~\bsize="(\d+)"~', $tag, $size) && (int) $size[1] >= 20;
            $blank->unit = (bool) preg_match('~\bformulas_unit\b~', $tag);
            return $blank;
        }
        if (preg_match('~^<select\b~i', $tag)) {
            preg_match_all('~<option\b[^>]*>(.*?)</option>~si', $tag, $options);
            foreach ($options[1] as $text) {
                $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \u{a0}\t\n\r");
                if ($text !== '') {
                    $blank->choices[] = $text;
                }
            }
            return $blank;
        }
        return $blank;
    }

    /**
     * Label of the i-th blank: a, b, … z, aa, ab, …
     *
     * @param int $i zero-based.
     * @return string
     */
    public static function blank_label(int $i): string {
        $label = '';
        $i += 1;
        while ($i > 0) {
            $i -= 1;
            $label = chr(ord('a') + $i % 26) . $label;
            $i = intdiv($i, 26);
        }
        return $label;
    }

    /**
     * Height of the work space under a question, in cm (0 for none).
     *
     * @param string $mode one of the WORK_ constants.
     * @param string $kind the slot kind (manager::KIND_…).
     * @param string $qtype the question type name.
     * @param float $maxmark
     * @return float
     */
    public static function work_height(string $mode, string $kind, string $qtype, float $maxmark): float {
        if ($mode === self::WORK_NONE || $kind === manager::KIND_INFO || $kind === manager::KIND_MANUAL) {
            return 0;
        }
        if (in_array($qtype, self::DRAW_QTYPES)) {
            return 0;
        }
        $marks = max(1, min(4, $maxmark));
        if (in_array($qtype, self::CALC_QTYPES)) {
            return 3 + 1.5 * ($marks - 1);
        }
        return $mode === self::WORK_ALL ? 2.5 : 0;
    }

    /**
     * Should a multiple-choice question print its choices side by side, and in how many columns?
     *
     * @param \question_attempt $qa
     * @return int 1, 2 or 4.
     */
    public static function choice_columns(\question_attempt $qa): int {
        $question = $qa->get_question(false);
        if (!isset($question->answers) || !is_array($question->answers)) {
            return 1;
        }
        $longest = 0;
        foreach ($question->answers as $answer) {
            if (preg_match('~<(img|table|br|p\b[^>]*>.*<p)~si', $answer->answer)) {
                return 1;
            }
            $longest = max($longest, \core_text::strlen(trim(strip_tags($answer->answer))));
        }
        if ($longest <= 12) {
            return 4;
        }
        return $longest <= 32 ? 2 : 1;
    }

    /**
     * The correct choices of a multiple-choice or true/false question, formatted as in the question.
     *
     * @param \question_attempt $qa
     * @param string $kind manager::KIND_SINGLE, KIND_MULTI or KIND_TRUEFALSE.
     * @param array $correct the question's correct response.
     * @return string HTML
     */
    public static function correct_choices_html(\question_attempt $qa, string $kind, array $correct): string {
        $question = $qa->get_question();
        if ($kind === manager::KIND_TRUEFALSE) {
            return s($question->summarise_response($correct));
        }
        $order = $question->get_order($qa);
        $positions = [];
        if ($kind === manager::KIND_SINGLE) {
            if (isset($correct['answer'])) {
                $positions[] = (int) $correct['answer'];
            }
        } else {
            foreach ($correct as $name => $value) {
                if ($value && preg_match('~^choice(\d+)$~', $name, $m)) {
                    $positions[] = (int) $m[1];
                }
            }
        }
        $texts = [];
        foreach ($positions as $pos) {
            if (!isset($order[$pos]) || !isset($question->answers[$order[$pos]])) {
                continue;
            }
            $ans = $question->answers[$order[$pos]];
            $texts[] = $question->make_html_inline($question->format_text(
                $ans->answer,
                $ans->answerformat,
                $qa,
                'question',
                'answer',
                $ans->id
            ));
        }
        return implode('; ', $texts);
    }

    /**
     * The header at the top of each printed page set: course, quiz name, version and name lines.
     *
     * @param string $context the line above the title (site and course).
     * @param string $title quiz name, with any suffix.
     * @param string $code version code.
     * @param bool $fields include the Name / Date / Period lines.
     * @return string HTML
     */
    public static function header(string $context, string $title, string $code, bool $fields): string {
        $out = html_writer::div(
            html_writer::div(
                html_writer::div($context, 'quiz-paper-context') .
                html_writer::tag('h2', $title),
                'quiz-paper-title'
            ) .
            html_writer::div(
                html_writer::span(get_string('version', 'quiz_paper'), 'quiz-paper-versionword') .
                html_writer::span($code, 'quiz-paper-versionletter'),
                'quiz-paper-versioncode'
            ),
            'quiz-paper-head'
        );
        if ($fields) {
            $line = fn($key, $class) => html_writer::span(
                html_writer::span(get_string($key, 'quiz_paper'), 'quiz-paper-fieldname') .
                html_writer::span('', 'quiz-paper-fieldline'),
                'quiz-paper-field ' . $class
            );
            $out .= html_writer::div(
                $line('namefield', 'name') . $line('datefield', 'date') . $line('periodfield', 'period'),
                'quiz-paper-fields'
            );
        }
        return $out;
    }

    /**
     * The answer sheet for one version, in the same order as the answer entry form.
     *
     * @param \question_usage_by_activity $quba the version's template.
     * @param \stdClass[] $slots from manager::get_paper_slots().
     * @param array $blanks slot => blanks from self::blanks().
     * @return string HTML
     */
    public static function answer_sheet(\question_usage_by_activity $quba, array $slots, array $blanks): string {
        $letterkinds = [manager::KIND_SINGLE, manager::KIND_MULTI, manager::KIND_TRUEFALSE];
        $letters = array_filter($slots, fn($s) => in_array($s->kind, $letterkinds));
        $others = array_filter($slots, fn($s) => $s->number !== null && !in_array($s->kind, $letterkinds));

        $out = '';
        if ($letters) {
            $out .= html_writer::tag('h3', get_string('lettersheading', 'quiz_paper'));
            $rows = '';
            foreach ($letters as $info) {
                $question = $quba->get_question_attempt($info->slot)->get_question(false);
                if ($info->kind === manager::KIND_TRUEFALSE) {
                    $labels = ['T', 'F'];
                } else {
                    $numbers = manager::uses_numbers($question);
                    $labels = [];
                    for ($i = 0; $i < $info->choices; $i++) {
                        $labels[] = manager::position_label($i, $numbers);
                    }
                }
                $bubbles = '';
                foreach ($labels as $label) {
                    $bubbles .= html_writer::span($label, 'quiz-paper-bubble');
                }
                $note = $info->kind === manager::KIND_MULTI ?
                    html_writer::span(get_string('allthatapply', 'quiz_paper'), 'quiz-paper-note') : '';
                $rows .= html_writer::div(
                    html_writer::span($info->number, 'quiz-paper-qnum') . $bubbles . $note,
                    'quiz-paper-sheetrow'
                );
            }
            $out .= html_writer::div($rows, 'quiz-paper-bubbles');
        }

        if ($others) {
            $out .= html_writer::tag('h3', get_string('writtenheading', 'quiz_paper'));
            $rows = '';
            foreach ($others as $info) {
                $boxes = '';
                $list = $blanks[$info->slot] ?? [];
                if ($info->kind === manager::KIND_MANUAL || !$list) {
                    $boxes = html_writer::span(get_string('answeronpage', 'quiz_paper'), 'quiz-paper-note');
                } else {
                    foreach ($list as $blank) {
                        $label = $blank->label === '' ? '' : html_writer::span($blank->label, 'quiz-paper-boxlabel');
                        $unit = $blank->unit ? html_writer::span(get_string('unit', 'quiz_paper'), 'quiz-paper-note') : '';
                        $boxes .= html_writer::span(
                            $label . html_writer::span('', 'quiz-paper-box') . $unit,
                            'quiz-paper-boxwrap' . ($blank->wide ? ' wide' : '')
                        );
                    }
                }
                $rows .= html_writer::div(
                    html_writer::span($info->number, 'quiz-paper-qnum') . $boxes,
                    'quiz-paper-sheetrow'
                );
            }
            $out .= html_writer::div($rows, 'quiz-paper-written');
        }
        return $out;
    }
}
