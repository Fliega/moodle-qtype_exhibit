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

namespace qtype_exhibit\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\transform;
use core_privacy\local\request\user_preference_provider;
use core_privacy\local\request\writer;

/**
 * Privacy information. Highlights and notes are part of the question attempt. The activity that owns the attempt exports the
 * beginning of the notes and deletes everything; the quiz rule of this suite exports notes and highlights in full. The
 * plugin itself stores only the last choices of an author.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider, user_preference_provider {
    /** Preferences with the last choices in the form. */
    private const PREFERENCES = ['watermark', 'scratchpad', 'highlighter', 'clipboardfence'];

    /**
     * Describes the data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link('core_question', [], 'privacy:metadata:core_question');
        foreach (self::PREFERENCES as $name) {
            $collection->add_user_preference("qtype_exhibit_$name", 'privacy:metadata:preference');
        }
        return $collection;
    }

    /**
     * Exports the preferences.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        foreach (self::PREFERENCES as $name) {
            $value = get_user_preferences("qtype_exhibit_$name", null, $userid);
            if ($value !== null) {
                writer::export_user_preference(
                    'qtype_exhibit',
                    $name,
                    transform::yesno($value),
                    get_string('privacy:metadata:preference', 'qtype_exhibit')
                );
            }
        }
    }
}
