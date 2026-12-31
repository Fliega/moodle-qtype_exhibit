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
 * Reading an exhibit: tabs, notes, small windows, and places that the quiz points to.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {key, load, seen, send, server, settle, texts, type} from './kit/moodle.mjs';
import {Selection, patient, start, tab, text} from './exhibit.mjs';

test('A click shows a tab and keeps it for the next page', async() => {
    const exhibit = await start();
    let heard = 0;
    exhibit.field('activetab').addEventListener('change', () => heard++);
    exhibit.tab('labs').click();
    assert.equal(exhibit.panel('labs').hidden, false);
    assert.equal(exhibit.panel('chart').hidden, true);
    assert.equal(exhibit.tab('labs').getAttribute('aria-selected'), 'true');
    assert.equal(exhibit.tab('chart').tabIndex, -1);
    assert.equal(exhibit.field('activetab').value, 'labs');
    exhibit.tab('labs').click();
    assert.equal(heard, 1);
});

test('Arrow keys, Home and End go through the tabs, also from right to left', async() => {
    const exhibit = await start();
    const now = () => exhibit.root.querySelector('[aria-selected="true"]').dataset.tab;
    const walk = (name) => {
        key(exhibit.tab(now()), name);
        assert.ok(document.activeElement === exhibit.tab(now()));
        return now();
    };
    exhibit.tab('chart').focus();
    assert.deepEqual(['ArrowRight', 'ArrowRight', 'ArrowRight', 'ArrowLeft', 'Home', 'End'].map(walk),
        ['labs', 'outcome', 'chart', 'outcome', 'chart', 'outcome']);
    window.right_to_left = () => true;
    assert.equal(walk('ArrowRight'), 'labs');
    key(exhibit.tab('labs'), 'x');
    assert.equal(now(), 'labs');
});

test('The place in a long text is kept when the reader looks at another tab', async() => {
    const exhibit = await start();
    const scroll = exhibit.root.querySelector('[data-region="scroll"]');
    scroll.scrollTop = 420;
    exhibit.tab('labs').click();
    assert.equal(scroll.scrollTop, 0);
    exhibit.tab('chart').click();
    assert.equal(scroll.scrollTop, 420);
});

test('A passage goes into the notes below what is there, and the autosave of the quiz hears of it', async() => {
    const exhibit = await start({more: {notes: 'Ask about salt\n\n'}});
    assert.equal(exhibit.root.querySelector('[data-region="notes"]').hidden, false);
    let heard = 0;
    exhibit.field('seen').addEventListener('change', () => heard++);
    await exhibit.root.qexhExhibit.toNotes('K>5 & <b>Na<135</b>');
    assert.equal(exhibit.field('scratchpad').value, 'Ask about salt\n"K>5 & <b>Na<135</b>"\n');
    assert.equal(heard, 1);
    assert.equal(exhibit.status(), texts.addedtonotes);
});

test('A passage that does not fit into the notes is not cut in silence', async() => {
    const notes = 'x'.repeat(19990);
    const exhibit = await start({more: {notes}});
    await exhibit.root.qexhExhibit.toNotes('Twelve signs');
    assert.equal(exhibit.field('scratchpad').value, notes);
    assert.equal(exhibit.status(), texts.notesfull);
    await exhibit.root.qexhExhibit.toNotes('Six...');
    assert.equal(exhibit.field('scratchpad').value.length, 20000);
});

test('With the fence, copied text goes to the notes and not to the clipboard', async() => {
    const exhibit = await start({config: {fence: true}});
    const selection = new Selection();
    selection.pick(exhibit.panel('chart'), 'Sodium is low');
    assert.equal(send(exhibit.panel('chart').querySelector('p'), 'copy'), false);
    await settle();
    assert.match(exhibit.field('scratchpad').value, /^"Sodium is low"/);
    // The notes themselves cannot be carried out either.
    assert.equal(send(exhibit.field('scratchpad'), 'copy'), false);
    await settle();
    assert.equal(exhibit.status(), texts.copyoff);
    // A result of the calculator can.
    assert.equal(send(exhibit.root.querySelector('[data-region="calcinput"]'), 'copy'), true);
    assert.equal(send(exhibit.panel('chart'), 'contextmenu'), false);
});

test('The watermark comes back when somebody removes it', async() => {
    const exhibit = await start();
    exhibit.root.querySelector('[data-region="watermark"]').remove();
    await settle();
    assert.match(exhibit.root.querySelector('[data-region="watermark"]').textContent, /Ann Lee \| 5/);
    exhibit.root.querySelector('[data-region="watermark"]').remove();
    await settle();
    assert.equal(exhibit.root.querySelectorAll('[data-region="watermark"]').length, 1);
});

test('Small windows open, close with Escape and give the focus back', async() => {
    const exhibit = await start();
    const button = exhibit.root.querySelector('.qexh-tools [data-action="calculator"]');
    button.click();
    await settle();
    const box = exhibit.root.querySelector('[data-window="calculator"]');
    assert.equal(box.hidden, false);
    const input = box.querySelector('input');
    assert.ok(document.activeElement === input);
    type(input, '2+3*4');
    assert.equal(key(input, 'Enter'), false);
    assert.equal(box.querySelector('[data-region="calcresult"]').textContent, '= 14');
    assert.equal(document.submitted.length, 0);
    key(input, 'Escape');
    await settle();
    assert.equal(box.hidden, true);
    assert.ok(document.activeElement === button);
    exhibit.press('ranges');
    await settle();
    assert.match(exhibit.root.querySelector('[data-window="ranges"]').textContent, /135-145/);
});

test('Two fast clicks on the calculator leave one set of keys', async() => {
    const exhibit = await start();
    const button = exhibit.root.querySelector('.qexh-tools [data-action="calculator"]');
    button.click();
    button.click();
    await settle();
    const keys = [...exhibit.root.querySelectorAll('[data-region="calckeys"] button')].filter((one) => one.textContent.trim() === '7');
    assert.equal(keys.length, 1);
});

test('A device without a voice says so and sends nothing', async() => {
    const exhibit = await start();
    window.speechSynthesis = {getVoices: () => [{localService: false, lang: 'en-GB'}], cancel: () => undefined, speak: assert.fail};
    exhibit.press('tts');
    await settle();
    assert.equal(exhibit.status(), texts.novoice);
    assert.equal(server.requests.length, 0);
});

test('A link of a question opens the tab by key, number or title, and only in its own exhibit', async() => {
    const publish = (value) => seen.listeners['quizaccess_case:focus_exhibit'].forEach((listener) => listener(value));
    const exhibit = await start();
    window.matchMedia = () => ({matches: true});
    publish({slot: 2, tab: 'labs'});
    publish({slot: 1, usage: 8, tab: 'labs'});
    assert.equal(exhibit.panel('labs').hidden, true);
    publish({slot: 1, usage: 7, tab: '2'});
    await settle();
    assert.equal(exhibit.panel('labs').hidden, false);
    publish({slot: '1', tab: ' CHART & Notes '});
    await settle();
    assert.equal(exhibit.panel('chart').hidden, false);
    publish({slot: 1, tab: 'nothing', anchor: '"]'});
    await settle();
    assert.equal(exhibit.panel('chart').hidden, false);
});

test('Evidence is drawn over the marks of the reader and leaves them alone', async() => {
    const exhibit = await start({config: {readonly: true}, stored: {highlights: '[{"t":"chart","p":0,"s":0,"e":6,"k":"g"}]'}});
    window.matchMedia = () => ({matches: true});
    const show = (ranges) => seen.listeners['quizaccess_case:show_evidence'].forEach((listener) => listener({slot: 1, usage: 7, ranges}));
    show([{t: 'chart', p: 0, s: 15, e: 23}]);
    await settle();
    const marks = (name) => [...exhibit.root.querySelectorAll(`.${name}`)].map((mark) => mark.textContent);
    assert.deepEqual(marks('qexh-evidence'), ['Restrict']);
    assert.deepEqual(marks('qexh-mark'), ['Sodium']);
    show([]);
    await settle();
    assert.deepEqual([marks('qexh-evidence'), marks('qexh-mark')], [[], ['Sodium']]);
});

test('A review can be read, but changes nothing', async() => {
    const exhibit = await start({config: {readonly: true}, more: {notes: 'My notes'}});
    exhibit.tab('labs').click();
    assert.equal(exhibit.field('activetab').value, '');
    assert.ok(exhibit.field('scratchpad').hasAttribute('readonly'));
    assert.ok(exhibit.root.querySelector('[data-action="mark"]') === null);
});

test('Names and titles from people stay text', async() => {
    const bad = '<img src=x onerror=alert(1)>';
    const tabs = patient();
    tabs[0].title = bad;
    tabs[1].title = bad;
    const exhibit = await start({tabs});
    server.answers({qtype_exhibit_open_tab: {open: true, wait: 0, html: text('labs', 'x'), js: ''}});
    await exhibit.root.qexhExhibit.fetch('labs');
    assert.equal(exhibit.status(), `"${bad}" is open now.`);
    assert.ok(exhibit.root.querySelector('img') === null);
});

test('Starting twice, or without the exhibit, does nothing', async() => {
    const exhibit = await start({tabs: [tab('one', text('one', 'Text'), {active: true})]});
    const first = exhibit.root.qexhExhibit;
    const module = await load('exhibit_tabs');
    module.init('exhibit', {usage: 7, slot: 1, readonly: false, max: 5});
    module.init('elsewhere', {});
    assert.ok(exhibit.root.qexhExhibit === first);
});

test('A PDF that cannot be loaded is reported, and tried again when the reader comes back', async() => {
    const exhibit = await start({tabs: [
        tab('chart', text('chart', 'Text'), {active: true}),
        tab('scan', '<div data-region="pdf" data-url="https://moodle.test/scan.pdf" data-key="scan" data-base="https://moodle.test/pdfjs/">'
            + '<span data-region="pdfpage">Loading</span><div data-region="pdfpages"></div></div>'),
    ]});
    const scripts = () => [...document.head.querySelectorAll('script')];
    exhibit.tab('scan').click();
    await settle();
    scripts()[0].dispatchEvent(new Event('error'));
    await settle();
    assert.equal(exhibit.root.querySelector('[data-region="pdfpage"]').textContent, texts.pdffailed);
    assert.equal(seen.pending.length, 0);
    exhibit.tab('chart').click();
    exhibit.tab('scan').click();
    await settle();
    assert.equal(scripts().length, 2);
});
