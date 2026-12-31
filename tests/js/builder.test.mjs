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
 * Writing an exhibit: tabs, undo, files, the view of the learner, and a server that does not answer.
 *
 * @module     qtype_exhibit/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {mock, test} from 'node:test';
import {choose, key, load, page, refusal, seen, send, server, settle, template, texts, type} from './kit/moodle.mjs';

const TABS = [
    {tabkey: 'chart', title: 'Chart', contenttype: 'html', content: '<p>Text</p>', contentformat: 1, files: [], unlocktype: 'immediate',
        unlockvalue: 0, unlockhint: 1},
    {tabkey: 'scan1', title: 'X-ray', contenttype: 'media', content: '<p>Caption</p>', contentformat: 1, files: ['a & b.png'],
        unlocktype: 'timer', unlockvalue: 600, unlockhint: 1},
    {tabkey: 'labs1', title: 'Labs', contenttype: 'datagrid', content: '[["Test","Result"],["Sodium","118"]]', contentformat: 1, files: [],
        unlocktype: 'immediate', unlockvalue: 0, unlockhint: 1},
];

/**
 * Opens the form of an exhibit.
 *
 * @param {Object[]} [tabs]
 * @param {Object} [more] Other settings
 * @returns {Promise<Object>}
 */
const open = async(tabs = TABS, more = {}) => {
    const types = ['html', 'pdf', 'datagrid', 'media'].map((name) => ({type: name, name: texts[`type_${name}`], icon: 'fa-file'}));
    const config = {maxtabs: 12, icons: {html: 'fa-a', pdf: 'fa-b', datagrid: 'fa-c', media: 'fa-d'}, drafts: 'https://moodle.test/draft/',
        upload: 4, context: 33, maxbytes: 1048576, starters: {clinical: [{title: 'Patient'}, {title: 'Labs', contenttype: 'datagrid'}]}, ...more};
    page(`<form id="mform1"><input name="tabsdata"><input name="files" value="901"><input name="variables" value="[]">
        ${template('builder', {config: JSON.stringify(config), types, starters: [{key: 'clinical', name: 'Patient case', about: '', icon: 'x'}]})}
        <div class="fitem"><textarea id="id_tabeditor"></textarea></div><div data-region="qexh-variables"></div>
        <button type="submit" id="id_submitbutton">Save</button></form>`);
    window.right_to_left = () => false;
    document.querySelector('[name="tabsdata"]').value = JSON.stringify(tabs);
    await (await load('builder')).init();
    await settle();
    const root = document.querySelector('[data-region="qexh-builder"]');
    const part = (name) => root.querySelector(`[data-region="${name}"]`);
    return {
        root, part,
        editor: document.getElementById('id_tabeditor'),
        saved: () => JSON.parse(document.querySelector('[name="tabsdata"]').value),
        titles: () => JSON.parse(document.querySelector('[name="tabsdata"]').value).map((one) => one.title),
        tab: (place) => part('strip').children[place],
        press: (action) => root.querySelector(`[data-action="${action}"]`).click(),
        undo: () => part('undo').querySelector('button').click(),
        message: () => part('message').textContent,
        drop: async(...files) => {
            send(root, 'drop', {dataTransfer: {types: ['Files'], files}});
            await settle();
        },
    };
};
const file = (name, kind = 'image/png', content = 'x') => ({name, type: kind, size: content.length, text: async() => content});

test('What the author writes stays with its tab', async() => {
    const form = await open();
    form.editor.value = '<p>New text</p>';
    form.tab(1).click();
    assert.equal(form.editor.value, '<p>Caption</p>');
    form.editor.value = '<p>New caption</p>';
    form.tab(0).click();
    assert.equal(form.editor.value, '<p>New text</p>');
    form.editor.value += '<p>More</p>';
    document.getElementById('id_submitbutton').click();
    assert.deepEqual(form.saved().map((one) => one.content),
        ['<p>New text</p><p>More</p>', '<p>New caption</p>', TABS[2].content]);
});

test('A starter fills the form, and the return key in the title does not save it', async() => {
    const form = await open([]);
    assert.equal(form.part('start').hidden, false);
    form.root.querySelector('[data-starter="clinical"]').click();
    await settle();
    assert.deepEqual(form.titles(), ['Patient', 'Labs']);
    assert.ok(document.activeElement === form.part('title'));
    type(form.part('title'), 'Na<135 & <b>bold</b>');
    assert.equal(form.titles()[0], 'Na<135 & <b>bold</b>');
    assert.ok(form.part('strip').querySelector('b') === null);
    assert.equal(key(form.part('title'), 'Enter'), false);
    assert.equal(document.submitted.length, 0);
    assert.ok(form.saved().every((one) => /^[a-z0-9]{4,12}$/.test(one.tabkey)));
});

test('A deleted tab comes back to its place with everything', async() => {
    const form = await open();
    form.tab(1).click();
    form.press('delete');
    assert.deepEqual(form.titles(), ['Chart', 'Labs']);
    assert.match(form.part('undo').textContent, /X-ray/);
    form.undo();
    assert.deepEqual(form.titles(), ['Chart', 'X-ray', 'Labs']);
    assert.deepEqual(form.saved()[1].files, ['a & b.png']);
    assert.equal(form.part('undo').hidden, true);
});

test('Undo does not add a tab beyond the limit, where the server would drop the last one', async() => {
    const form = await open(TABS, {maxtabs: 3});
    form.tab(0).click();
    form.press('delete');
    form.press('duplicate');
    assert.equal(form.titles().length, 3);
    form.undo();
    assert.equal(form.titles().length, 3);
    assert.equal(form.message(), texts.toomanytabs);
    assert.equal(form.part('undo').hidden, false);
    form.press('delete');
    assert.equal(form.titles().length, 2);
});

test('No more tabs than allowed', async() => {
    const form = await open(TABS, {maxtabs: 3});
    form.press('duplicate');
    assert.equal(form.saved().length, 3);
    assert.equal(form.message(), texts.toomanytabs);
});

test('A copy has a key of its own', async() => {
    const form = await open();
    form.press('duplicate');
    assert.equal(new Set(form.saved().map((one) => one.tabkey)).size, 4);
});

test('Tabs move with the buttons and the focus stays on a button that works', async() => {
    const form = await open();
    const right = form.root.querySelector('[data-action="right"]');
    right.focus();
    right.click();
    right.click();
    assert.deepEqual(form.titles(), ['X-ray', 'Labs', 'Chart']);
    assert.equal(right.disabled, true);
    assert.equal(document.activeElement.dataset.action, 'left');
});

test('When a tab opens: minutes on the page, seconds in the data', async() => {
    const form = await open();
    choose(form.part('unlock'), 'timer');
    assert.equal(form.part('unlockvalue').value, '10');
    type(form.part('unlockvalue'), '1.5');
    assert.equal(form.saved()[0].unlockvalue, 90);
    choose(form.part('unlock'), 'answered');
    assert.deepEqual([form.saved()[0].unlocktype, form.saved()[0].unlockvalue], ['answered', 1]);
    choose(form.part('unlock'), 'immediate');
    assert.equal(form.part('unlockvalue').disabled, true);
});

test('Files become tabs, and a table is read by the browser', async() => {
    const form = await open([TABS[0]]);
    server.answers({repository_ajax: {file: 'scan_1.png'}});
    await form.drop(file('chest_scan.png'), file('values.csv', 'text/csv', 'Test;Result\nCRP;<5'));
    assert.deepEqual(form.titles(), ['Chart', 'chest scan', 'values']);
    assert.deepEqual(form.saved()[1].files, ['scan_1.png']);
    assert.equal(form.saved()[2].content, '[["Test","Result"],["CRP","<5"]]');
    assert.equal(form.message(), '');
});

test('A caption typed during the upload is kept', async() => {
    const form = await open();
    let arrive;
    server.answers({repository_ajax: () => new Promise((resolve) => {
        arrive = () => resolve({file: 'second.png'});
    })});
    form.tab(1).click();
    form.root.querySelector('.qexh-files + button').click();
    form.part('file').files = [file('second.png')];
    send(form.part('file'), 'change');
    await settle();
    form.editor.value = '<p>Typed meanwhile</p>';
    arrive();
    await settle();
    assert.deepEqual(form.saved()[1].files, ['a & b.png', 'second.png']);
    assert.equal(form.saved()[1].content, '<p>Typed meanwhile</p>');
    assert.equal(form.editor.value, '<p>Typed meanwhile</p>');
});

for (const state of ['refused', 'down', 'garbage']) {
    test(`Server ${state} during an upload: a sentence for people, and no empty tab`, async() => {
        const form = await open([TABS[0]]);
        server.state = state;
        await form.drop(file('chest_scan.png'));
        assert.equal(form.message(), `chest_scan.png: ${texts.uploadfailed}`);
        assert.equal(form.saved().length, 1);
        assert.equal(seen.pending.length, 0);
    });
}

test('Files that are too large or of the wrong kind never leave the browser', async() => {
    const form = await open([TABS[0]]);
    await form.drop({...file('film.mp4', 'video/mp4'), size: 2097152});
    assert.match(form.message(), /The limit is 1 MB/);
    await form.drop(file('letter.docx', 'application/msword'));
    assert.match(form.message(), new RegExp(texts.wrongfile.slice(0, 20)));
    assert.equal(server.requests.length, 0);
});

test('A second file with a known name keeps the name the server gave it', async() => {
    const form = await open([]);
    server.answers({repository_ajax: {event: 'fileexists', newfile: {filename: 'scan (1).png'}, existingfile: {filename: 'scan.png'}}});
    await form.drop(file('scan.png'));
    assert.deepEqual(form.saved()[0].files, ['scan (1).png']);
});

test('The view of the learner sends what is on the page now', async() => {
    const form = await open();
    server.answers({qtype_exhibit_preview_tab: ({tab}) => ({html: JSON.parse(tab).content, js: ''})});
    form.editor.value = '<p>Just typed</p>';
    form.press('look');
    await settle();
    assert.match(form.part('look').textContent, /Just typed/);
    form.press('look');
    assert.equal(form.part('look').hidden, true);
    assert.equal(form.editor.value, '<p>Just typed</p>');
});

test('A late answer does not show the content of another tab', async() => {
    const form = await open();
    const waiting = [];
    server.answers({qtype_exhibit_preview_tab: ({tab}) => new Promise((resolve) => {
        waiting.push(() => resolve({html: `<p>${JSON.parse(tab).title}</p>`, js: ''}));
    })});
    form.press('look');
    await settle();
    form.tab(1).click();
    form.press('look');
    await settle();
    waiting[1]();
    await settle();
    waiting[0]();
    await settle();
    assert.equal(form.part('look').textContent, 'X-ray');
});

for (const [state, wanted] of [['refused', 'previewfailed'], ['down', 'previewfailed'], ['garbage', 'previewfailed'], ['loggedout', 'sessionended']]) {
    test(`Server ${state}: the view of the learner fails, the work stays`, async() => {
        const form = await open();
        form.editor.value = '<p>An hour of work</p>';
        server.state = state;
        form.press('look');
        await settle();
        assert.equal(form.message(), texts[wanted]);
        assert.deepEqual(seen.signin, []);
        form.press('look');
        assert.equal(form.editor.value, '<p>An hour of work</p>');
        assert.equal(form.saved()[0].content, '<p>An hour of work</p>');
    });
}

test('A server that never answers: the view of the learner gives up after a while', async(t) => {
    mock.timers.enable({apis: ['setTimeout']});
    t.after(() => mock.timers.reset());
    const form = await open();
    server.state = 'hanging';
    form.press('look');
    await settle();
    mock.timers.tick(30000);
    await settle();
    assert.equal(form.message(), texts.previewfailed);
    assert.equal(seen.pending.length, 0);
});

test('A refusal of the server is told without its code', async() => {
    const form = await open();
    server.answers({qtype_exhibit_preview_tab: refusal('invalidparameter', 'Invalid parameter value detected (tab)')});
    form.press('look');
    await settle();
    assert.equal(form.message(), texts.previewfailed);
});

test('A table whose texts arrive late does not cover the next tab', async() => {
    const form = await open();
    form.tab(2).click();
    form.tab(1).click();
    await settle();
    assert.ok(form.part('pane').querySelector('table') === null);
    assert.match(form.part('pane').textContent, /a & b\.png/);
});

test('A table is pasted from a spreadsheet as a new tab, but not into a text field', async() => {
    const form = await open([TABS[0]]);
    const clip = {files: [], getData: () => 'Test\tResult\nCRP\t<5'};
    send(form.part('title'), 'paste', {clipboardData: clip});
    assert.equal(form.saved().length, 1);
    send(document.body, 'paste', {clipboardData: clip});
    assert.equal(form.saved()[1].content, '[["Test","Result"],["CRP","<5"]]');
});

test('Variables can be inserted once they have a name', async() => {
    const form = await open([TABS[0]]);
    const list = document.querySelector('[data-region="qexh-variables"]');
    list.querySelector('.btn-secondary').click();
    const [name, value] = [...list.querySelectorAll('input')];
    type(name, 'Bad name');
    assert.ok(form.root.querySelector('.qexh-chips') === null);
    type(name, 'sodium');
    type(value, '110..120');
    form.editor.value = 'Na: ';
    form.editor.setSelectionRange(4, 4);
    form.root.querySelector('.qexh-chips button').click();
    assert.equal(form.editor.value, 'Na: {{sodium}}');
    assert.deepEqual(JSON.parse(document.querySelector('[name="variables"]').value),
        [{name: 'sodium', kind: 'range', value: '110..120', step: ''}]);
    list.querySelector(`[aria-label="${texts.varremove} "]`)?.click();
});
