<?php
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
 * Restore of exhibits.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_exhibit\local\config;
use qtype_exhibit\local\tabs;
use qtype_exhibit\local\variables;

/**
 * Restores options and tabs. A backup file can be edited, so everything is checked like the form.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_exhibit_plugin extends restore_qtype_plugin {
    /**
     * Paths.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('exhibit', $this->get_pathfor('/exhibit')),
            new restore_path_element('tab', $this->get_pathfor('/tabs/tab')),
        ];
    }

    /**
     * Restores the options.
     *
     * @param array $data
     */
    public function process_exhibit($data) {
        global $DB;
        $questionid = $this->created_question();
        if (!$questionid || $DB->record_exists('qtype_exhibit_options', ['questionid' => $questionid])) {
            return;
        }
        $data = (array) $data;
        $record = ['questionid' => $questionid];
        foreach (['watermark', 'scratchpad', 'highlighter', 'clipboardfence'] as $name) {
            $record[$name] = (int) !empty($data[$name]);
        }
        $record['delivery'] = ($data['delivery'] ?? '') === config::DELIVERY_OFFLINE
            ? config::DELIVERY_OFFLINE : config::DELIVERY_SECURE;
        $record['microtools'] = implode(',', array_intersect(config::TOOLS, explode(',', (string) ($data['microtools'] ?? ''))));
        $record['variables'] = json_encode(variables::clean((string) ($data['variables'] ?? '[]')));
        $record['variants'] = min(1000, max(1, (int) ($data['variants'] ?? 20)));
        $record['variantgroup'] = core_text::substr(clean_param((string) ($data['variantgroup'] ?? ''), PARAM_TEXT), 0, 255);
        $DB->insert_record('qtype_exhibit_options', (object) $record);
    }

    /**
     * Restores a tab.
     *
     * @param array $data
     */
    public function process_tab($data) {
        global $DB;
        $questionid = $this->created_question();
        $data = (array) $data;
        if (!$questionid || $DB->count_records('qtype_exhibit_tabs', ['questionid' => $questionid]) >= config::MAX_TABS) {
            return;
        }
        $tab = tabs::clean($data, max(0, (int) ($data['sortorder'] ?? 0)));
        $tab->questionid = $questionid;
        while ($DB->record_exists('qtype_exhibit_tabs', ['questionid' => $questionid, 'tabkey' => $tab->tabkey])) {
            $tab->tabkey = tabs::new_key();
        }
        $newid = $DB->insert_record('qtype_exhibit_tabs', $tab);
        $this->set_mapping('qtype_exhibit_tabs', $data['id'], $newid);
    }

    /**
     * New id of the question, if this restore has created it.
     *
     * @return int
     */
    private function created_question(): int {
        return $this->get_mappingid('question_created', $this->get_old_parentid('question'))
            ? (int) $this->get_new_parentid('question') : 0;
    }

    /**
     * Texts with links to decode.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('qtype_exhibit_tabs', ['content'], 'qtype_exhibit_tabs')];
    }

    /**
     * Brings the data of a backup into the form of a loaded question, to find questions that exist already.
     *
     * @param array $backupdata
     * @return stdClass
     */
    public static function convert_backup_to_questiondata(array $backupdata): stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $plugin = $backupdata['plugin_qtype_exhibit_question'] ?? [];
        $questiondata->options = (object) ($plugin['exhibit'][0] ?? []);
        $questiondata->options->tabs = array_map(static fn($tab) => (object) $tab, $plugin['tabs']['tab'] ?? []);
        return $questiondata;
    }

    /**
     * Fields that differ between two copies of the same question.
     *
     * @return string[]
     */
    protected function define_excluded_identity_hash_fields(): array {
        return ['/options/id', '/options/questionid', '/options/tabs/id', '/options/tabs/questionid'];
    }
}
