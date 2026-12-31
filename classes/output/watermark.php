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

use context;

/**
 * Text of the watermark: who reads the exhibit, where and when. It makes a photographed screen traceable.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class watermark {
    /**
     * Whether the site allows watermarks. Before the setting is saved for the first time they are on.
     *
     * @return bool
     */
    public static function allowed(): bool {
        return get_config('qtype_exhibit', 'watermark') !== '0';
    }

    /**
     * Whether the signed-in person gets a watermark. The site and the quiz can both turn it off, whatever the exhibit says.
     *
     * @param context $context
     * @param int $usageid
     * @return bool
     */
    public static function needed(context $context, int $usageid): bool {
        if (!self::allowed()) {
            return false;
        }
        if (class_exists('\quizaccess_case\local\settings_store') && !\quizaccess_case\local\settings_store::watermark($usageid)) {
            return false;
        }
        return has_capability('qtype/exhibit:viewwatermark', $context) &&
            !(get_capability_info('quizaccess/case:bypasswatermark') &&
                has_capability('quizaccess/case:bypasswatermark', $context));
    }

    /**
     * Lines of the watermark.
     *
     * @param int $usageid
     * @return array{person: string, trace: string}
     */
    public static function lines(int $usageid): array {
        global $DB, $USER;
        $attemptid = $DB->get_field('quiz_attempts', 'id', ['uniqueid' => $usageid]);
        $time = \core\di::get(\core\clock::class)->time();
        return [
            'person' => shorten_text(fullname($USER), 60, true) . ' | ' . $USER->id,
            'trace' => implode(' | ', [
                $attemptid ? get_string('wmattempt', 'qtype_exhibit', $attemptid) : get_string('preview'),
                getremoteaddr(),
                gmdate('Y-m-d H:i', $time) . ' UTC',
            ]),
        ];
    }
}
