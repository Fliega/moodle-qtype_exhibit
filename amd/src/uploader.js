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
 * Sends a file into the draft area of the form, with the same address the file picker of Moodle uses.
 *
 * @module     qtype_exhibit/uploader
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/**
 * Uploads a file.
 *
 * @param {File} file
 * @param {Object} config
 * @param {Number} config.upload Id of the upload repository
 * @param {Number} config.context
 * @param {Number} config.maxbytes
 * @param {String} config.draft Id of the draft area
 * @returns {Promise<String>} Name under which the file was stored
 */
export const upload = async(file, config) => {
    if (!config.upload) {
        throw new Error(await getString('nouploads', 'qtype_exhibit'));
    }
    if (config.maxbytes > 0 && file.size > config.maxbytes) {
        throw new Error(await getString('toolarge', 'qtype_exhibit', Math.floor(config.maxbytes / 1048576)));
    }
    const data = new FormData();
    const fields = {
        'sesskey': M.cfg.sesskey,
        'repo_id': config.upload,
        'itemid': config.draft,
        'env': 'filemanager',
        'client_id': `qexh${Date.now()}`,
        'ctx_id': config.context,
        'savepath': '/',
        'title': file.name,
        'maxbytes': config.maxbytes,
    };
    Object.entries(fields).forEach(([name, value]) => data.append(name, value));
    data.append('repo_upload_file', file);
    let answer;
    try {
        const response = await fetch(`${M.cfg.wwwroot}/repository/repository_ajax.php?action=upload`, {method: 'POST', body: data});
        answer = await response.json();
    } catch (error) {
        throw new Error(await getString('uploadfailed', 'qtype_exhibit'));
    }
    if (answer.error) {
        throw new Error(answer.error);
    }
    // A second file with the same name is stored under a new one, never over the first.
    return answer.event === 'fileexists' ? answer.newfile.filename : answer.file;
};
