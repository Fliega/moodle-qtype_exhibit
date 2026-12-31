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
 * Table that is edited in place, cell by cell, or filled from a spreadsheet by pasting.
 *
 * @module     qtype_exhibit/grid_editor
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import {button, make, parse} from 'qtype_exhibit/util';

/** @type {Number} Largest number of rows, with the head. */
const ROWS = 501;

/** @type {Number} Largest number of columns. */
const COLUMNS = 30;

/** The table of one tab. */
export default class Grid {
    /**
     * Cuts pasted or stored text into rows and cells.
     *
     * @param {String} text
     * @returns {String[][]}
     */
    static parse(text) {
        const clean = text.replace(/^\ufeff/, '').replace(/\r\n?/g, '\n').trim();
        if (clean.startsWith('[')) {
            const rows = parse(clean, null);
            if (Array.isArray(rows) && rows.every(Array.isArray)) {
                return rows.map((row) => row.map(String));
            }
        }
        const [first] = clean.split('\n');
        const separator = ['\t', '|', ';'].find((sign) => first.includes(sign)) || ',';
        const rows = [[]];
        let cell = '';
        let quoted = false;
        for (let index = 0; index < clean.length; index++) {
            const sign = clean[index];
            if (quoted) {
                if (sign !== '"') {
                    cell += sign;
                } else if (clean[index + 1] === '"') {
                    cell += '"';
                    index++;
                } else {
                    quoted = false;
                }
            } else if (sign === '"' && cell === '') {
                quoted = true;
            } else if (sign === separator || sign === '\n') {
                rows[rows.length - 1].push(cell.trim());
                cell = '';
                if (sign === '\n') {
                    rows.push([]);
                }
            } else {
                cell += sign;
            }
        }
        rows[rows.length - 1].push(cell.trim());
        const width = Math.min(COLUMNS, Math.max(...rows.map((row) => row.length)));
        return rows.slice(0, ROWS).map((row) => Array.from({length: width}, (unused, index) => row[index] ?? ''));
    }

    /**
     * Shows a table.
     *
     * @param {HTMLElement} box
     * @param {String} content
     * @param {Function} changed Receives the table as JSON
     */
    constructor(box, content, changed) {
        this.box = box;
        this.changed = changed;
        this.rows = content.trim() ? Grid.parse(content) : [['', ''], ['', ''], ['', '']];
        this.place = {row: 0, column: 0};
        this.start();
    }

    /** The author has gone on to another tab, whose content now stands in the same box. */
    close() {
        this.closed = true;
    }

    /** Loads the texts. */
    async start() {
        const keys = ['cell', 'addrow', 'addcolumn', 'deleterow', 'deletecolumn', 'markhigh', 'marklow', 'gridhint', 'headcell'];
        const texts = await getStrings(keys.map((key) => ({key, component: 'qtype_exhibit', param: {row: '%r', column: '%c'}})));
        this.texts = Object.fromEntries(keys.map((key, index) => [key, texts[index]]));
        if (!this.closed) {
            this.draw();
        }
    }

    /** Tells the builder about a change. */
    keep() {
        this.changed(JSON.stringify(this.rows));
    }

    /** Draws the whole table. */
    draw() {
        const bar = make('div', 'qexh-gridbar');
        const tool = (icon, label, action) => {
            const item = button('btn btn-sm btn-outline-secondary', icon, label);
            item.addEventListener('mousedown', (event) => event.preventDefault());
            item.addEventListener('click', action);
            bar.append(item);
        };
        tool('fa-plus', this.texts.addrow, () => this.change(() => {
            this.rows.splice(this.place.row + 1, 0, this.rows[0].map(() => ''));
            this.place.row++;
        }));
        tool('fa-plus', this.texts.addcolumn, () => this.change(() => {
            this.rows.forEach((row) => row.splice(this.place.column + 1, 0, ''));
            this.place.column++;
        }));
        tool('fa-arrow-up', this.texts.markhigh, () => this.flag('H'));
        tool('fa-arrow-down', this.texts.marklow, () => this.flag('L'));
        const table = make('table', 'qexh-gridedit');
        const head = make('tr');
        this.rows[0].forEach((unused, column) => {
            const cell = make('td');
            cell.append(this.eraser(this.texts.deletecolumn, column + 1, () => {
                this.rows.forEach((row) => row.splice(column, 1));
            }, this.rows[0].length < 2));
            head.append(cell);
        });
        table.append(head, ...this.rows.map((row, index) => this.line(row, index)));
        const frame = make('div', 'qexh-gridframe');
        frame.append(table);
        this.box.replaceChildren(bar, frame, make('p', 'qexh-gridhint', this.texts.gridhint));
    }

    /**
     * One row.
     *
     * @param {String[]} row
     * @param {Number} index
     * @returns {HTMLElement}
     */
    line(row, index) {
        const line = make('tr');
        row.forEach((text, column) => {
            const cell = make(index ? 'td' : 'th');
            const input = make('input', 'form-control');
            input.type = 'text';
            input.value = text;
            input.dataset.cell = `${index}-${column}`;
            input.setAttribute('aria-label', (index ? this.texts.cell : this.texts.headcell).replace('%r', index)
                .replace('%c', column + 1));
            input.addEventListener('focus', () => {
                this.place = {row: index, column};
            });
            input.addEventListener('input', () => {
                this.rows[index][column] = input.value;
                this.keep();
            });
            input.addEventListener('keydown', (event) => this.key(event, index, column));
            input.addEventListener('paste', (event) => this.paste(event, index, column));
            cell.append(input);
            line.append(cell);
        });
        const end = make('td');
        end.append(this.eraser(this.texts.deleterow, index, () => this.rows.splice(index, 1), index === 0));
        line.append(end);
        return line;
    }

    /**
     * Button that deletes a row or a column.
     *
     * @param {String} label
     * @param {Number} number
     * @param {Function} action
     * @param {Boolean} disabled
     * @returns {HTMLElement}
     */
    eraser(label, number, action, disabled) {
        const node = button('btn btn-sm btn-link qexh-eraser', 'fa-xmark', label.replace('%r', number).replace('%c', number), true);
        node.disabled = disabled;
        node.addEventListener('click', () => this.change(action));
        return node;
    }

    /**
     * Changes the shape of the table and keeps the place of the author.
     *
     * @param {Function} action
     */
    change(action) {
        action();
        this.rows = this.rows.slice(0, ROWS).map((row) => row.slice(0, COLUMNS));
        this.place.row = Math.min(this.place.row, this.rows.length - 1);
        this.place.column = Math.min(this.place.column, this.rows[0].length - 1);
        this.draw();
        this.focus();
        this.keep();
    }

    /** Puts the focus back into the table. */
    focus() {
        this.box.querySelector(`[data-cell="${this.place.row}-${this.place.column}"]`)?.focus();
    }

    /**
     * Return and arrow keys move like in a spreadsheet. A return in the last row adds one.
     *
     * @param {KeyboardEvent} event
     * @param {Number} row
     * @param {Number} column
     */
    key(event, row, column) {
        const step = {Enter: 1, ArrowDown: 1, ArrowUp: -1}[event.key];
        if (!step) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        if (event.key === 'Enter' && row === this.rows.length - 1) {
            this.place = {row: row + 1, column};
            this.change(() => this.rows.push(this.rows[0].map(() => '')));
            return;
        }
        this.box.querySelector(`[data-cell="${row + step}-${column}"]`)?.focus();
    }

    /**
     * Spreads a copied piece of a spreadsheet over the cells.
     *
     * @param {ClipboardEvent} event
     * @param {Number} row
     * @param {Number} column
     */
    paste(event, row, column) {
        const text = event.clipboardData.getData('text/plain').replace(/\s+$/, '');
        if (!/[\t\n]/.test(text)) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        this.change(() => {
            Grid.parse(text).forEach((line, down) => {
                const target = row + down;
                this.rows[target] = this.rows[target] || this.rows[0].map(() => '');
                line.forEach((value, right) => {
                    this.rows[target][column + right] = value;
                });
            });
            const width = Math.max(...this.rows.map((line) => line.length));
            this.rows = this.rows.map((line) => Array.from({length: width}, (unused, index) => line[index] ?? ''));
        });
    }

    /**
     * Marks the current value as high or low, or takes the mark away.
     *
     * @param {String} sign
     */
    flag(sign) {
        const {row, column} = this.place;
        const text = this.rows[row][column];
        const plain = text.replace(/\s*\[(?:HH?|LL?|high|low)\]$/i, '');
        this.change(() => {
            this.rows[row][column] = text === `${plain} [${sign}]` ? plain : `${plain} [${sign}]`;
        });
    }

    /**
     * Puts a text into the current cell.
     *
     * @param {String} text
     */
    insert(text) {
        const input = this.box.querySelector(`[data-cell="${this.place.row}-${this.place.column}"]`);
        if (!input) {
            return;
        }
        input.setRangeText(text, input.selectionStart, input.selectionEnd, 'end');
        input.dispatchEvent(new Event('input'));
        input.focus();
    }
}
