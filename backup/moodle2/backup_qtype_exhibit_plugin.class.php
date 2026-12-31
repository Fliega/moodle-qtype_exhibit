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
 * Backup of exhibits.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds options and tabs to the question in a backup.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_exhibit_plugin extends backup_qtype_plugin {
    /**
     * Structure.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'exhibit');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);
        $options = new backup_nested_element('exhibit', ['id'], [
            'watermark', 'scratchpad', 'highlighter', 'clipboardfence', 'delivery', 'microtools', 'variables', 'variants',
            'variantgroup',
        ]);
        $tabs = new backup_nested_element('tabs');
        $tab = new backup_nested_element('tab', ['id'], [
            'tabkey', 'sortorder', 'title', 'contenttype', 'content', 'contentformat', 'files', 'unlocktype', 'unlockvalue',
            'unlockhint',
        ]);
        $wrapper->add_child($options);
        $wrapper->add_child($tabs);
        $tabs->add_child($tab);
        $options->set_source_table('qtype_exhibit_options', ['questionid' => backup::VAR_PARENTID]);
        $tab->set_source_table('qtype_exhibit_tabs', ['questionid' => backup::VAR_PARENTID], 'sortorder ASC, id ASC');
        return $plugin;
    }

    /**
     * File areas and the item they belong to.
     *
     * @return string[]
     */
    public static function get_qtype_fileareas() {
        return ['files' => 'question_created'];
    }
}
