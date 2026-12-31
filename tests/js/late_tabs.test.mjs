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
 * Tabs that open later: the clock, the answers of the server, and a server that does not answer.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {afterEach, beforeEach, mock, test} from 'node:test';
import {refusal, seen, send, server, settle, texts, type} from './kit/moodle.mjs';
import {start, tab, text} from './exhibit.mjs';

const OPEN = {open: true, wait: 0, html: text('labs', 'Sodium 118'), js: ''};

beforeEach(() => {
    mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date'], now: 1000000});
    mock.method(Math, 'random', () => 0);
});
afterEach(() => {
    mock.timers.reset();
    mock.restoreAll();
});

/**
 * Lets time pass.
 *
 * @param {Number} seconds
 */
const pass = async(seconds) => {
    mock.timers.tick(seconds * 1000);
    await settle();
};

test('The clock counts down, and the tab opens without taking the reader away', async() => {
    const exhibit = await start();
    server.answers({qtype_exhibit_open_tab: OPEN});
    await pass(1);
    assert.equal(exhibit.panel('labs').querySelector('[data-region="countdown"]').textContent, '0:59');
    assert.equal(server.requests.length, 0);
    await pass(59);
    assert.deepEqual(server.requests.map((one) => one.args), [{usageid: 7, slot: 1, tabkey: 'labs'}]);
    assert.match(exhibit.panel('labs').textContent, /Sodium 118/);
    assert.ok(exhibit.panel('labs').querySelector('[data-region="locked"]') === null);
    assert.ok(exhibit.tab('labs').querySelector('[data-region="chip"]') === null);
    assert.equal(exhibit.panel('chart').hidden, false);
    assert.equal(exhibit.panel('labs').hidden, true);
    assert.equal(exhibit.field('unlocked').value, 'labs');
    assert.equal(exhibit.status(), '"Na<135" is open now.');
    await pass(600);
    assert.equal(server.requests.length, 1);
    assert.equal(seen.pending.length, 0);
});

test('A server whose clock is behind is asked again after the time it names', async() => {
    const exhibit = await start();
    let answer = {open: false, wait: 7, html: '', js: ''};
    server.answers({qtype_exhibit_open_tab: () => answer});
    await pass(60);
    assert.ok(exhibit.panel('labs').dataset.locked);
    answer = OPEN;
    await pass(6);
    assert.equal(server.requests.length, 1);
    await pass(1);
    assert.equal(server.requests.length, 2);
    assert.match(exhibit.panel('labs').textContent, /Sodium 118/);
});

for (const state of ['refused', 'down', 'garbage', 'hanging']) {
    test(`Server ${state}: the reader is told, and can try again`, async() => {
        const exhibit = await start();
        type(document.getElementById('essay'), 'My answer');
        server.state = state;
        await pass(60);
        await pass(20);
        const panel = exhibit.panel('labs');
        assert.equal(panel.querySelector('[data-region="countdown"]').textContent, texts.openfailed);
        assert.equal(panel.querySelectorAll('[data-action="retry"]').length, 1);
        exhibit.press('retry', panel);
        await pass(20);
        assert.equal(panel.querySelectorAll('[data-action="retry"]').length, 1);
        assert.equal(document.getElementById('essay').value, 'My answer');
        assert.equal(seen.pending.length, 0);
        server.state = 'ok';
        server.answers({qtype_exhibit_open_tab: OPEN});
        exhibit.press('retry', panel);
        await settle();
        assert.match(panel.textContent, /Sodium 118/);
        assert.ok(panel.querySelector('[data-action="retry"]') === null);
    });
}

test('An ended login does not take the page and its answers away', async() => {
    const exhibit = await start();
    type(document.getElementById('essay'), 'My answer');
    server.state = 'loggedout';
    await pass(60);
    assert.deepEqual(seen.signin, []);
    assert.deepEqual(seen.went, []);
    assert.equal(exhibit.panel('labs').querySelector('[data-region="countdown"]').textContent, texts.sessionended);
    assert.equal(document.getElementById('essay').value, 'My answer');
});

test('Two clicks on "Try again" in the same moment open the tab once, with the marks of the reader', async() => {
    const exhibit = await start({stored: {highlights: '[{"t":"labs","p":0,"s":0,"e":6,"k":"y"}]'}});
    server.state = 'refused';
    await pass(60);
    server.state = 'ok';
    server.answers({qtype_exhibit_open_tab: OPEN});
    const again = exhibit.panel('labs').querySelector('[data-action="retry"]');
    again.click();
    again.click();
    await settle();
    assert.equal(server.requests.length, 2);
    assert.equal(exhibit.panel('labs').querySelector('mark').textContent, 'Sodium');
    assert.equal(exhibit.field('unlocked').value, 'labs');
});

test('The message of a failed request goes away when the server answers "not yet"', async() => {
    const exhibit = await start();
    server.state = 'refused';
    await pass(60);
    server.state = 'ok';
    server.answers({qtype_exhibit_open_tab: {open: false, wait: 30, html: '', js: ''}});
    const panel = exhibit.panel('labs');
    exhibit.press('retry', panel);
    await settle();
    assert.equal(panel.querySelector('[data-region="countdown"]').hidden, true);
    assert.ok(panel.querySelector('[data-action="retry"]') === null);
});

test('A refusal of the server is told in the same words, without its code', async() => {
    const exhibit = await start();
    server.answers({qtype_exhibit_open_tab: refusal('error_noattempt', 'dml_missing_record_exception')});
    await pass(60);
    assert.doesNotMatch(exhibit.root.textContent, /dml_|error_/);
    assert.ok(exhibit.panel('labs').querySelector('[data-action="retry"]'));
});

test('A tab without a hint shows no clock and asks quietly', async() => {
    const exhibit = await start({tabs: [
        tab('chart', text('chart', 'Text'), {active: true}),
        tab('late', '', {locked: true, wait: 30, quiet: true, locktext: 'Not open yet'}),
    ]});
    server.answers({qtype_exhibit_open_tab: {...OPEN, html: text('late', 'Surprise')}});
    await pass(29);
    assert.equal(exhibit.panel('late').querySelector('[data-region="countdown"]').hidden, true);
    assert.equal(server.requests.length, 0);
    await pass(1);
    assert.match(exhibit.panel('late').textContent, /Surprise/);
});

test('An exhibit for work without a connection opens its tab without the server', async() => {
    const exhibit = await start({config: {offline: true}, tabs: [
        tab('chart', text('chart', 'Text'), {active: true}),
        tab('labs', text('labs', 'Sodium 118'), {locked: true, wait: 60, locktext: 'Opens later'}),
    ]});
    server.state = 'refused';
    assert.equal(exhibit.panel('labs').querySelector('[data-region="content"]').hidden, true);
    await pass(60);
    assert.equal(server.requests.length, 0);
    assert.equal(exhibit.panel('labs').querySelector('[data-region="content"]').hidden, false);
});

test('In a review nothing counts down and nobody is asked', async() => {
    const exhibit = await start({config: {readonly: true}});
    await pass(120);
    assert.equal(server.requests.length, 0);
    assert.equal(exhibit.panel('labs').querySelector('[data-region="countdown"]').hidden, true);
    assert.equal(exhibit.panel('outcome').querySelector('[data-action="unlock"]').hidden, true);
});

test('The button that saves the answer sends the page once and comes back to the tab', async() => {
    const exhibit = await start();
    exhibit.tab('outcome').click();
    const button = exhibit.panel('outcome').querySelector('[data-action="unlock"]');
    assert.equal(button.hidden, false);
    send(button, 'click');
    assert.equal(document.submitted.length, 1);
    assert.equal(exhibit.field('activetab').value, 'outcome');
});
