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
 * Zooms and moves pictures.
 *
 * @module     qtype_exhibit/media_viewer
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {clamp} from 'qtype_exhibit/util';

/**
 * Prepares the pictures of an element.
 *
 * @param {HTMLElement} element
 */
export const open = (element) => {
    element.querySelectorAll('[data-region="picture"]:not([data-ready])').forEach((picture) => {
        picture.dataset.ready = '1';
        const box = picture.querySelector('[data-region="picturebox"]');
        const image = box.querySelector('img');
        let zoom = 1;
        const scale = (factor, x = box.clientWidth / 2, y = box.clientHeight / 2) => {
            const next = clamp(zoom * factor, 1, 8);
            const change = next / zoom;
            const left = (box.scrollLeft + x) * change - x;
            const top = (box.scrollTop + y) * change - y;
            zoom = next;
            image.style.width = `${zoom * 100}%`;
            box.classList.toggle('qexh-zoomed', zoom > 1);
            box.scrollTo(left, top);
        };
        picture.querySelectorAll('[data-action]').forEach((control) => {
            control.disabled = false;
            control.addEventListener('click', () => scale(control.dataset.action === 'zoomin' ? 1.5 : 1 / 1.5));
        });
        box.addEventListener('keydown', (event) => {
            if (event.key === '+' || event.key === '-') {
                event.preventDefault();
                scale(event.key === '+' ? 1.5 : 1 / 1.5);
            }
        });
        box.addEventListener('wheel', (event) => {
            if (event.ctrlKey) {
                event.preventDefault();
                const place = box.getBoundingClientRect();
                scale(event.deltaY < 0 ? 1.2 : 1 / 1.2, event.clientX - place.left, event.clientY - place.top);
            }
        }, {passive: false});
        // Fingers scroll by themselves, only the mouse needs help.
        let last = null;
        box.addEventListener('pointerdown', (event) => {
            if (event.pointerType === 'mouse' && event.button === 0 && zoom > 1) {
                last = {x: event.clientX, y: event.clientY};
                box.setPointerCapture(event.pointerId);
            }
        });
        box.addEventListener('pointermove', (event) => {
            if (last) {
                box.scrollBy(last.x - event.clientX, last.y - event.clientY);
                last = {x: event.clientX, y: event.clientY};
            }
        });
        ['pointerup', 'pointercancel'].forEach((name) => box.addEventListener(name, () => {
            last = null;
        }));
    });
};
