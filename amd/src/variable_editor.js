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
 * List of the variables: values that differ from learner to learner.
 *
 * @module     qtype_exhibit/variable_editor
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import {button, make, parse} from 'qtype_exhibit/util';

/**
 * Shows the list.
 *
 * @param {HTMLFormElement} form
 * @param {Function} changed
 * @returns {Promise<{names: Function}>}
 */
export const init = async(form, changed) => {
    const box = form.querySelector('[data-region="qexh-variables"]');
    const field = form.elements.variables;
    const rows = parse(field.value, []);
    const keys = ['varname', 'varkind', 'varvalue', 'varstep', 'varadd', 'varremove', 'varkind_range', 'varkind_list',
        'varkind_question', 'varhint_range', 'varhint_list', 'varhint_question'];
    const values = await getStrings(keys.map((key) => ({key, component: 'qtype_exhibit'})));
    const texts = Object.fromEntries(keys.map((key, index) => [key, values[index]]));
    const list = make('div', 'qexh-varlist');
    const keep = () => {
        field.value = JSON.stringify(rows);
        changed();
    };
    const input = (row, key, label, placeholder, size) => {
        const node = make('input', 'form-control');
        node.type = 'text';
        node.value = row[key];
        node.size = size;
        node.placeholder = placeholder;
        node.setAttribute('aria-label', label);
        node.addEventListener('input', () => {
            row[key] = node.value.trim();
            keep();
        });
        node.addEventListener('keydown', (event) => event.key === 'Enter' && event.preventDefault());
        return node;
    };
    const draw = () => {
        list.replaceChildren(...rows.map((row, index) => {
            const line = make('div', 'qexh-varrow');
            const kind = make('select', 'form-control form-select');
            kind.setAttribute('aria-label', texts.varkind);
            ['range', 'list', 'question'].forEach((name) => {
                const option = make('option', '', texts[`varkind_${name}`]);
                option.value = name;
                kind.append(option);
            });
            kind.value = row.kind;
            kind.addEventListener('change', () => {
                Object.assign(row, {kind: kind.value, value: '', step: ''});
                draw();
                list.children[index].querySelector('select').focus();
                keep();
            });
            const remove = button('btn btn-sm btn-link', 'fa-xmark', `${texts.varremove} ${row.name}`, true);
            remove.addEventListener('click', () => {
                rows.splice(index, 1);
                draw();
                keep();
                add.focus();
            });
            line.append(input(row, 'name', texts.varname, texts.varname, 12), kind,
                input(row, 'value', texts.varvalue, texts[`varhint_${row.kind}`], 24));
            if (row.kind === 'range') {
                line.append(input(row, 'step', texts.varstep, texts.varstep, 6));
            }
            line.append(remove);
            return line;
        }));
    };
    const add = button('btn btn-sm btn-secondary', 'fa-plus', texts.varadd);
    add.addEventListener('click', () => {
        rows.push({name: '', kind: 'range', value: '', step: ''});
        draw();
        list.lastElementChild.querySelector('input').focus();
    });
    draw();
    box.append(list, add);
    return {
        names: () => rows.map((row) => row.name).filter((name) => /^[a-z][a-z0-9_]{0,39}$/.test(name)),
    };
};
