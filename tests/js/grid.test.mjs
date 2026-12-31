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
 * The editor for tables: reading pasted text, the keyboard, and changes of the shape.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {key, load, page, send, settle, texts, type} from './kit/moodle.mjs';

/**
 * Opens a table.
 *
 * @param {String} content
 * @returns {Promise<Object>}
 */
const open = async(content) => {
    page('<div id="box"></div>');
    const Grid = (await load('grid_editor')).default;
    const box = document.getElementById('box');
    let kept = null;
    const grid = new Grid(box, content, (json) => {
        kept = JSON.parse(json);
    });
    await settle();
    return {grid, box, kept: () => kept, cell: (row, column) => box.querySelector(`[data-cell="${row}-${column}"]`),
        tool: (label) => [...box.querySelectorAll('.qexh-gridbar button')].find((one) => one.textContent.trim() === label)};
};

const SOURCES = {
    'tabs of a spreadsheet': ['A\tB\r\n1\t2', [['A', 'B'], ['1', '2']]],
    'semicolons with a comma in a number': ['A;B\n1,5;2', [['A', 'B'], ['1,5', '2']]],
    'quotes, also doubled, with a line break': ['A,B\n"x, ""y""\nz",2', [['A', 'B'], ['x, "y"\nz', '2']]],
    'rows of different length': ['A,B,C\n1', [['A', 'B', 'C'], ['1', '', '']]],
    'stored rows': ['[["A","B"],["<5",2]]', [['A', 'B'], ['<5', '2']]],
    'a text that only looks like JSON': ['[x], y', [['[x]', 'y']]],
    'a mark at the beginning of the file': ['\ufeffA,B', [['A', 'B']]],
};
for (const [name, [source, rows]] of Object.entries(SOURCES)) {
    test(`Reads ${name}`, async() => {
        page();
        assert.deepEqual((await load('grid_editor')).default.parse(source), rows);
    });
}

test('A table that is too large is cut to what the server accepts', async() => {
    page();
    const Grid = (await load('grid_editor')).default;
    const rows = Grid.parse(Array.from({length: 700}, () => Array(50).fill('1').join(',')).join('\n'));
    assert.deepEqual([rows.length, rows[0].length], [501, 30]);
});

test('Return goes down and adds a row at the end, arrows stop at the edge', async() => {
    const table = await open('A,B\n1,2');
    table.cell(0, 1).focus();
    key(table.cell(0, 1), 'Enter');
    assert.equal(document.activeElement.dataset.cell, '1-1');
    key(table.cell(1, 1), 'Enter');
    assert.equal(document.activeElement.dataset.cell, '2-1');
    assert.deepEqual(table.kept(), [['A', 'B'], ['1', '2'], ['', '']]);
    key(document.activeElement, 'ArrowDown');
    assert.equal(document.activeElement.dataset.cell, '2-1');
});

test('A pasted piece makes the table wider and longer, one value stays an ordinary paste', async() => {
    const table = await open('A,B\n1,2');
    const paste = (text) => send(table.cell(1, 1), 'paste', {clipboardData: {getData: () => text}});
    assert.equal(paste('7'), true);
    assert.equal(paste('7\t8\n9\t10\n'), false);
    assert.deepEqual(table.kept(), [['A', 'B', ''], ['1', '7', '8'], ['', '9', '10']]);
});

test('High and low are set, changed and taken away', async() => {
    const table = await open('Test,Result\nPotassium,5.9 [HH]');
    const value = () => table.kept()[1][1];
    table.cell(1, 1).focus();
    table.tool(texts.marklow).click();
    assert.equal(value(), '5.9 [L]');
    table.tool(texts.markhigh).click();
    assert.equal(value(), '5.9 [H]');
    table.tool(texts.markhigh).click();
    assert.equal(value(), '5.9');
});

test('The last column and the head cannot be deleted', async() => {
    const table = await open('A\n1');
    const erasers = [...table.box.querySelectorAll('.qexh-eraser')];
    assert.deepEqual(erasers.map((one) => one.disabled), [true, true, false]);
    erasers[2].click();
    assert.deepEqual(table.kept(), [['A']]);
});

test('A cell with HTML stays text', async() => {
    const table = await open('[["<img src=x onerror=alert(1)>"],["1"]]');
    assert.ok(table.box.querySelector('img') === null);
    type(table.cell(1, 0), 'p<0.05');
    assert.equal(table.kept()[1][0], 'p<0.05');
});
