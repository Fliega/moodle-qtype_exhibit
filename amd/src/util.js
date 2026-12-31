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
 * Small helpers of the exhibit.
 *
 * @module     qtype_exhibit/util
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Makes an element.
 *
 * @param {String} tag
 * @param {String} [classes]
 * @param {String} [text]
 * @returns {HTMLElement}
 */
export const make = (tag, classes = '', text = '') => {
    const node = document.createElement(tag);
    if (classes) {
        node.className = classes;
    }
    if (text) {
        node.textContent = text;
    }
    return node;
};

/**
 * Makes a button with an icon. The label is visible unless it is only wanted for screen readers.
 *
 * @param {String} classes
 * @param {String} icon
 * @param {String} label
 * @param {Boolean} [quiet]
 * @returns {HTMLButtonElement}
 */
export const button = (classes, icon, label, quiet = false) => {
    const node = make('button', classes);
    node.type = 'button';
    if (icon) {
        const image = make('i', `fa ${icon}`);
        image.setAttribute('aria-hidden', 'true');
        node.append(image);
    }
    if (quiet) {
        node.setAttribute('aria-label', label);
        node.title = label;
    } else {
        node.append(` ${label}`);
    }
    return node;
};

/**
 * Keeps a number between two limits.
 *
 * @param {Number} value
 * @param {Number} least
 * @param {Number} most
 * @returns {Number}
 */
export const clamp = (value, least, most) => Math.min(most, Math.max(least, value));

/**
 * Reads JSON that a person or an old version may have damaged.
 *
 * @param {String} text
 * @param {*} fallback
 * @returns {*}
 */
export const parse = (text, fallback) => {
    try {
        return JSON.parse(text) ?? fallback;
    } catch (error) {
        return fallback;
    }
};

/**
 * Whether a web service was refused because the person is no longer logged in.
 *
 * @param {Object|String} error
 * @returns {Boolean}
 */
export const isLoggedOut = (error) => ['servicerequireslogin', 'invalidsesskey', 'requireloginerror'].includes(error?.errorcode);
