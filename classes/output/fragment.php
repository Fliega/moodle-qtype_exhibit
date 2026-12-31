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

namespace qtype_exhibit\output;

/**
 * Renders a piece of a page for a web service, together with the scripts it asks for.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fragment {
    /**
     * Renders a piece.
     *
     * The order is that of core_get_fragment: the output has to be started before the requirements of the page are
     * replaced, else the scripts of the whole page would be collected, or none.
     *
     * @param callable $render Returns HTML
     * @return string[] HTML and scripts
     */
    public static function collect(callable $render): array {
        global $OUTPUT, $PAGE;
        if (!$PAGE->has_set_url()) {
            $PAGE->set_url('/');
        }
        $OUTPUT->header();
        $PAGE->start_collecting_javascript_requirements();
        $html = $render();
        return ['html' => $html, 'js' => $PAGE->requires->get_end_code()];
    }
}
