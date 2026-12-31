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
use qtype_exhibit\local\annotations;
use qtype_exhibit\local\config;

/**
 * Tests of stored marks and times. Both come from the browser and can hold anything.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qtype_exhibit\local\annotations
 */
final class annotations_test extends advanced_testcase {
    /**
     * Values that a changed browser could send.
     *
     * @return array
     */
    public static function bad_provider(): array {
        return [
            'nothing' => [null],
            'no json' => ['<script>alert(1)</script>'],
            'a number' => ['5'],
            'a text in the list' => ['["x"]'],
            'wrong key' => ['[{"t":"<b>x</b>","p":0,"s":1,"e":2,"k":"y"}]'],
            'end before start' => ['[{"t":"chart","p":0,"s":5,"e":2,"k":"y"}]'],
            'negative' => ['[{"t":"chart","p":-1,"s":1,"e":2,"k":"y"}]'],
            'text as number' => ['[{"t":"chart","p":0,"s":"1","e":2,"k":"y"}]'],
            'unknown kind' => ['[{"t":"chart","p":0,"s":1,"e":2,"k":"\" onclick=\""}]'],
        ];
    }

    /**
     * Bad marks are dropped.
     *
     * @dataProvider bad_provider
     * @param string|null $json
     */
    public function test_bad_highlights(?string $json): void {
        $this->assertSame([], annotations::highlights($json));
    }

    /**
     * Good marks stay, and their number is limited.
     */
    public function test_highlights(): void {
        $mark = ['t' => 'chart', 'p' => 0, 's' => 4, 'e' => 9, 'k' => 'y'];
        $this->assertSame([$mark], annotations::highlights(json_encode([$mark + ['x' => 'extra']])));
        $many = json_encode(array_fill(0, config::MAX_HIGHLIGHTS + 50, $mark));
        $this->assertCount(config::MAX_HIGHLIGHTS, annotations::highlights($many));
    }

    /**
     * Times have a limit, and strange names are dropped.
     */
    public function test_dwell(): void {
        $times = annotations::dwell(
            '{"tabs":{"chart":12.6,"<x>":5,"labs":-3},"first":{"2":4,"a":1},"active":{"2":999999999},"visits":7}'
        );
        $this->assertSame(['chart' => 12], $times['tabs']);
        $this->assertSame([2 => 4], $times['first']);
        $this->assertSame([2 => DAYSECS], $times['active']);
        $this->assertSame([], $times['visits']);
        $this->assertSame([], annotations::dwell('[1,')['tabs']);
    }
}
