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
 * Keeps the material in the exhibit: copying only into the notes, and the watermark in its place.
 *
 * Both raise the effort for somebody who wants to pass the material on. Neither can stop a camera or a changed browser, so
 * nothing in here may be needed for the correctness of an attempt.
 *
 * @module     qtype_exhibit/guard
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Sends copied passages into the notes instead of the clipboard.
 *
 * @param {HTMLElement} root
 * @param {Function} copied Receives the text
 */
export const fence = (root, copied) => {
    root.classList.add('qexh-fenced');
    ['copy', 'cut'].forEach((name) => root.addEventListener(name, (event) => {
        if (event.target.matches?.('[data-region="calcinput"]')) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        const notes = event.target.closest?.('[data-region="notes"]');
        copied(notes ? '' : window.getSelection().toString().trim());
    }));
    ['dragstart', 'contextmenu'].forEach((name) => root.addEventListener(name, (event) => event.preventDefault()));
};

/**
 * Puts the watermark back when it was removed or changed.
 *
 * @param {HTMLElement} root
 */
export const protect = (root) => {
    const mark = root.querySelector('[data-region="watermark"]');
    if (!mark) {
        return;
    }
    const view = mark.parentNode;
    const original = mark.cloneNode(true);
    let current = mark;
    const watch = {childList: true, subtree: true, attributes: true, characterData: true};
    const observer = new MutationObserver((changes) => {
        const touched = !view.contains(current) ||
            changes.some((change) => change.target === current || current.contains(change.target));
        if (!touched) {
            return;
        }
        observer.disconnect();
        const fresh = original.cloneNode(true);
        current.remove();
        view.append(fresh);
        current = fresh;
        start();
    });
    const start = () => {
        observer.observe(view, {childList: true});
        observer.observe(current, watch);
    };
    start();
};
