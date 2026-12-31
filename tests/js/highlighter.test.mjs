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
 * Marks of a reader: where they are drawn, how they replace each other, and what is stored.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {key, load, settle, texts} from './kit/moodle.mjs';
import {Selection, start, tab, text} from './exhibit.mjs';

const STORY = '<p>Sodium is <b>very</b> low.</p><p>Value: <span data-qexh-atom="1">118</span> mmol</p>';

/**
 * An exhibit with one text, and a reader who can select in it.
 *
 * @param {Array} [marks]
 * @param {Object} [config]
 * @returns {Promise<Object>}
 */
const open = async(marks = [], config = {}) => {
    const exhibit = await start({tabs: [tab('story', text('story', STORY), {active: true})], config,
        stored: {highlights: typeof marks === 'string' ? marks : JSON.stringify(marks)}});
    const selection = new Selection();
    const panel = exhibit.panel('story');
    return {
        ...exhibit, selection, panel,
        pick: (from, to) => selection.pick(panel.querySelector('[data-qexh-text]'), from, to),
        menu: () => exhibit.root.querySelector('.qexh-popup'),
        use: (label) => exhibit.root.querySelector(`.qexh-popup [aria-label="${label}"]`).click(),
        marks: (kind = '') => [...panel.querySelectorAll(kind ? `mark.qexh-mark-${kind}` : 'mark')].map((mark) => mark.textContent),
        stored: () => JSON.parse(exhibit.field('highlights').value),
    };
};
const mark = (s, e, k = 'y') => ({t: 'story', p: 0, s, e, k});

test('A mark goes over the borders of elements and is stored with its positions', async() => {
    const page = await open();
    page.pick('is', 'low');
    page.use(texts.mark_y);
    assert.deepEqual(page.stored(), [mark(7, 18)]);
    assert.deepEqual(page.marks('y'), ['is ', 'very', ' low']);
    assert.equal(page.panel.querySelector('b').textContent, 'very');
    assert.equal(page.selection.isCollapsed, true);
});

test('A value drawn for this learner counts as one sign, so that marks fit in every attempt', async() => {
    const page = await open([mark(19, 32, 'g')]);
    assert.ok(page.panel.querySelector('[data-qexh-atom]').classList.contains('qexh-mark-g'));
    const {units} = await load('highlighter');
    const list = units(page.panel.querySelector('[data-qexh-text]'));
    assert.equal(list.find((unit) => unit.atom).length, 1);
    assert.equal(list.at(-1).start + list.at(-1).length, 32);
});

test('A new mark replaces what it covers and cuts the rest', async() => {
    const page = await open([mark(0, 14)]);
    page.pick('is', 'very');
    page.use(texts.mark_r);
    assert.deepEqual(page.stored(), [mark(0, 7), mark(7, 14, 'r')]);
    assert.deepEqual(page.marks('r'), ['is ', 'very']);
    page.pick('Sodium', 'very');
    page.use(texts.removemark);
    assert.deepEqual(page.stored(), []);
    assert.deepEqual(page.marks(), []);
    assert.equal(page.panel.querySelector('p').textContent, 'Sodium is very low.');
});

test('At the limit the reader is told, and nothing is lost', async() => {
    const page = await open([mark(0, 3), mark(4, 6)], {max: 2});
    page.pick('low');
    page.use(texts.mark_y);
    assert.equal(page.status(), texts.toomanymarks);
    assert.equal(page.stored().length, 2);
    page.pick('Sod');
    page.use(texts.removemark);
    assert.deepEqual(page.stored(), [mark(4, 6)]);
});

test('The button of the toolbar explains what to do without a selection, and opens the menu with one', async() => {
    const page = await open();
    page.press('mark');
    await settle();
    assert.equal(page.status(), texts.selectfirst);
    page.pick('low');
    page.press('mark');
    await settle();
    assert.equal(page.menu().hidden, false);
    assert.equal(document.activeElement.getAttribute('aria-label'), texts.mark_y);
    key(document.activeElement, 'Escape');
    assert.equal(page.menu().hidden, true);
    assert.equal(document.activeElement.dataset.region, 'scroll');
});

test('The button can be pressed before the menu is ready', async() => {
    const page = await open();
    const {Highlighter} = await load('highlighter');
    page.menu().remove();
    const said = [];
    const fresh = new Highlighter(page.root, {value: '[]', max: 5, readonly: false, save: () => undefined,
        say: (message) => said.push(message), toNotes: null});
    await fresh.enter();
    assert.deepEqual(said, [texts.selectfirst]);
});

test('A selected passage goes to the notes', async() => {
    const page = await open();
    page.pick('low');
    page.use(texts.tonotes);
    await settle();
    assert.equal(page.field('scratchpad').value, '"low"\n');
});

test('A review draws the marks and offers no menu', async() => {
    const page = await open([mark(0, 6), mark(3, 9, 'x')], {readonly: true});
    assert.ok(page.menu() === null);
    assert.deepEqual(page.marks('y'), ['Sod', 'ium']);
    assert.deepEqual(page.marks('x'), ['ium', ' is']);
});

for (const [name, value] of Object.entries({
    'no JSON': '<b>', 'an empty text': '', 'null': 'null',
    'a place behind the end': '[{"t":"story","p":0,"s":500,"e":900,"k":"y"}]',
    'a tab that was deleted': '[{"t":"gone","p":0,"s":0,"e":5,"k":"y"}]',
})) {
    test(`Stored marks that do not fit are ignored: ${name}`, async() => {
        const page = await open(value);
        assert.deepEqual(page.marks(), []);
        page.pick('low');
        page.use(texts.mark_g);
        assert.deepEqual(page.marks('g'), ['low']);
    });
}
