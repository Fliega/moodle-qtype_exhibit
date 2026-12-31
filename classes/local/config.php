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

namespace qtype_exhibit\local;

/**
 * Fixed values and limits of exhibits.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config {
    /** Most tabs in one exhibit. */
    public const MAX_TABS = 12;
    /** Most highlights kept for one exhibit. */
    public const MAX_HIGHLIGHTS = 500;
    /** Longest notes in characters. */
    public const MAX_NOTES = 20000;
    /** Largest size in bytes of what a browser sends for an exhibit. An exhibit never sends more by itself. */
    public const MAX_BYTES = ['highlights' => 65536, 'scratchpad' => 4 * self::MAX_NOTES, 'unlocked' => 512, 'dwell' => 65536];
    /** Locked tabs reach the browser only when they open. */
    public const DELIVERY_SECURE = 'secure';
    /** Locked tabs are part of the page, so that they also open without a connection. */
    public const DELIVERY_OFFLINE = 'offline';
    /** Kinds of tabs. */
    public const TYPES = ['html', 'pdf', 'datagrid', 'media'];
    /** Conditions for opening a tab. */
    public const UNLOCKS = ['immediate', 'timer', 'answered'];
    /** Tools a teacher can offer. */
    public const TOOLS = ['calculator', 'ranges', 'tts'];
    /** Icons of the kinds of tabs. */
    public const ICONS = ['html' => 'fa-file-lines', 'pdf' => 'fa-file-pdf', 'datagrid' => 'fa-table', 'media' => 'fa-image'];

    /**
     * Names of the ways a locked tab reaches the browser.
     *
     * @return string[]
     */
    public static function deliveries(): array {
        return [
            self::DELIVERY_SECURE => get_string('delivery_secure', 'qtype_exhibit'),
            self::DELIVERY_OFFLINE => get_string('delivery_offline', 'qtype_exhibit'),
        ];
    }

    /**
     * File types for a kind of tab.
     *
     * @param string $type
     * @return string[]
     */
    public static function accepted_types(string $type): array {
        return $type === 'pdf' ? ['.pdf'] : ['web_image', 'web_audio', 'web_video'];
    }

    /**
     * Reference ranges offered after the installation. Common adult values in conventional units.
     *
     * @return string
     */
    public static function default_ranges(): string {
        return implode("\n", [
            'Test | Reference range | Unit',
            'Sodium | 135-145 | mmol/L',
            'Potassium | 3.5-5.0 | mmol/L',
            'Chloride | 98-106 | mmol/L',
            'Bicarbonate | 22-28 | mmol/L',
            'Creatinine | 0.6-1.2 | mg/dL',
            'Urea nitrogen (BUN) | 7-20 | mg/dL',
            'Glucose, fasting | 70-99 | mg/dL',
            'Calcium, total | 8.5-10.5 | mg/dL',
            'Haemoglobin, women | 12.0-15.5 | g/dL',
            'Haemoglobin, men | 13.5-17.5 | g/dL',
            'White blood cells | 4.5-11.0 | x10^9/L',
            'Platelets | 150-450 | x10^9/L',
            'INR | 0.8-1.1 | ',
            'pH, arterial | 7.35-7.45 | ',
            'PaCO2 | 35-45 | mmHg',
            'PaO2 | 80-100 | mmHg',
        ]);
    }
}
