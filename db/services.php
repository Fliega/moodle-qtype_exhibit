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
 * Web services.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'qtype_exhibit_open_tab' => [
        'classname' => 'qtype_exhibit\external\open_tab',
        'description' => 'Returns the content of a tab once its waiting time is over.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'qtype_exhibit_preview_tab' => [
        'classname' => 'qtype_exhibit\external\preview_tab',
        'description' => 'Shows an author how a tab looks to learners.',
        'type' => 'read',
        'capabilities' => 'moodle/question:add',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
