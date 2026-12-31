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
 * Shows a PDF file with the bundled copy of PDF.js, page below page.
 *
 * Only pages near the visible part are drawn, so that a long contract does not fill the memory of a phone. The text of a page
 * stays once it is there: marks and screen readers need it.
 *
 * @module     qtype_exhibit/pdf_viewer
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import {getString} from 'core/str';
import {clamp, make} from 'qtype_exhibit/util';

/** @type {Number} Largest number of pixels of one page. */
const MAX_PIXELS = 12000000;

/** @type {Promise|null} */
let library = null;

/**
 * Loads PDF.js once.
 *
 * @param {String} base Address of its folder
 * @returns {Promise<Object>}
 */
const load = (base) => {
    library = library || new Promise((resolve, reject) => {
        const script = make('script');
        script.type = 'module';
        script.src = `${base}pdf.min.js`;
        script.addEventListener('load', () => {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = `${base}pdf.worker.min.js`;
            resolve(window.pdfjsLib);
        });
        script.addEventListener('error', () => {
            library = null;
            reject(new Error('PDF.js could not be loaded.'));
        });
        document.head.append(script);
    });
    return library;
};

/** One file in its box. */
class PdfViewer {
    /**
     * Remembers the elements.
     *
     * @param {HTMLElement} box
     * @param {Function} drawn Called with the text region of each new page
     */
    constructor(box, drawn) {
        this.box = box;
        this.drawn = drawn;
        this.pages = [];
        this.zoom = 1;
        this.holder = box.querySelector('[data-region="pdfpages"]');
        this.label = box.querySelector('[data-region="pdfpage"]');
    }

    /** Opens the file and lays out empty pages. */
    async open() {
        const {url, base, key} = this.box.dataset;
        this.pdfjs = await load(base);
        this.file = await this.pdfjs.getDocument({
            url,
            cMapUrl: `${base}cmaps/`,
            cMapPacked: true,
            standardFontDataUrl: `${base}standard_fonts/`,
            iccUrl: `${base}iccs/`,
            wasmUrl: `${base}wasm/`,
        }).promise;
        const view = (await this.file.getPage(1)).getViewport({scale: 1});
        for (let number = 1; number <= this.file.numPages; number++) {
            const element = make('div', 'qexh-page');
            const canvas = make('canvas');
            canvas.setAttribute('aria-hidden', 'true');
            const layer = make('div', 'qexh-textlayer');
            layer.dataset.qexhText = key;
            layer.dataset.page = number;
            element.append(canvas, layer);
            // Pages of another size are corrected once they are read.
            const {width, height} = view;
            const page = {number, element, canvas, layer, width, height, near: false, drawn: 0, text: false};
            this.pages.push(page);
            this.fit(page);
            this.holder.append(element);
        }
        this.watch();
    }

    /**
     * Gives a page its size on the screen.
     *
     * @param {Object} page
     */
    fit(page) {
        page.element.style.width = `${this.zoom * 100}%`;
        page.element.style.aspectRatio = `${page.width} / ${page.height}`;
        const width = page.element.clientWidth;
        if (width) {
            page.layer.style.setProperty('--total-scale-factor', width / page.width);
        }
    }

    /** Draws pages when they come near, and again after a change of size. */
    watch() {
        const scroll = this.box.closest('[data-region="scroll"]');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const page = this.pages.find((item) => item.element === entry.target);
                page.near = entry.isIntersecting;
                if (page.near) {
                    this.draw(page);
                } else {
                    this.release(page);
                }
            });
        }, {root: scroll, rootMargin: '600px 0px'});
        this.pages.forEach((page) => observer.observe(page.element));
        let timer = 0;
        new ResizeObserver(() => {
            this.pages.forEach((page) => this.fit(page));
            clearTimeout(timer);
            timer = setTimeout(() => this.pages.filter((page) => page.near).forEach((page) => this.draw(page)), 200);
        }).observe(this.holder);
        (scroll || window).addEventListener('scroll', () => this.count(), {passive: true});
        this.box.querySelectorAll('[data-action]').forEach((control) => {
            control.disabled = false;
            control.addEventListener('click', () => this.scale(control.dataset.action === 'zoomin' ? 0.25 : -0.25));
        });
        this.count();
    }

    /**
     * Changes the size of all pages and stays at the same place of the text.
     *
     * @param {Number} step
     */
    scale(step) {
        const scroll = this.box.closest('[data-region="scroll"]');
        const place = scroll ? scroll.scrollTop / scroll.scrollHeight : 0;
        this.zoom = clamp(this.zoom + step, 0.5, 4);
        this.pages.forEach((page) => this.fit(page));
        if (scroll) {
            scroll.scrollTop = place * scroll.scrollHeight;
        }
        this.pages.filter((page) => page.near).forEach((page) => this.draw(page));
    }

    /** Shows the number of the current page. */
    async count() {
        const scroll = this.box.closest('[data-region="scroll"]');
        const top = scroll ? scroll.getBoundingClientRect().top + scroll.clientHeight / 3 : window.innerHeight / 3;
        const page = this.pages.filter((item) => item.element.getBoundingClientRect().top <= top).pop() || this.pages[0];
        if (page.number !== this.current) {
            this.current = page.number;
            this.label.textContent = await getString('pageof', 'qtype_exhibit', {page: page.number, pages: this.pages.length});
        }
    }

    /**
     * Draws a page as sharp as the screen needs it.
     *
     * @param {Object} page
     */
    async draw(page) {
        const shown = page.element.clientWidth;
        const limit = Math.sqrt(MAX_PIXELS * page.width / page.height);
        const pixels = Math.round(Math.min(shown * Math.min(window.devicePixelRatio || 1, 2), limit));
        if (!pixels || pixels === page.drawn) {
            return;
        }
        page.drawn = pixels;
        const pending = new Pending('qtype_exhibit/pdf');
        try {
            const source = await this.file.getPage(page.number);
            const view = source.getViewport({scale: 1});
            page.width = view.width;
            page.height = view.height;
            this.fit(page);
            const viewport = source.getViewport({scale: pixels / view.width});
            const canvas = make('canvas');
            canvas.width = Math.round(viewport.width);
            canvas.height = Math.round(viewport.height);
            await source.render({canvas, viewport}).promise;
            if (page.drawn === pixels) {
                page.canvas.width = canvas.width;
                page.canvas.height = canvas.height;
                page.canvas.getContext('2d').drawImage(canvas, 0, 0);
            }
            if (!page.text) {
                page.text = true;
                await new this.pdfjs.TextLayer({
                    textContentSource: await source.getTextContent(),
                    container: page.layer,
                    viewport: view,
                }).render();
                this.fit(page);
                this.drawn(page.layer);
            }
        } catch (error) {
            page.drawn = 0;
        }
        pending.resolve();
    }

    /**
     * Gives the memory of a picture back.
     *
     * @param {Object} page
     */
    release(page) {
        if (page.drawn) {
            page.drawn = 0;
            page.canvas.width = 0;
            page.canvas.height = 0;
        }
    }

    /**
     * Brings a page into view and waits until it has its text.
     *
     * @param {Number} number
     */
    async show(number) {
        const page = this.pages[number - 1];
        if (page) {
            page.element.scrollIntoView({block: 'start'});
            await this.draw(page);
        }
    }
}

/**
 * Opens the PDF files of an element that has just become visible.
 *
 * @param {HTMLElement} element
 * @param {Function} drawn Called with the text region of each new page
 * @returns {Promise<void>}
 */
export const open = async(element, drawn) => {
    for (const box of element.querySelectorAll('[data-region="pdf"]:not([data-ready])')) {
        box.dataset.ready = '1';
        const pending = new Pending('qtype_exhibit/open');
        const viewer = new PdfViewer(box, drawn);
        try {
            await viewer.open();
            box.qexhViewer = viewer;
        } catch (error) {
            delete box.dataset.ready;
            viewer.holder.replaceChildren();
            viewer.label.textContent = await getString('pdffailed', 'qtype_exhibit');
        }
        pending.resolve();
    }
};
