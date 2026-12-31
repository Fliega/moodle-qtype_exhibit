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

/**
 * Terms that learners type into the calculator.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {before, test} from 'node:test';
import {load, page} from './kit/moodle.mjs';

let calculate;
before(async() => {
    page();
    ({calculate} = await load('calculator'));
});

const RIGHT = {
    '2+3*4': 14, '(2+3)*4': 20, '-3^2': -9, '2^3^2': 512, '2^-1': 0.5, '10-4-3': 3, '100/10/2': 5,
    '0.1+0.2': 0.3, '1,5*2': 3, '1.5e3': 1500, '.5+.5': 1, '2pi': 2 * Math.PI, '3(4+1)': 15, '50%': 0.5, '200*15%': 30, '5!': 120, '0!': 1,
    'sin(30)': 0.5, 'sin(180)': 0, 'asin(1)': 90, 'arctan(1)': 45, 'log(1000)': 3, 'ln(e)': 1, 'abs(-4)': 4,
    '6\u00f72\u00d73\u22121': 8, '\u221a(16)': 4, '(2+3': 5, '+7': 7,
};
for (const [term, value] of Object.entries(RIGHT)) {
    test(`${term} = ${value}`, () => {
        const result = calculate(term);
        assert.ok(Math.abs(result - value) < 1e-9, String(result));
    });
}

for (const term of ['2+', '2 3)', 'sin', 'cos 60', 'sqrt 9', 'foo(2)', '1/0', '(-3)!', '2.5!', '171!', 'sqrt(-1)', ')', '1..2', 'constructor(1)', '__proto__',
    'alert(1)', '('.repeat(60) + '1']) {
    test(`No result for ${term.slice(0, 20)}`, () => {
        assert.equal(Number.isFinite(calculate(term)), false);
    });
}

test('The last result can be used again, and angles follow the unit', () => {
    assert.equal(calculate('ans*2', {degrees: true, ans: 21}), 42);
    assert.ok(Math.abs(calculate('sin(pi/2)', {degrees: false, ans: 0}) - 1) < 1e-9);
});
