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
 * Measures how long tabs are read and questions are worked on, in whole seconds.
 *
 * It runs only when the quiz rule asks for it with a class of the page, and the rule tells learners about it. The numbers travel
 * with the next answer that is saved. They never cause a request of their own.
 *
 * @module     qtype_exhibit/dwell
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {parse} from 'qtype_exhibit/util';

/** @type {Number} Seconds without any sign of the person after which the time stands still. */
const IDLE = 90;

/** @type {Set<Function>} One entry for each exhibit of the page. */
const listeners = new Set();

/** @type {Number} Time of the last sign of the person. */
let sign = 0;

/** Starts the one clock of the page. */
const start = () => {
    sign = Date.now();
    ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchmove', 'focusin'].forEach((name) => {
        document.addEventListener(name, () => {
            sign = Date.now();
        }, {passive: true, capture: true});
    });
    setInterval(() => {
        if (document.visibilityState === 'visible' && Date.now() - sign < IDLE * 1000) {
            listeners.forEach((listener) => listener());
        }
    }, 1000);
};

/**
 * Starts to measure for one exhibit.
 *
 * @param {Object} options
 * @param {HTMLInputElement} options.field
 * @param {String} options.usage
 * @param {Function} options.active Key of the tab on the screen, or an empty text
 * @returns {{visit: Function}}
 */
export const track = ({field, usage, active}) => {
    const data = {tabs: {}, visits: {}, first: {}, active: {}, ...parse(field.value, {})};
    ['tabs', 'visits', 'first', 'active'].forEach((part) => {
        // PHP writes an empty list as [].
        data[part] = {...data[part]};
    });
    const began = Date.now();
    const add = (part, key) => {
        data[part][key] = (data[part][key] || 0) + 1;
    };
    const slot = (node) => {
        const question = node?.closest?.('.que:not(.exhibit)');
        const match = question && question.id.match(/^question-(\d+)-(\d+)$/);
        return match && match[1] === String(usage) ? match[2] : null;
    };
    const write = () => {
        field.value = JSON.stringify(data);
    };
    if (!listeners.size) {
        start();
    }
    listeners.add(() => {
        const key = active();
        if (key) {
            add('tabs', key);
        }
        const question = slot(document.activeElement);
        if (question) {
            add('active', question);
        }
    });
    ['input', 'change'].forEach((name) => document.addEventListener(name, (event) => {
        const question = slot(event.target);
        if (question && data.first[question] === undefined) {
            data.first[question] = Math.round((Date.now() - began) / 1000);
        }
        write();
    }, true));
    field.form?.addEventListener('submit', write, true);
    return {
        visit: (key) => add('visits', key),
    };
};
