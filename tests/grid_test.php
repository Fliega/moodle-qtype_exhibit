<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace qtype_exhibit;

use advanced_testcase;
use qtype_exhibit\local\grid;

/**
 * Tests of tables.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qtype_exhibit\local\grid
 */
final class grid_test extends advanced_testcase {
    /**
     * Texts that people paste, with the first row they expect.
     *
     * @return array
     */
    public static function text_provider(): array {
        return [
            'bars' => ["Test | Result\nSodium | 118", ['Test', 'Result'], ['Sodium', '118']],
            'spreadsheet' => ["Test\tResult\nSodium\t118", ['Test', 'Result'], ['Sodium', '118']],
            'csv' => ["Test,Result\n\"Sodium, serum\",118", ['Test', 'Result'], ['Sodium, serum', '118']],
        ];
    }

    /**
     * A table is read from any of these forms.
     *
     * @dataProvider text_provider
     * @param string $text
     * @param array $head
     * @param array $row
     */
    public function test_parse(string $text, array $head, array $row): void {
        $grid = grid::parse($text);
        $this->assertSame($head, $grid['head']);
        $this->assertSame($row, $grid['rows'][0]);
    }

    /**
     * Marks for high and low values, and names for links.
     */
    public function test_flag_and_anchor(): void {
        $this->assertSame(['118', 'low'], grid::flag('118 [L]'));
        $this->assertSame(['148/90', 'high'], grid::flag('148/90 [H]'));
        $this->assertSame('118', grid::flag('118')[0]);
        $this->assertSame('sodium', grid::anchor('Sodium'));
        $this->assertDoesNotMatchRegularExpression('/[^\w.-]/', grid::anchor('Blood <pressure> "x"'));
    }
}
