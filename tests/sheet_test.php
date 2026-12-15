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

/**
 * Tests for the paper layout helpers.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \quiz_paper\sheet
 */
final class sheet_test extends \basic_testcase {
    public function test_blank_label(): void {
        $this->assertSame('a', sheet::blank_label(0));
        $this->assertSame('b', sheet::blank_label(1));
        $this->assertSame('z', sheet::blank_label(25));
        $this->assertSame('aa', sheet::blank_label(26));
        $this->assertSame('ab', sheet::blank_label(27));
    }

    public function test_single_text_box_on_paper(): void {
        $html = '<input type="hidden" name="q1:1_:sequencecheck" value="1" />' .
            '<label>Answer: <input type="text" name="q1:1_answer" size="80" readonly="readonly" /></label>';
        [$out, $blanks] = sheet::blanks($html, true);
        $this->assertCount(1, $blanks);
        $this->assertSame('', $blanks[0]->label);
        $this->assertTrue($blanks[0]->wide);
        $this->assertStringNotContainsString('type="text"', $out);
        $this->assertStringContainsString('type="hidden"', $out);
        $this->assertStringContainsString('quiz-paper-blank wide', $out);
    }

    public function test_menus_and_gaps_are_labelled_in_order(): void {
        $html = '<p>Outside <select name="q1:1_sub1_answer"><option value="">&nbsp;</option>' .
            '<option value="0">electron</option><option value="1">proton &amp; co</option></select></p>' .
            '<p>Gap <span class="place1 drop active group1 readonly">&#160;</span></p>' .
            '<input type="text" class="form-control formulas_unit" name="q1:1_0_1" />';
        [$out, $blanks] = sheet::blanks($html, true);
        $this->assertCount(3, $blanks);
        $this->assertSame(['a', 'b', 'c'], array_column($blanks, 'label'));
        $this->assertSame(['electron', 'proton & co'], $blanks[0]->choices);
        $this->assertTrue($blanks[2]->unit);
        $this->assertStringNotContainsString('<select', $out);
        $this->assertStringContainsString('(electron / proton &amp; co)', $out);
        $this->assertMatchesRegularExpression('~<span class="place1 drop[^>]*>.*quiz-paper-blanklabel">b<~s', $out);

        // The entry form keeps the boxes and only labels them; drag-and-drop gaps are left alone.
        [$entry, $sameblanks] = sheet::blanks($html, false);
        $this->assertCount(3, $sameblanks);
        $this->assertStringContainsString('<select', $entry);
        $this->assertStringContainsString('quiz-paper-blanklabel">a</span><select', $entry);
        $this->assertStringContainsString('quiz-paper-blanklabel">c</span><input', $entry);
        $this->assertStringNotContainsString('quiz-paper-blanklabel">b<', $entry);
    }

    public function test_work_height(): void {
        $this->assertEquals(0, sheet::work_height(sheet::WORK_NONE, manager::KIND_RENDER, 'formulas', 1));
        $this->assertEquals(3, sheet::work_height(sheet::WORK_CALC, manager::KIND_RENDER, 'formulas', 1));
        $this->assertEquals(4.5, sheet::work_height(sheet::WORK_CALC, manager::KIND_RENDER, 'numerical', 2));
        $this->assertEquals(7.5, sheet::work_height(sheet::WORK_CALC, manager::KIND_RENDER, 'formulas', 10));
        $this->assertEquals(0, sheet::work_height(sheet::WORK_CALC, manager::KIND_SINGLE, 'multichoice', 1));
        $this->assertEquals(2.5, sheet::work_height(sheet::WORK_ALL, manager::KIND_SINGLE, 'multichoice', 1));
        $this->assertEquals(0, sheet::work_height(sheet::WORK_ALL, manager::KIND_MANUAL, 'essay', 5));
        $this->assertEquals(0, sheet::work_height(sheet::WORK_ALL, manager::KIND_RENDER, 'ddmarker', 1));
        $this->assertEquals(0, sheet::work_height(sheet::WORK_ALL, manager::KIND_INFO, 'description', 0));
    }
}
