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
 * Every module loads, and the reading times count what they should.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {afterEach, beforeEach, mock, test} from 'node:test';
import {load, modules, page, send} from './kit/moodle.mjs';

beforeEach(() => mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date'], now: 1000000}));
afterEach(() => mock.timers.reset());

for (const name of modules()) {
    test(`${name} loads and exports something`, async() => {
        page();
        assert.ok(Object.keys(await load(name)).length);
    });
}

/**
 * A page with an exhibit and two questions, one of them of another attempt.
 *
 * @param {String} [stored]
 * @returns {Promise<Object>}
 */
const watch = async(stored = '') => {
    page(`<form><input id="dwell"><div class="que essay" id="question-7-2"><textarea></textarea></div>
        <div class="que essay" id="question-8-3"><textarea></textarea></div></form>`);
    const field = document.getElementById('dwell');
    field.value = stored;
    const state = {tab: 'chart'};
    const {track} = await load('dwell');
    const clock = track({field, usage: 7, active: () => state.tab});
    const answers = [...document.querySelectorAll('textarea')];
    return {state, clock, answers, times: () => {
        send(document.body, 'change');
        return JSON.parse(field.value);
    }};
};

test('Seconds count for the tab on the screen and the question in use', async() => {
    const {state, clock, answers, times} = await watch();
    clock.visit('chart');
    mock.timers.tick(5000);
    answers[0].focus();
    mock.timers.tick(3000);
    send(answers[0], 'input');
    state.tab = '';
    mock.timers.tick(2000);
    assert.deepEqual(times(), {tabs: {chart: 8}, visits: {chart: 1}, first: {2: 8}, active: {2: 5}});
});

test('The first answer keeps its time, and questions of another attempt do not count', async() => {
    const {answers, times} = await watch();
    mock.timers.tick(4000);
    send(answers[0], 'input');
    mock.timers.tick(4000);
    send(answers[0], 'input');
    send(answers[1], 'input');
    assert.deepEqual(times().first, {2: 4});
});

test('A page left open, or in the background, does not count', async() => {
    const {times} = await watch();
    for (let second = 0; second < 200; second++) {
        mock.timers.tick(1000);
    }
    assert.equal(times().tabs.chart, 89);
    send(document.body, 'pointermove');
    document.visibilityState = 'hidden';
    mock.timers.tick(5000);
    assert.equal(times().tabs.chart, 89);
});

test('Times of earlier pages go on, and damaged ones start again', async() => {
    const first = await watch('{"tabs":{"chart":40},"visits":[],"first":{"2":3},"active":[]}');
    mock.timers.tick(2000);
    send(first.answers[0], 'input');
    assert.deepEqual([first.times().tabs, first.times().first], [{chart: 42}, {2: 3}]);
    const second = await watch('{"tabs":');
    mock.timers.tick(1000);
    assert.deepEqual(second.times().tabs, {chart: 1});
});

test('A picture grows and shrinks between its limits', async() => {
    page(`<div data-region="picture"><button data-action="zoomout" disabled></button><button data-action="zoomin" disabled></button>
        <div data-region="picturebox"><img alt=""></div></div>`);
    const {open} = await load('media_viewer');
    open(document.body);
    open(document.body);
    const [less, more] = [...document.querySelectorAll('button')];
    const width = () => parseFloat(document.querySelector('img').style.width);
    more.click();
    assert.equal(width(), 150);
    for (let step = 0; step < 10; step++) {
        more.click();
    }
    assert.equal(width(), 800);
    for (let step = 0; step < 12; step++) {
        less.click();
    }
    assert.equal(width(), 100);
    assert.equal(document.querySelector('.qexh-zoomed') === null, true);
});
