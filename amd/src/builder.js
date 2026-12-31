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
 * Editor of an exhibit: authors work on the tabs themselves, not on a form about them.
 *
 * All tabs live in one list, which goes to the server as JSON in the hidden field "tabsdata". There is only one text editor on
 * the page. Its text is swapped when another tab is chosen, because every further editor would cost seconds and could not be
 * moved without losing its content.
 *
 * @module     qtype_exhibit/builder
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {markFormAsDirty} from 'core_form/changechecker';
import {processCollectedJavascript} from 'core/fragment';
import Pending from 'core/pending';
import {getString, getStrings} from 'core/str';
import Templates from 'core/templates';
import {show} from 'qtype_exhibit/exhibit_tabs';
import Grid from 'qtype_exhibit/grid_editor';
import {upload} from 'qtype_exhibit/uploader';
import {button, clamp, isLoggedOut, make, parse} from 'qtype_exhibit/util';
import * as Variables from 'qtype_exhibit/variable_editor';

/** @type {String} Field id of the one text editor. */
const EDITOR = 'id_tabeditor';

/** The editor of one question. */
class Builder {
    /**
     * Finds the elements.
     *
     * @param {HTMLElement} root
     */
    constructor(root) {
        this.root = root;
        this.config = parse(root.dataset.config, {});
        this.form = root.closest('form');
        this.field = this.form.elements.tabsdata;
        this.draft = this.form.elements.files.value;
        this.parts = {};
        root.querySelectorAll('[data-region]').forEach((part) => {
            this.parts[part.dataset.region] = part;
        });
        this.editorbox = document.getElementById(EDITOR).closest('.fitem') || document.getElementById(EDITOR).parentNode;
        this.editorbox.classList.add('qexh-editor');
        this.tabs = parse(this.field.value, []);
        this.current = -1;
        this.looking = false;
    }

    /** Loads the texts and shows the first tab. */
    async start() {
        const keys = ['type_html', 'type_pdf', 'type_datagrid', 'type_media', 'untitled', 'deleted', 'undo', 'choosefile',
            'replacefile', 'nopdf', 'nomedia', 'removefile', 'minutes', 'questionsafter', 'uploading', 'toomanytabs',
            'editview', 'learnerview', 'wrongfile', 'caption', 'insertvariable', 'previewfailed', 'sessionended'];
        const texts = await getStrings(keys.map((key) => ({key, component: 'qtype_exhibit'})));
        this.texts = Object.fromEntries(keys.map((key, index) => [key, texts[index]]));
        this.variables = await Variables.init(this.form, () => {
            this.chips();
            markFormAsDirty(this.form);
        });
        this.listen();
        this.listenFiles();
        this.select(this.tabs.length ? 0 : -1);
        this.root.dataset.ready = '1';
    }

    /** Listens to everything but files. */
    listen() {
        const actions = {
            add: () => this.menu(this.parts.addmenu.hidden),
            left: () => this.move(this.current, this.current - 1),
            right: () => this.move(this.current, this.current + 1),
            duplicate: () => this.duplicate(),
            'delete': () => this.remove(),
            look: () => this.look(!this.looking),
            choosefile: () => this.choose(),
        };
        this.root.addEventListener('click', (event) => {
            const control = event.target.closest('button');
            if (!control) {
                return;
            }
            if (control.dataset.starter) {
                this.begin(control.dataset.starter);
            } else if (control.dataset.add) {
                this.menu(false);
                this.add({contenttype: control.dataset.add, title: ''});
                this.parts.title.focus();
            } else if (Object.hasOwn(actions, control.dataset.action || '')) {
                actions[control.dataset.action]();
            }
        });
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.qexh-add')) {
                this.menu(false);
            }
        });
        this.root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !this.parts.addmenu.hidden) {
                this.menu(false);
                this.root.querySelector('[data-action="add"]').focus();
            }
            // The return key in a small field would save the question half finished.
            if (event.key === 'Enter' && event.target.matches('input')) {
                event.preventDefault();
            }
        });
        this.parts.title.addEventListener('input', () => {
            this.tabs[this.current].title = this.parts.title.value;
            this.strip();
            this.keep();
        });
        ['unlockvalue', 'hint'].forEach((name) => this.parts[name].addEventListener('input', () => this.lock(name)));
        this.parts.unlock.addEventListener('change', () => this.lock('unlock'));
        // The text of the editor is read at the last moment, whatever editor it is.
        this.form.addEventListener('submit', () => this.read(), true);
        this.form.addEventListener('click', (event) => {
            if (event.target.closest('[type="submit"]')) {
                this.read();
            }
        }, true);
    }

    /** Files can be chosen, dropped anywhere on the editor or pasted. */
    listenFiles() {
        const {file} = this.parts;
        file.addEventListener('change', async() => {
            await this.take([...file.files]);
            file.value = '';
        });
        const files = (event) => [...event.dataTransfer?.types || []].includes('Files');
        this.root.addEventListener('dragover', (event) => {
            if (files(event)) {
                event.preventDefault();
                this.root.classList.add('qexh-dropping');
            }
        });
        this.root.addEventListener('dragleave', (event) => {
            if (!this.root.contains(event.relatedTarget)) {
                this.root.classList.remove('qexh-dropping');
            }
        });
        this.root.addEventListener('drop', (event) => {
            this.root.classList.remove('qexh-dropping');
            if (files(event)) {
                event.preventDefault();
                this.take([...event.dataTransfer.files]);
            }
        });
        document.addEventListener('paste', (event) => {
            const free = event.target === document.body || this.root.contains(event.target);
            if (!free || event.target.closest?.('input, textarea, [contenteditable="true"]')) {
                return;
            }
            const pasted = [...event.clipboardData.files];
            const text = event.clipboardData.getData('text/plain');
            if (pasted.length && !text) {
                event.preventDefault();
                this.take(pasted);
            } else if (text.includes('\t')) {
                event.preventDefault();
                this.add({contenttype: 'datagrid', title: '', content: JSON.stringify(Grid.parse(text))});
            }
        });
    }

    /**
     * Starts with a set of tabs.
     *
     * @param {String} key
     */
    begin(key) {
        this.tabs = this.config.starters[key].map((tab) => this.fresh(tab));
        this.select(0);
        this.keep();
        this.parts.title.focus();
    }

    /**
     * A complete tab.
     *
     * @param {Object} tab
     * @returns {Object}
     */
    fresh(tab) {
        return {
            tabkey: `t${Array.from(crypto.getRandomValues(new Uint8Array(7)), (number) => (number % 36).toString(36)).join('')}`,
            title: '', contenttype: 'html', content: '', contentformat: 1, files: [], unlocktype: 'immediate', unlockvalue: 0,
            unlockhint: 1,
            ...tab,
        };
    }

    /**
     * Adds a tab after the last one and shows it.
     *
     * @param {Object} tab
     * @returns {Boolean}
     */
    add(tab) {
        if (this.tabs.length >= this.config.maxtabs) {
            this.message(this.texts.toomanytabs);
            return false;
        }
        this.read();
        this.tabs.push(this.fresh(tab));
        this.current = -1;
        this.select(this.tabs.length - 1);
        this.keep();
        return true;
    }

    /** Copies the current tab. */
    duplicate() {
        this.read();
        const {tabkey, ...copy} = this.tabs[this.current];
        if (tabkey) {
            this.add({...copy, files: [...copy.files]});
        }
    }

    /** Takes the current tab away and offers it back for a while. */
    remove() {
        this.read();
        const place = this.current;
        const [tab] = this.tabs.splice(place, 1);
        this.current = -1;
        this.select(Math.min(place, this.tabs.length - 1));
        this.keep();
        const back = button('btn btn-link btn-sm', '', this.texts.undo);
        back.addEventListener('click', () => {
            if (this.tabs.length >= this.config.maxtabs) {
                this.message(this.texts.toomanytabs);
                return;
            }
            this.read();
            this.tabs.splice(place, 0, tab);
            this.current = -1;
            this.select(place);
            this.keep();
            this.parts.undo.hidden = true;
        });
        const name = tab.title || this.texts[`type_${tab.contenttype}`];
        this.parts.undo.replaceChildren(`${this.texts.deleted} ${name}`, back);
        this.parts.undo.hidden = false;
        clearTimeout(this.undotimer);
        this.undotimer = setTimeout(() => {
            this.parts.undo.hidden = true;
        }, 20000);
    }

    /**
     * Moves a tab.
     *
     * @param {Number} from
     * @param {Number} to
     */
    move(from, to) {
        if (to < 0 || to >= this.tabs.length || from === to) {
            return;
        }
        this.read();
        const active = this.tabs[this.current];
        this.tabs.splice(to, 0, ...this.tabs.splice(from, 1));
        this.current = this.tabs.indexOf(active);
        this.strip();
        this.keep();
    }

    /**
     * Shows a tab for editing.
     *
     * @param {Number} index -1 for none
     */
    select(index) {
        if (this.current >= 0) {
            this.read();
        }
        this.current = index;
        const empty = index < 0;
        this.parts.start.hidden = !empty;
        this.parts.canvas.hidden = empty;
        this.look(false);
        this.strip();
        if (empty) {
            this.editorbox.hidden = true;
            return;
        }
        const tab = this.tabs[index];
        this.parts.title.value = tab.title;
        this.pane();
        if (tab.contenttype === 'html' || tab.contenttype === 'media') {
            this.write(tab.content);
        }
        this.lock();
        this.chips();
        this.message('');
    }

    /** Draws the row of tabs. */
    strip() {
        const focus = this.parts.strip.contains(document.activeElement);
        this.parts.strip.replaceChildren(...this.tabs.map((tab, index) => {
            const active = index === this.current;
            const late = tab.unlocktype !== 'immediate';
            const node = button(`qexh-tab${active ? ' qexh-tab-active' : ''}`, this.config.icons[tab.contenttype],
                tab.title || this.texts.untitled);
            node.setAttribute('role', 'tab');
            node.setAttribute('aria-selected', active ? 'true' : 'false');
            node.tabIndex = active ? 0 : -1;
            node.draggable = true;
            if (late) {
                const lock = make('i', 'fa fa-lock ms-1');
                lock.setAttribute('aria-hidden', 'true');
                node.append(lock);
            }
            node.addEventListener('click', () => this.select(index));
            node.addEventListener('keydown', (event) => {
                const step = {ArrowRight: 1, ArrowLeft: -1}[event.key] * (window.right_to_left() ? -1 : 1);
                if (step) {
                    event.preventDefault();
                    this.select(clamp(index + step, 0, this.tabs.length - 1));
                    this.parts.strip.children[this.current].focus();
                }
            });
            this.draggable(node, index);
            return node;
        }));
        if (focus) {
            this.parts.strip.children[this.current]?.focus();
        }
        const left = this.root.querySelector('[data-action="left"]');
        const right = this.root.querySelector('[data-action="right"]');
        const focused = document.activeElement;
        left.disabled = this.current <= 0;
        right.disabled = this.current >= this.tabs.length - 1;
        if (focused?.disabled && (focused === left || focused === right)) {
            // The tab has reached the end of the row. A disabled button would lose the focus.
            (focused === left ? right : left).focus();
        }
    }

    /**
     * Lets a tab be dragged to another place. The tabs stay where they are until the drop.
     *
     * @param {HTMLElement} node
     * @param {Number} index
     */
    draggable(node, index) {
        const after = (event) => {
            const box = node.getBoundingClientRect();
            return (event.clientX > box.left + box.width / 2) !== window.right_to_left();
        };
        const clear = () => this.parts.strip.querySelectorAll('.qexh-before, .qexh-after').forEach((item) => {
            item.classList.remove('qexh-before', 'qexh-after');
        });
        node.addEventListener('dragstart', (event) => {
            this.dragged = index;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', node.textContent.trim());
        });
        node.addEventListener('dragover', (event) => {
            if (this.dragged !== undefined) {
                event.preventDefault();
                clear();
                node.classList.add(after(event) ? 'qexh-after' : 'qexh-before');
            }
        });
        node.addEventListener('drop', (event) => {
            if (this.dragged !== undefined) {
                event.preventDefault();
                const place = index + (after(event) ? 1 : 0);
                this.move(this.dragged, place > this.dragged ? place - 1 : place);
            }
        });
        node.addEventListener('dragend', () => {
            this.dragged = undefined;
            clear();
        });
    }

    /** Shows what belongs to the type of the current tab. */
    pane() {
        const tab = this.tabs[this.current];
        const {pane} = this.parts;
        this.grid?.close();
        this.grid = null;
        pane.replaceChildren();
        this.editorbox.hidden = tab.contenttype === 'datagrid' || tab.contenttype === 'pdf';
        this.editorbox.classList.toggle('qexh-caption', tab.contenttype === 'media');
        if (tab.contenttype === 'datagrid') {
            this.grid = new Grid(pane, tab.content, (content) => {
                tab.content = content;
                this.keep();
            });
        } else if (tab.contenttype === 'pdf' || tab.contenttype === 'media') {
            this.filePane(pane, tab);
        }
    }

    /**
     * Shows the files of a tab.
     *
     * @param {HTMLElement} pane
     * @param {Object} tab
     */
    filePane(pane, tab) {
        const single = tab.contenttype === 'pdf';
        const list = make('div', 'qexh-files');
        tab.files.forEach((name) => {
            const item = make('div', 'qexh-fileitem');
            const address = `${this.config.drafts}${this.draft}/${encodeURIComponent(name)}`;
            if (/\.(png|jpe?g|gif|webp|svg|bmp|avif)$/i.test(name)) {
                const image = make('img');
                image.src = address;
                image.alt = '';
                item.append(image);
            } else {
                const icon = make('i', `fa ${single ? 'fa-file-pdf' : 'fa-film'} fa-2x`);
                icon.setAttribute('aria-hidden', 'true');
                item.append(icon);
            }
            item.append(make('span', 'qexh-filename', name));
            const drop = button('btn btn-sm btn-link', 'fa-xmark', `${this.texts.removefile} ${name}`, true);
            drop.addEventListener('click', () => {
                tab.files = tab.files.filter((other) => other !== name);
                this.pane();
                this.keep();
            });
            item.append(drop);
            list.append(item);
        });
        if (!tab.files.length) {
            list.append(make('p', 'mb-0', single ? this.texts.nopdf : this.texts.nomedia));
        }
        const pick = button('btn btn-secondary', 'fa-upload',
            single && tab.files.length ? this.texts.replacefile : this.texts.choosefile);
        pick.addEventListener('click', () => this.choose(true));
        pane.append(list, pick);
        if (!single) {
            pane.append(make('p', 'qexh-captionlabel', this.texts.caption));
        }
    }

    /**
     * Opens the window to choose files.
     *
     * @param {Boolean} [into] Whether the files belong into the current tab
     */
    choose(into = false) {
        this.into = into ? this.tabs[this.current].tabkey : null;
        this.parts.file.click();
    }

    /**
     * Turns files into tabs. A file for the current tab, or for an empty one of the same type, goes in there.
     *
     * @param {File[]} files
     */
    async take(files) {
        const pending = new Pending('qtype_exhibit/upload');
        this.read();
        const into = this.into;
        this.into = null;
        for (const file of files) {
            try {
                await this.takeOne(file, into);
            } catch (error) {
                this.message(`${file.name}: ${error.message}`);
                break;
            }
        }
        pending.resolve();
    }

    /**
     * Turns one file into a tab.
     *
     * @param {File} file
     * @param {String|null} into Key of a tab
     */
    async takeOne(file, into) {
        const title = file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim();
        if (/\.(csv|tsv|txt)$/i.test(file.name)) {
            this.add({contenttype: 'datagrid', title, content: JSON.stringify(Grid.parse(await file.text()))});
            return;
        }
        const pdf = /\.pdf$/i.test(file.name);
        if (!pdf && !/^(image|audio|video)\//.test(file.type)) {
            throw new Error(this.texts.wrongfile);
        }
        const type = pdf ? 'pdf' : 'media';
        this.message(`${this.texts.uploading} ${file.name}`, false);
        const name = await upload(file, {...this.config, draft: this.draft});
        this.message('');
        const target = this.tabs.find((tab) => tab.tabkey === into && tab.contenttype === type) ||
            this.tabs.find((tab) => tab.contenttype === type && !tab.files.length);
        if (!target) {
            this.add({contenttype: type, title, files: [name]});
            return;
        }
        // The author can have gone on writing during the upload.
        this.read();
        target.files = pdf ? [name] : [...target.files, name];
        target.title = target.title || title;
        this.current = -1;
        this.select(this.tabs.indexOf(target));
        this.keep();
    }

    /**
     * Shows when the tab opens, and takes changes over.
     *
     * @param {String} [changed] Name of the changed field
     */
    lock(changed = '') {
        const tab = this.tabs[this.current];
        const {unlock, unlockvalue, unlockunit, hint, hintbox, openicon, answernote} = this.parts;
        if (changed === 'unlock') {
            tab.unlocktype = unlock.value;
            tab.unlockvalue = {immediate: 0, timer: 600, answered: 1}[unlock.value];
        } else if (changed === 'unlockvalue') {
            tab.unlockvalue = Math.max(1, Math.round((Number(unlockvalue.value) || 1) * (tab.unlocktype === 'timer' ? 60 : 1)));
        } else if (changed === 'hint') {
            tab.unlockhint = hint.checked ? 1 : 0;
        }
        const late = tab.unlocktype !== 'immediate';
        const timer = tab.unlocktype === 'timer';
        unlock.value = tab.unlocktype;
        unlockvalue.hidden = !late;
        // A hidden number that breaks its limits would stop the form without any message.
        unlockvalue.disabled = !late;
        hintbox.hidden = !late;
        answernote.hidden = tab.unlocktype !== 'answered';
        hint.checked = Boolean(Number(tab.unlockhint));
        openicon.className = `fa ${late ? 'fa-lock' : 'fa-lock-open'}`;
        unlockunit.textContent = late ? this.texts[timer ? 'minutes' : 'questionsafter'] : '';
        if (changed !== 'unlockvalue') {
            unlockvalue.step = 'any';
            unlockvalue.min = timer ? '0' : '1';
            unlockvalue.value = timer ? Math.round(tab.unlockvalue / 6) / 10 : tab.unlockvalue;
        }
        if (changed) {
            this.strip();
            this.keep();
        }
    }

    /** Offers the variables to insert. */
    chips() {
        let box = this.root.querySelector('.qexh-chips');
        box?.remove();
        const names = this.variables.names();
        const tab = this.tabs[this.current];
        if (!names.length || !tab || tab.contenttype === 'pdf') {
            return;
        }
        box = make('div', 'qexh-chips', `${this.texts.insertvariable} `);
        names.forEach((name) => {
            const chip = button('btn btn-sm btn-outline-secondary', '', `{{${name}}}`);
            chip.addEventListener('mousedown', (event) => event.preventDefault());
            chip.addEventListener('click', () => this.insert(`{{${name}}}`));
            box.append(chip);
        });
        this.parts.undo.before(box);
    }

    /**
     * Puts a text where the author is writing.
     *
     * @param {String} text
     */
    insert(text) {
        if (this.grid) {
            this.grid.insert(text);
            return;
        }
        const tiny = this.tiny();
        const field = document.getElementById(EDITOR);
        if (tiny) {
            tiny.insertContent(text);
        } else if (document.getElementById(`${EDITOR}editable`)) {
            document.execCommand('insertText', false, text);
        } else {
            field.setRangeText(text, field.selectionStart, field.selectionEnd, 'end');
        }
    }

    /**
     * Shows the tab as learners see it, or goes back to editing.
     *
     * @param {Boolean} looking
     */
    async look(looking) {
        this.looking = looking;
        const control = this.root.querySelector('[data-action="look"]');
        control.setAttribute('aria-pressed', looking ? 'true' : 'false');
        control.lastChild.textContent = ` ${this.texts[looking ? 'editview' : 'learnerview']}`;
        this.parts.look.hidden = !looking;
        this.parts.pane.hidden = looking;
        this.parts.open.hidden = looking;
        if (!looking) {
            this.parts.look.replaceChildren();
            if (this.current >= 0) {
                const type = this.tabs[this.current].contenttype;
                this.editorbox.hidden = type === 'datagrid' || type === 'pdf';
            }
            return;
        }
        this.read();
        this.editorbox.hidden = true;
        const pending = new Pending('qtype_exhibit/look');
        // Only the last request counts: an earlier answer can arrive later, and belongs to another tab.
        const number = this.looks = (this.looks || 0) + 1;
        const wanted = () => this.looking && number === this.looks;
        try {
            const [request] = Ajax.call([{methodname: 'qtype_exhibit_preview_tab', args: {
                contextid: this.config.context,
                draftid: Number(this.draft),
                tab: JSON.stringify(this.tabs[this.current]),
                variables: this.form.elements.variables.value,
            }}], true, true, true, 30000);
            const answer = await Promise.resolve(request);
            if (wanted()) {
                const box = make('div', 'qexh-scroll');
                box.dataset.region = 'scroll';
                this.parts.look.replaceChildren(box);
                Templates.replaceNodeContents(box, answer.html, processCollectedJavascript(answer.js));
                await show(box);
            }
        } catch (error) {
            if (wanted()) {
                this.message(this.texts[isLoggedOut(error) ? 'sessionended' : 'previewfailed']);
            }
        }
        pending.resolve();
    }

    /**
     * The TinyMCE editor, if it is the one in use and ready.
     *
     * @returns {Object|null}
     */
    tiny() {
        const editor = window.tinyMCE?.get(EDITOR);
        return editor?.initialized ? editor : null;
    }

    /**
     * Puts the text of a tab into the editor.
     *
     * @param {String} html
     */
    write(html) {
        const field = document.getElementById(EDITOR);
        // An editor that is still starting takes its text from this field.
        field.value = html;
        const tiny = this.tiny();
        if (tiny) {
            tiny.setContent(html);
            tiny.undoManager.clear();
        } else if (window.tinyMCE?.get(EDITOR)) {
            const tab = this.tabs[this.current];
            window.tinyMCE.get(EDITOR).once('init', () => tab === this.tabs[this.current] && this.write(tab.content));
        }
        const atto = document.getElementById(`${EDITOR}editable`);
        if (atto) {
            atto.innerHTML = html;
        }
        this.filled = true;
    }

    /** Takes the text of the editor over into the current tab. */
    read() {
        const tab = this.tabs[this.current];
        if (tab && this.filled && (tab.contenttype === 'html' || tab.contenttype === 'media')) {
            const atto = document.getElementById(`${EDITOR}editable`);
            tab.content = this.tiny()?.getContent() ?? atto?.innerHTML ?? document.getElementById(EDITOR).value;
        }
        this.field.value = JSON.stringify(this.tabs);
    }

    /** Remembers a change. */
    keep() {
        this.field.value = JSON.stringify(this.tabs);
        markFormAsDirty(this.form);
    }

    /**
     * Shows or hides the menu with the types.
     *
     * @param {Boolean} visible
     */
    menu(visible) {
        this.parts.addmenu.hidden = !visible;
        const control = this.root.querySelector('[data-action="add"]');
        control.setAttribute('aria-expanded', visible ? 'true' : 'false');
        if (visible) {
            this.parts.addmenu.querySelector('button').focus();
        }
    }

    /**
     * Shows a message below the tabs.
     *
     * @param {String} text
     * @param {Boolean} [problem]
     */
    message(text, problem = true) {
        this.parts.message.textContent = text;
        this.parts.message.classList.toggle('text-danger', problem);
    }
}

/** Starts the editor. */
export const init = async() => {
    const root = document.querySelector('[data-region="qexh-builder"]');
    if (!root || root.dataset.ready) {
        return;
    }
    const pending = new Pending('qtype_exhibit/builder');
    try {
        await new Builder(root).start();
    } catch (error) {
        root.querySelector('[data-region="message"]').textContent = await getString('builderfailed', 'qtype_exhibit');
        window.console.error(error);
    }
    pending.resolve();
};
