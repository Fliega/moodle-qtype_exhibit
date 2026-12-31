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
 * Marks passages of an exhibit.
 *
 * A mark is stored as {t: key of the tab, p: page, s: start, e: end, k: kind}. Start and end count the characters of one text
 * region. Everything a script may draw later, or that differs between learners (formulas, values of variables), counts as one
 * character, so the numbers stay right in every browser, for every variant and in the heatmap of the whole course.
 *
 * @module     qtype_exhibit/highlighter
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import {button, make, parse} from 'qtype_exhibit/util';

/** @type {String} Pieces that count as one character. */
const ATOMS = '[data-qexh-atom], .filter_mathjaxloader_equation .nolink';

/** @type {String[]} Colours, then the strike. */
const KINDS = ['y', 'g', 'r', 'x'];

/**
 * Lists the texts and atoms of a region with their position.
 *
 * @param {HTMLElement} region
 * @returns {Array<{node: Node, start: Number, length: Number, atom: Boolean}>}
 */
export const units = (region) => {
    const list = [];
    let position = 0;
    const walk = (parent) => {
        parent.childNodes.forEach((node) => {
            if (node.nodeType === Node.TEXT_NODE) {
                if (node.length) {
                    list.push({node, start: position, length: node.length, atom: false});
                    position += node.length;
                }
            } else if (node.nodeType === Node.ELEMENT_NODE) {
                if (node.matches(ATOMS)) {
                    list.push({node, start: position, length: 1, atom: true});
                    position++;
                } else if (!node.matches('script, style, [data-qexh-skip]')) {
                    walk(node);
                }
            }
        });
    };
    walk(region);
    return list;
};

/**
 * Position of a selection inside of one region.
 *
 * @param {HTMLElement} region
 * @param {Range} range
 * @returns {{s: Number, e: Number}|null}
 */
const measure = (region, range) => {
    let start = null;
    let end = 0;
    units(region).filter((unit) => range.intersectsNode(unit.node)).forEach((unit) => {
        const from = !unit.atom && unit.node === range.startContainer ? range.startOffset : 0;
        const to = !unit.atom && unit.node === range.endContainer ? range.endOffset : unit.length;
        if (to > from) {
            start = start ?? unit.start + from;
            end = unit.start + to;
        }
    });
    return start === null ? null : {s: start, e: end};
};

/**
 * Turns the current selection into positions, one for each region it touches.
 *
 * @param {HTMLElement} root
 * @returns {Array<{t: String, p: Number, s: Number, e: Number}>}
 */
export const selected = (root) => {
    const selection = window.getSelection();
    if (!selection.rangeCount || selection.isCollapsed) {
        return [];
    }
    const range = selection.getRangeAt(0);
    const result = [];
    root.querySelectorAll('[data-qexh-text]').forEach((region) => {
        const place = region.offsetParent !== null && range.intersectsNode(region) ? measure(region, range) : null;
        if (place) {
            result.push({t: region.dataset.qexhText, p: Number(region.dataset.page), ...place});
        }
    });
    return result;
};

/**
 * Takes the marks of one owner out of a region.
 *
 * @param {HTMLElement} region
 * @param {String} name Class of the marks
 */
const clear = (region, name) => {
    region.querySelectorAll(`mark.${name}`).forEach((mark) => {
        const parent = mark.parentNode;
        mark.replaceWith(...mark.childNodes);
        parent.normalize();
    });
    region.querySelectorAll(`.${name}`).forEach((atom) => {
        atom.className = atom.className.split(/\s+/).filter((item) => item !== name && !item.startsWith(`${name}-`)).join(' ');
    });
};

/**
 * Draws marks into a region. All cuts are known before the first one is made, so the positions stay valid.
 *
 * @param {HTMLElement} region
 * @param {Array<{s: Number, e: Number, k: String}>} list
 * @param {String} [name] Class of the marks
 */
export const paint = (region, list, name = 'qexh-mark') => {
    clear(region, name);
    if (!list.length) {
        return;
    }
    units(region).forEach((unit) => {
        const end = unit.start + unit.length;
        const hits = list.filter((mark) => mark.s < end && mark.e > unit.start);
        if (!hits.length) {
            return;
        }
        if (unit.atom) {
            unit.node.classList.add(name, ...hits.map((mark) => `${name}-${mark.k}`));
            return;
        }
        const cuts = new Set([0, unit.length]);
        hits.forEach((mark) => {
            cuts.add(Math.max(0, mark.s - unit.start));
            cuts.add(Math.min(unit.length, mark.e - unit.start));
        });
        const points = [...cuts].sort((a, b) => a - b);
        const text = unit.node.data;
        const pieces = points.slice(1).map((to, index) => {
            const from = points[index];
            const kinds = hits.filter((mark) => mark.s <= unit.start + from && mark.e >= unit.start + to).map((mark) => mark.k);
            if (!kinds.length) {
                return document.createTextNode(text.slice(from, to));
            }
            return make('mark', [name, ...new Set(kinds.map((kind) => `${name}-${kind}`))].join(' '), text.slice(from, to));
        });
        unit.node.replaceWith(...pieces);
    });
};

/** Marks of one learner in one exhibit. */
export class Highlighter {
    /**
     * Prepares the marks.
     *
     * @param {HTMLElement} root
     * @param {Object} options
     * @param {String} options.value Stored marks
     * @param {Number} options.max Largest number of marks
     * @param {Boolean} options.readonly
     * @param {Function} options.save Receives the marks as JSON
     * @param {Function} options.say Announces a message
     * @param {Function|null} options.toNotes Receives a selected text
     */
    constructor(root, options) {
        this.root = root;
        this.options = options;
        this.marks = parse(options.value, []);
        this.refresh(root);
        this.ready = options.readonly ? Promise.resolve() : this.build();
    }

    /**
     * Draws the marks of all regions in an element.
     *
     * @param {HTMLElement} element
     */
    refresh(element) {
        const regions = [...element.querySelectorAll('[data-qexh-text]')];
        if (element.matches('[data-qexh-text]')) {
            regions.push(element);
        }
        regions.forEach((region) => {
            const page = Number(region.dataset.page);
            paint(region, this.marks.filter((mark) => mark.t === region.dataset.qexhText && mark.p === page));
        });
    }

    /** Makes the small menu next to a selection. */
    async build() {
        const [title, yellow, green, red, strike, notes, remove, none, limit] = await getStrings([
            'highlight', 'mark_y', 'mark_g', 'mark_r', 'mark_x', 'tonotes', 'removemark', 'selectfirst', 'toomanymarks',
        ].map((key) => ({key, component: 'qtype_exhibit'})));
        this.texts = {none, limit};
        this.menu = make('div', 'qexh-popup');
        this.menu.hidden = true;
        this.menu.setAttribute('role', 'toolbar');
        this.menu.setAttribute('aria-label', title);
        [yellow, green, red, strike].forEach((label, index) => {
            const kind = KINDS[index];
            const item = button(`qexh-swatch qexh-swatch-${kind}`, kind === 'x' ? 'fa-strikethrough' : '', label, true);
            item.addEventListener('click', () => this.add(kind));
            this.menu.append(item);
        });
        if (this.options.toNotes) {
            const item = button('qexh-swatch', 'fa-pen-to-square', notes, true);
            item.addEventListener('click', () => {
                this.options.toNotes(window.getSelection().toString().trim());
                this.close();
            });
            this.menu.append(item);
        }
        const eraser = button('qexh-swatch', 'fa-eraser', remove, true);
        eraser.addEventListener('click', () => this.add(null));
        this.menu.append(eraser);
        // A press on the menu must not take the selection away.
        this.menu.addEventListener('pointerdown', (event) => event.preventDefault());
        this.menu.addEventListener('mousedown', (event) => event.preventDefault());
        this.root.append(this.menu);
        this.listen();
    }

    /** Follows the selection. */
    listen() {
        let timer = 0;
        document.addEventListener('selectionchange', () => {
            clearTimeout(timer);
            timer = setTimeout(() => this.follow(), 250);
        });
        this.root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !this.menu.hidden) {
                event.stopPropagation();
                this.close();
            }
        });
        this.root.addEventListener('click', (event) => {
            const mark = event.target.closest('.qexh-mark');
            if (mark && window.getSelection().isCollapsed) {
                this.select(mark);
            }
        });
        this.root.querySelector('[data-region="scroll"]').addEventListener('scroll', () => {
            this.menu.hidden = true;
        }, {passive: true});
    }

    /**
     * Selects a whole mark after a click on it, so that it can be changed or removed.
     *
     * @param {HTMLElement} element
     */
    select(element) {
        const region = element.closest('[data-qexh-text]');
        const list = units(region);
        const hit = list.find((unit) => element === unit.node || element.contains(unit.node));
        const mark = hit && this.marks.find((item) => item.t === region.dataset.qexhText &&
            item.p === Number(region.dataset.page) && item.s <= hit.start && item.e > hit.start);
        if (!mark) {
            return;
        }
        const range = document.createRange();
        const first = list.find((unit) => unit.start + unit.length > mark.s);
        const last = list.filter((unit) => unit.start < mark.e).pop();
        if (first.atom) {
            range.setStartBefore(first.node);
        } else {
            range.setStart(first.node, mark.s - first.start);
        }
        if (last.atom) {
            range.setEndAfter(last.node);
        } else {
            range.setEnd(last.node, Math.min(last.length, mark.e - last.start));
        }
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
    }

    /** Shows the menu next to the selection, or hides it. */
    follow() {
        if (this.menu.contains(document.activeElement)) {
            return;
        }
        if (!selected(this.root).length) {
            this.menu.hidden = true;
            return;
        }
        this.menu.hidden = false;
        const boxes = window.getSelection().getRangeAt(0).getClientRects();
        const box = boxes[boxes.length - 1];
        if (!box) {
            this.menu.hidden = true;
            return;
        }
        // Below the text: above it, phones show their own menu.
        const {offsetWidth: width, offsetHeight: height} = this.menu;
        const below = box.bottom + 8 + height < window.innerHeight;
        this.menu.style.top = `${below ? box.bottom + 8 : Math.max(4, box.top - height - 8)}px`;
        this.menu.style.left = `${Math.max(4, Math.min(box.left, document.documentElement.clientWidth - width - 4))}px`;
    }

    /** Moves the focus into the menu, or explains how to select. Called by the button in the toolbar. */
    async enter() {
        // The button can be pressed before the texts of the menu have arrived.
        await this.ready;
        this.follow();
        if (this.menu.hidden) {
            this.options.say(this.texts.none, true);
        } else {
            this.menu.querySelector('button').focus({preventScroll: true});
        }
    }

    /** Hides the menu and gives the focus back. */
    close() {
        const inside = this.menu.contains(document.activeElement);
        this.menu.hidden = true;
        window.getSelection().removeAllRanges();
        if (inside) {
            this.root.querySelector('[data-region="scroll"]').focus({preventScroll: true});
        }
    }

    /**
     * Marks the selection. A new mark replaces what it covers; without a kind it only removes.
     *
     * @param {String|null} kind
     */
    add(kind) {
        const places = selected(this.root);
        let next = this.marks;
        places.forEach((place) => {
            next = next.flatMap((mark) => {
                if (mark.t !== place.t || mark.p !== place.p || mark.e <= place.s || mark.s >= place.e) {
                    return [mark];
                }
                return [{...mark, e: place.s}, {...mark, s: place.e}].filter((rest) => rest.e > rest.s);
            });
            if (kind) {
                next = [...next, {...place, k: kind}];
            }
        });
        if (next.length > this.options.max) {
            this.options.say(this.texts.limit, true);
            return;
        }
        this.marks = next;
        this.close();
        places.forEach((place) => {
            const region = this.root.querySelector(`[data-qexh-text="${place.t}"][data-page="${place.p}"]`);
            this.refresh(region);
        });
        this.options.save(JSON.stringify(next));
    }
}
