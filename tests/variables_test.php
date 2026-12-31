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
use qtype_exhibit\local\variables;

/**
 * Tests of variables.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qtype_exhibit\local\variables
 */
final class variables_test extends advanced_testcase {
    /**
     * Definitions that a teacher may write, and whether they work.
     *
     * @return array
     */
    public static function definition_provider(): array {
        return [
            'range' => ['age', 'range', '60..90', '1', true],
            'decimals' => ['ph', 'range', '7.1..7.4', '0.05', true],
            'turned round' => ['age', 'range', '90..60', '1', false],
            'no numbers' => ['age', 'range', 'a..b', '1', false],
            'step of zero' => ['age', 'range', '1..5', '0', false],
            'list' => ['drug', 'list', 'one; two', '', true],
            'empty list' => ['drug', 'list', ' ; ', '', false],
            'name with a space' => ['my age', 'range', '1..5', '1', false],
            'calculated' => ['a', 'question', '+1 a', '', true],
        ];
    }

    /**
     * Problems are found before anything is saved.
     *
     * @dataProvider definition_provider
     * @param string $name
     * @param string $kind
     * @param string $value
     * @param string $step
     * @param bool $valid
     */
    public function test_problem(string $name, string $kind, string $value, string $step, bool $valid): void {
        $problem = variables::problem(['name' => $name, 'kind' => $kind, 'value' => $value, 'step' => $step]);
        $this->assertSame($valid, $problem === null);
    }

    /**
     * The same variant and group always give the same values, inside of the range.
     */
    public function test_generate(): void {
        $rows = variables::clean([
            ['name' => 'na', 'kind' => 'range', 'value' => '115..124', 'step' => '0.5'],
            ['name' => 'drug', 'kind' => 'list', 'value' => 'A & B; <i>C</i>', 'step' => ''],
        ]);
        $seen = [];
        for ($variant = 1; $variant <= 20; $variant++) {
            $values = variables::generate($rows, $variant, 'group');
            $this->assertSame($values, variables::generate($rows, $variant, 'group'));
            $this->assertGreaterThanOrEqual(115, (float) $values['na']);
            $this->assertLessThanOrEqual(124, (float) $values['na']);
            $seen[$values['na']] = true;
        }
        $this->assertGreaterThan(3, count($seen));
    }

    /**
     * Values are escaped in HTML, and unknown names stay as they are.
     */
    public function test_fill(): void {
        $html = variables::fill('<p>{{ drug }} {{other}}</p>', ['drug' => '<i>x</i> & y']);
        $this->assertStringContainsString('&lt;i&gt;x&lt;/i&gt; &amp; y', $html);
        $this->assertStringContainsString('{{other}}', $html);
        $this->assertStringNotContainsString('<i>', $html);
    }
}
