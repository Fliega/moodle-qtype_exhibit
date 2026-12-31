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
 * Runs one exhibit: tabs, late tabs, notes, tools and the fields that keep the work of the learner.
 *
 * The fields belong to the form of the quiz. Autosave, page changes and offline rules therefore treat them like any answer.
 *
 * @module     qtype_exhibit/exhibit_tabs
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {processCollectedJavascript} from 'core/fragment';
import Pending from 'core/pending';
import {prefetchStrings} from 'core/prefetch';
import {subscribe} from 'core/pubsub';
import {getString, getStrings} from 'core/str';
import Templates from 'core/templates';
import {open as openCalculator} from 'qtype_exhibit/calculator';
import {track} from 'qtype_exhibit/dwell';
import {fence, protect} from 'qtype_exhibit/guard';
import {Highlighter, paint, units} from 'qtype_exhibit/highlighter';
import {open as openMedia} from 'qtype_exhibit/media_viewer';
import {open as openPdf} from 'qtype_exhibit/pdf_viewer';
import {isLoggedOut, make} from 'qtype_exhibit/util';

/**
 * Prepares files and pictures of content that has just been shown.
 *
 * @param {HTMLElement} element
 * @param {Function} [drawn] Called with the text region of each new page
 * @returns {Promise<void>}
 */
export const show = (element, drawn = () => undefined) => {
    openMedia(element);
    return openPdf(element, drawn);
};

/** One exhibit. */
class Exhibit {
    /**
     * Starts the exhibit.
     *
     * @param {HTMLElement} root
     * @param {Object} config
     */
    constructor(root, config) {
        this.root = root;
        this.config = config;
        this.fields = {};
        root.querySelectorAll('[data-field]').forEach((field) => {
            this.fields[field.dataset.field] = field;
        });
        this.scroll = root.querySelector('[data-region="scroll"]');
        this.tabs = [...root.querySelectorAll('.qexh-bar [data-tab]')];
        this.places = {};
        this.timers = {};
        this.current = this.tabs.find((tab) => tab.getAttribute('aria-selected') === 'true')?.dataset.tab || '';
        this.notes();
        this.highlighter = new Highlighter(root, {
            value: this.fields.highlights.value,
            max: config.max,
            readonly: config.readonly || !root.querySelector('[data-action="mark"]'),
            save: (value) => this.save('highlights', value),
            say: (text, visible) => this.say(text, visible),
            toNotes: this.notestext ? (text) => this.toNotes(text) : null,
        });
        if (config.fence) {
            fence(root, (text) => this.fenced(text));
        }
        protect(root);
        this.listen();
        if (!config.readonly && document.body.classList.contains('quizaccess_case-track')) {
            this.dwell = track({
                field: this.fields.dwell,
                usage: config.usage,
                active: () => this.root.offsetParent === null ? '' : this.current,
            });
            this.dwell.visit(this.current);
        }
        this.wait();
        this.fill(this.panel(this.current));
        root.dataset.ready = '1';
    }

    /**
     * Panel of a tab.
     *
     * @param {String} key
     * @returns {HTMLElement|null}
     */
    panel(key) {
        return this.root.querySelector(`[data-panel="${key}"]`);
    }

    /**
     * Keeps a value. The event tells the autosave of the quiz about it.
     *
     * @param {String} name
     * @param {String} value
     */
    save(name, value) {
        const field = this.fields[name];
        if (this.config.readonly || field.value === value) {
            return;
        }
        field.value = value;
        // The autosave of the quiz listens to changes of inputs, but not of text areas.
        (name === 'scratchpad' ? this.fields.seen : field).dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Announces a message.
     *
     * @param {String} text
     * @param {Boolean} [visible] Whether everybody should see it
     */
    say(text, visible = false) {
        this.root.querySelector('[data-region="status"]').textContent = text;
        if (visible) {
            this.root.querySelector('.qexh-toast')?.remove();
            const toast = make('div', 'qexh-toast', text);
            toast.setAttribute('aria-hidden', 'true');
            this.root.append(toast);
            setTimeout(() => toast.remove(), 6000);
        }
    }

    /** Listens to tabs and tools. */
    listen() {
        this.tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => this.open(tab.dataset.tab));
            tab.addEventListener('keydown', (event) => {
                const step = {ArrowRight: 1, ArrowLeft: -1}[event.key] * (window.right_to_left() ? -1 : 1);
                const target = {Home: 0, End: this.tabs.length - 1}[event.key] ??
                    (step ? (index + step + this.tabs.length) % this.tabs.length : null);
                if (target !== null) {
                    event.preventDefault();
                    this.open(this.tabs[target].dataset.tab);
                    this.tabs[target].focus();
                }
            });
        });
        const actions = {
            mark: () => this.highlighter.enter(),
            notes: () => this.toggleNotes(),
            closenotes: () => this.toggleNotes(false),
            calculator: () => this.window('calculator'),
            ranges: () => this.window('ranges'),
            tts: (control) => this.speak(control),
            close: (control) => this.window(control.closest('[data-window]').dataset.window, false),
            unlock: (control) => this.unlock(control.closest('[data-panel]').dataset.panel),
            retry: (control) => this.fetch(control.closest('[data-panel]').dataset.panel),
        };
        this.root.addEventListener('click', (event) => {
            const control = event.target.closest('[data-action]');
            if (control && Object.hasOwn(actions, control.dataset.action)) {
                actions[control.dataset.action](control);
            }
        });
        this.root.querySelectorAll('.qexh-tools [data-action]').forEach((control) => {
            control.disabled = false;
        });
        this.root.addEventListener('keydown', (event) => {
            const box = event.key === 'Escape' && event.target.closest('[data-window]');
            if (box) {
                this.window(box.dataset.window, false);
            }
        });
        const mine = (target) => Number(target.slot) === this.config.slot &&
            (!target.usage || Number(target.usage) === this.config.usage);
        subscribe('quizaccess_case:focus_exhibit', (target) => mine(target) && this.goTo(target.tab, target.anchor));
        subscribe('quizaccess_case:show_evidence', (target) => mine(target) && this.evidence(target.ranges));
    }

    /**
     * Shows a tab.
     *
     * @param {String} key
     * @returns {Promise<void>}
     */
    open(key) {
        const panel = this.panel(key);
        if (!panel || key === this.current) {
            return Promise.resolve();
        }
        this.places[this.current] = this.scroll.scrollTop;
        this.tabs.forEach((tab) => {
            const active = tab.dataset.tab === key;
            tab.classList.toggle('qexh-tab-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
            this.panel(tab.dataset.tab).hidden = !active;
            if (active) {
                tab.scrollIntoView({block: 'nearest', inline: 'nearest'});
            }
        });
        this.current = key;
        this.scroll.scrollTop = this.places[key] || 0;
        this.save('activetab', key);
        this.dwell?.visit(key);
        return this.fill(panel);
    }

    /**
     * Starts the viewers of a panel once it can be measured.
     *
     * @param {HTMLElement|null} panel
     * @returns {Promise<void>}
     */
    fill(panel) {
        return panel && !panel.dataset.locked ? show(panel, (region) => this.highlighter.refresh(region)) : Promise.resolve();
    }

    /** Counts down to the opening of late tabs. */
    wait() {
        const began = Date.now();
        this.root.querySelectorAll('[data-panel][data-locked]').forEach((panel) => {
            const key = panel.dataset.panel;
            const button = panel.querySelector('[data-action="unlock"]');
            if (button) {
                button.hidden = this.config.readonly || !panel.closest('#responseform');
            }
            const seconds = Number(panel.dataset.wait);
            if (!seconds || this.config.readonly) {
                return;
            }
            if (panel.dataset.quiet) {
                setTimeout(() => this.fetch(key), seconds * 1000);
                return;
            }
            const box = panel.querySelector('[data-region="countdown"]');
            this.timers[key] = setInterval(() => {
                const rest = Math.max(0, Math.ceil(seconds - (Date.now() - began) / 1000));
                box.hidden = false;
                box.textContent = `${Math.floor(rest / 60)}:${String(rest % 60).padStart(2, '0')}`;
                if (!rest) {
                    clearInterval(this.timers[key]);
                    this.fetch(key);
                }
            }, 500);
        });
    }

    /**
     * Asks the server for a late tab. The server decides by its own clock.
     *
     * @param {String} key
     */
    async fetch(key) {
        const panel = this.panel(key);
        if (!panel.dataset.locked || panel.dataset.busy) {
            return;
        }
        // A second click on "Try again" must not open the tab twice.
        panel.dataset.busy = '1';
        const pending = new Pending('qtype_exhibit/open_tab');
        const box = panel.querySelector('[data-region="countdown"]');
        try {
            if (!this.config.offline) {
                // With the fourth value Moodle does not leave the page for the login when the session has ended. The answers on
                // this page would be lost.
                const [request] = Ajax.call([{
                    methodname: 'qtype_exhibit_open_tab',
                    args: {usageid: this.config.usage, slot: this.config.slot, tabkey: key},
                }], true, true, true, 20000);
                const answer = await Promise.resolve(request);
                if (!answer.open) {
                    box.hidden = true;
                    panel.querySelector('[data-action="retry"]')?.remove();
                    setTimeout(() => this.fetch(key), clampWait(answer.wait));
                    return;
                }
                const content = panel.querySelector('[data-region="content"]');
                Templates.replaceNodeContents(content, answer.html, processCollectedJavascript(answer.js));
            }
            await this.reveal(key);
        } catch (error) {
            box.hidden = false;
            box.textContent = await getString(isLoggedOut(error) ? 'sessionended' : 'openfailed', 'qtype_exhibit');
            if (!panel.querySelector('[data-action="retry"]')) {
                const again = make('button', 'btn btn-primary', await getString('tryagain', 'qtype_exhibit'));
                again.type = 'button';
                again.dataset.action = 'retry';
                box.after(again);
            }
        } finally {
            delete panel.dataset.busy;
            pending.resolve();
        }
    }

    /**
     * Shows the content of a tab that has just been opened, without taking the learner away from the work.
     *
     * @param {String} key
     */
    async reveal(key) {
        const panel = this.panel(key);
        const tab = this.tabs.find((item) => item.dataset.tab === key);
        delete panel.dataset.locked;
        panel.querySelector('[data-region="locked"]').remove();
        const content = panel.querySelector('[data-region="content"]');
        content.hidden = false;
        tab.querySelector('[data-region="chip"]')?.remove();
        const icon = tab.querySelector('[data-icon]');
        icon.className = `fa ${icon.dataset.icon}`;
        tab.classList.add('qexh-tab-new');
        setTimeout(() => tab.classList.remove('qexh-tab-new'), 8000);
        const opened = new Set(this.fields.unlocked.value.split(',').filter(Boolean));
        this.save('unlocked', [...opened.add(key)].join(','));
        this.highlighter.refresh(content);
        if (key === this.current) {
            await this.fill(panel);
        }
        this.say(await getString('tabopen', 'qtype_exhibit', tab.querySelector('.qexh-tab-title').textContent), true);
    }

    /**
     * Saves the page, so that the server can see the answer that opens the tab. The same page comes back.
     *
     * @param {String} key
     */
    unlock(key) {
        this.save('activetab', key);
        const form = this.root.closest('form');
        form.requestSubmit();
    }

    /** Prepares the notes. */
    notes() {
        this.notesbox = this.root.querySelector('[data-region="notes"]');
        this.notestext = this.root.querySelector('[data-region="notestext"]');
        if (!this.notesbox) {
            return;
        }
        if (this.notestext.value) {
            this.toggleNotes(true, false);
        }
    }

    /**
     * Shows or hides the notes.
     *
     * @param {Boolean} [visible]
     * @param {Boolean} [focus]
     */
    toggleNotes(visible = this.notesbox.hidden, focus = true) {
        const control = this.root.querySelector('[data-action="notes"]');
        this.notesbox.hidden = !visible;
        control.setAttribute('aria-expanded', visible ? 'true' : 'false');
        if (focus) {
            (visible ? this.notestext : control).focus();
        }
    }

    /**
     * Adds a passage to the notes.
     *
     * @param {String} text
     */
    async toNotes(text) {
        if (!text) {
            return;
        }
        const before = this.notestext.value.replace(/\s+$/, '');
        const after = `${before}${before ? '\n' : ''}"${text}"\n`;
        this.toggleNotes(true, false);
        if (after.length > this.notestext.maxLength) {
            this.say(await getString('notesfull', 'qtype_exhibit'), true);
            return;
        }
        this.save('scratchpad', after);
        this.notestext.scrollTop = this.notestext.scrollHeight;
        this.say(await getString('addedtonotes', 'qtype_exhibit'), true);
    }

    /**
     * Answers an attempt to copy.
     *
     * @param {String} text
     */
    async fenced(text) {
        if (text && this.notestext) {
            this.toNotes(text);
        } else {
            this.say(await getString('copyoff', 'qtype_exhibit'), true);
        }
    }

    /**
     * Shows or hides one of the small windows.
     *
     * @param {String} name
     * @param {Boolean} [visible]
     */
    async window(name, visible) {
        const box = this.root.querySelector(`[data-window="${name}"]`);
        const control = this.root.querySelector(`.qexh-tools [data-action="${name}"]`);
        if (!box.dataset.ready) {
            box.dataset.ready = '1';
            drag(box);
            if (name === 'calculator') {
                const keys = ['calcwrong', 'calcequals', 'calcclear', 'degrees', 'radians'];
                const [wrong, equals, clear, degrees, radians] = await getStrings(
                    keys.map((key) => ({key, component: 'qtype_exhibit'}))
                );
                openCalculator(box, {wrong, equals, clear, degrees, radians});
            }
        }
        box.hidden = !(visible ?? box.hidden);
        (box.hidden ? control : box.querySelector('input') || box.querySelector('button')).focus();
    }

    /**
     * Reads the selection or the tab aloud. Only voices of the device are used: others would send the text to a company.
     *
     * @param {HTMLElement} control
     */
    async speak(control) {
        const speech = window.speechSynthesis;
        const stop = () => control.setAttribute('aria-pressed', 'false');
        if (control.getAttribute('aria-pressed') === 'true') {
            speech.cancel();
            stop();
            return;
        }
        const language = (document.documentElement.lang || 'en').slice(0, 2);
        const voices = (speech?.getVoices() || []).filter((voice) => voice.localService);
        const voice = voices.find((item) => item.lang.startsWith(language)) || voices[0];
        if (!voice) {
            this.say(await getString('novoice', 'qtype_exhibit'), true);
            return;
        }
        const content = this.panel(this.current).querySelector('[data-region="content"]');
        const selection = window.getSelection();
        const chosen = content.contains(selection.anchorNode) ? selection.toString().trim() : '';
        // Long texts are cut into sentences: some browsers stop after a quarter of a minute.
        const parts = (chosen || content.innerText).match(/[^.!?\n]+[.!?]*/g) || [];
        speech.cancel();
        parts.filter((part) => part.trim()).forEach((part, index, list) => {
            const speaker = new SpeechSynthesisUtterance(part);
            speaker.voice = voice;
            speaker.lang = voice.lang;
            if (index === list.length - 1) {
                speaker.addEventListener('end', stop);
            }
            speech.speak(speaker);
        });
        control.setAttribute('aria-pressed', 'true');
    }

    /**
     * Goes to a place in the exhibit.
     *
     * @param {String} tab Key, number or title of the tab
     * @param {String} [anchor] Name of a row, or id of an element
     */
    async goTo(tab, anchor = '') {
        const wanted = String(tab).trim().toLowerCase();
        const found = this.tabs.find((item, index) => item.dataset.tab === wanted || String(index + 1) === wanted ||
            item.querySelector('.qexh-tab-title').textContent.trim().toLowerCase() === wanted);
        if (!found) {
            return;
        }
        await this.open(found.dataset.tab);
        const panel = this.panel(found.dataset.tab);
        const page = String(anchor).match(/^page-(\d+)$/);
        if (page) {
            await panel.querySelector('[data-region="pdf"]')?.qexhViewer?.show(Number(page[1]));
            return;
        }
        const target = anchor && panel.querySelector(`[data-qexh-anchor="${CSS.escape(anchor)}"], #${CSS.escape(anchor)}`);
        this.pulse(target || found, target);
    }

    /**
     * Draws attention to an element.
     *
     * @param {HTMLElement} element
     * @param {Boolean} scroll
     */
    pulse(element, scroll) {
        if (scroll) {
            const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            element.scrollIntoView({block: 'center', behavior: calm ? 'auto' : 'smooth'});
        }
        element.classList.remove('qexh-pulse');
        window.requestAnimationFrame(() => element.classList.add('qexh-pulse'));
        setTimeout(() => element.classList.remove('qexh-pulse'), 3000);
    }

    /**
     * Shows the passages that a teacher has named as evidence.
     *
     * @param {Array<{t: String, p: Number, s: Number, e: Number}>} ranges
     */
    async evidence(ranges) {
        this.root.querySelectorAll('[data-qexh-text]').forEach((region) => paint(region, [], 'qexh-evidence'));
        const first = ranges[0];
        if (!first) {
            return;
        }
        await this.open(first.t);
        if (first.p) {
            await this.panel(first.t)?.querySelector('[data-region="pdf"]')?.qexhViewer?.show(first.p);
        }
        ranges.forEach((range) => {
            const region = this.root.querySelector(`[data-qexh-text="${CSS.escape(range.t)}"][data-page="${Number(range.p)}"]`);
            if (region && units(region).length) {
                paint(region, ranges.filter((item) => item.t === range.t && item.p === range.p).map((item) => ({...item, k: 'on'})),
                    'qexh-evidence');
            }
        });
        const mark = this.panel(first.t)?.querySelector('.qexh-evidence');
        if (mark) {
            this.pulse(mark, true);
        }
    }
}

/**
 * Time until the next question to the server, in milliseconds. Some seconds of chance keep a whole room from asking at once.
 *
 * @param {Number} seconds
 * @returns {Number}
 */
const clampWait = (seconds) => Math.max(1, seconds) * 1000 + Math.random() * 1500;

/**
 * Lets a small window be moved by its head.
 *
 * @param {HTMLElement} box
 */
const drag = (box) => {
    const head = box.querySelector('.qexh-window-head');
    let last = null;
    let place = {x: 0, y: 0};
    head.addEventListener('pointerdown', (event) => {
        if (!event.target.closest('button')) {
            last = {x: event.clientX - place.x, y: event.clientY - place.y};
            head.setPointerCapture(event.pointerId);
        }
    });
    head.addEventListener('pointermove', (event) => {
        if (last) {
            place = {x: event.clientX - last.x, y: event.clientY - last.y};
            box.style.transform = `translate(${place.x}px, ${place.y}px)`;
        }
    });
    ['pointerup', 'pointercancel'].forEach((name) => head.addEventListener(name, () => {
        last = null;
    }));
};

/**
 * Starts an exhibit.
 *
 * @param {String} id
 * @param {Object} config
 */
export const init = (id, config) => {
    // These texts are needed when the connection is gone, too.
    prefetchStrings('qtype_exhibit', ['openfailed', 'sessionended', 'tryagain', 'tabopen', 'addedtonotes', 'notesfull', 'copyoff',
        'novoice', 'pageof', 'pdffailed', 'calcwrong', 'calcequals', 'calcclear', 'degrees', 'radians']);
    const root = document.getElementById(id);
    if (root && !root.dataset.ready) {
        const exhibit = new Exhibit(root, config);
        root.qexhExhibit = exhibit;
    }
};
