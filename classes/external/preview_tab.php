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

namespace qtype_exhibit\external;

use context;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use moodle_url;
use qtype_exhibit\local\tabs;
use qtype_exhibit\local\variables;
use qtype_exhibit\output\fragment;
use qtype_exhibit\output\tab_content;
use required_capability_exception;

/**
 * Shows an author how a tab looks to learners before anything is saved.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preview_tab extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question category'),
            'draftid' => new external_value(PARAM_INT, 'Draft area with the files'),
            'tab' => new external_value(PARAM_RAW, 'Tab as JSON'),
            'variables' => new external_value(PARAM_RAW, 'Variables as JSON', VALUE_DEFAULT, '[]'),
        ]);
    }

    /**
     * Renders the tab.
     *
     * @param int $contextid
     * @param int $draftid
     * @param string $tab
     * @param string $variables
     * @return array
     */
    public static function execute(int $contextid, int $draftid, string $tab, string $variables = '[]'): array {
        global $CFG, $PAGE, $USER;
        require_once($CFG->libdir . '/filelib.php');
        ['contextid' => $contextid, 'draftid' => $draftid, 'tab' => $tab, 'variables' => $variables] = self::validate_parameters(
            self::execute_parameters(),
            ['contextid' => $contextid, 'draftid' => $draftid, 'tab' => $tab, 'variables' => $variables]
        );
        $context = context::instance_by_id($contextid);
        self::validate_context($context);
        if (!has_any_capability(['moodle/question:add', 'moodle/question:editmine', 'moodle/question:editall'], $context)) {
            throw new required_capability_exception($context, 'moodle/question:add', 'nopermissions', '');
        }
        $data = json_decode($tab, true);
        $clean = tabs::clean(is_array($data) ? $data : [], 0);
        $definitions = variables::clean($variables);
        $values = variables::generate($definitions, 1);
        foreach ($definitions as $row) {
            $values += [$row['name'] => $row['name']];
        }
        $base = moodle_url::make_draftfile_url($draftid, '/', '')->out(false);
        return fragment::collect(static fn(): string => (new tab_content(
            $PAGE->get_renderer('core'),
            static fn(string $text): string => str_replace('@@PLUGINFILE@@/', rtrim($base, '/') . '/', $text),
            $values
        ))->render($clean));
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW, 'Content'),
            'js' => new external_value(PARAM_RAW, 'Scripts of the content'),
        ]);
    }
}
