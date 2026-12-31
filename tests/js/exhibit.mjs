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
 * An exhibit on the page of a quiz, and the selection of a reader, for the tests.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, page, settle, template} from './kit/moodle.mjs';

// The clock of a late tab runs until its page is closed. It must not keep the test run waiting.
const {setInterval: every} = globalThis;
globalThis.setInterval = (...all) => every(...all).unref();

/**
 * Tab of the page as the server describes it.
 *
 * @param {String} key
 * @param {String} html
 * @param {Object} [more]
 * @returns {Object}
 */
export const tab = (key, html, more = {}) => ({
    id: 'exhibit', key, title: key, icon: 'fa-file-lines', locked: false, wait: 0, quiet: false, answer: false, active: false,
    locktext: '', html, ...more,
});

/**
 * Content of a tab with one text.
 *
 * @param {String} key
 * @param {String} html
 * @returns {String}
 */
export const text = (key, html) => `<div class="qexh-text" data-qexh-text="${key}" data-page="0">${html}</div>`;

/** A case: a chart, a table that opens after a minute and an outcome that opens after an answer. */
export const patient = () => [
    tab('chart', text('chart', '<p>Sodium is low. <b>Restrict</b> fluids.</p>'), {title: 'Chart & notes', active: true}),
    tab('labs', '', {title: 'Na<135', locked: true, wait: 60, locktext: 'Opens later'}),
    tab('outcome', '', {title: 'Outcome', locked: true, answer: true, locktext: 'Opens once question 1 is answered'}),
];

/**
 * Opens the page of a quiz with one exhibit.
 *
 * @param {Object} [options]
 * @param {Object[]} [options.tabs]
 * @param {Object} [options.stored] Values of the hidden fields
 * @param {Object} [options.config] Settings of the module
 * @param {Object} [options.more] Other values for the template
 * @returns {Promise<Object>}
 */
export const start = async({tabs = patient(), stored = {}, config = {}, more = {}} = {}) => {
    const readonly = config.readonly ?? false;
    const fields = {seen: 1, highlights: '[]', activetab: '', unlocked: '', dwell: '', ...stored};
    page(`<form id="responseform">${template('exhibit_container', {
        id: 'exhibit', readonly, tabs, hastabs: true, single: tabs.length === 1, highlighter: true, scratchpad: true, notes: '',
        maxnotes: 20000, notesname: readonly ? '' : 'q7:1_scratchpad', watermark: {id: 'exhibit', person: 'Ann Lee | 5', trace: '10:15'},
        calculator: true, tts: true,
        ranges: {head: ['Test', 'Range'], rows: [['Sodium', '135-145']]},
        fields: Object.entries(fields).map(([field, value]) => ({field, value, name: readonly ? '' : `q7:1_${field}`})),
        ...more,
    })}</form><textarea id="essay"></textarea>`);
    window.right_to_left = () => false;
    const module = await load('exhibit_tabs');
    module.init('exhibit', {usage: 7, slot: 1, readonly, fence: false, offline: false, max: 200, ...config});
    await settle();
    const root = document.getElementById('exhibit');
    return {
        root,
        field: (name) => root.querySelector(`[data-field="${name}"]`),
        tab: (key) => root.querySelector(`[data-tab="${key}"]`),
        panel: (key) => root.querySelector(`[data-panel="${key}"]`),
        press: (action, within = root) => within.querySelector(`[data-action="${action}"]`).click(),
        status: () => root.querySelector('[data-region="status"]').textContent,
    };
};

/** Texts below a node, in the order of the page. */
const inside = (node) => (node.nodeType === 3 ? [node] : node.childNodes.flatMap(inside));

/** Texts and elements below a node, in the order of the page. */
const all = (node) => [node, ...(node.childNodes ?? []).flatMap(all)];

/** The selection of the reader. The page of the tests has none of its own. */
export class Selection {
    /** Starts without a selection. */
    constructor() {
        this.range = null;
        window.getSelection = () => this;
        globalThis.getSelection = window.getSelection;
    }

    /**
     * Selects from the first letter of one passage to the last letter of another.
     *
     * @param {HTMLElement} root
     * @param {String} from
     * @param {String} [to]
     */
    pick(root, from, to = from) {
        const nodes = inside(root);
        const first = nodes.find((node) => node.data.includes(from));
        const last = nodes.find((node) => node.data.includes(to));
        const order = all(root);
        const place = (node) => order.indexOf(node);
        const end = (node) => Math.max(...all(node).map(place));
        this.range = {
            startContainer: first, startOffset: first.data.indexOf(from),
            endContainer: last, endOffset: last.data.indexOf(to) + to.length,
            intersectsNode: (node) => place(node) >= 0 && place(node) <= place(last) && end(node) >= place(first),
            getClientRects: () => [{top: 100, bottom: 120, left: 50, right: 90}],
        };
        this.words = from === to ? from : `${from} ... ${to}`;
        document.dispatchEvent(new Event('selectionchange'));
    }

    get rangeCount() {
        return this.range ? 1 : 0;
    }
    get isCollapsed() {
        return !this.range;
    }
    get anchorNode() {
        return this.range?.startContainer ?? null;
    }
    getRangeAt() {
        return this.range;
    }
    removeAllRanges() {
        this.range = null;
    }
    addRange(range) {
        this.range = range;
    }
    toString() {
        return this.range ? this.words : '';
    }
}
