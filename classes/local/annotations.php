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
 * Reads what a learner has stored with an exhibit. Everything here comes from a browser and is checked.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class annotations {
    /**
     * Highlights of a stored response.
     *
     * @param string|null $json
     * @return array List of ['t' => tab key, 'p' => page, 's' => start, 'e' => end, 'k' => kind]
     */
    public static function highlights(?string $json): array {
        $list = json_decode((string) $json, true, 5);
        $clean = [];
        foreach (is_array($list) ? array_slice($list, 0, config::MAX_HIGHLIGHTS) : [] as $entry) {
            if (!is_array($entry) || !is_string($entry['t'] ?? null) || !preg_match('/^[a-z0-9]{4,12}$/', $entry['t'])) {
                continue;
            }
            $numbers = [];
            foreach (['p', 's', 'e'] as $key) {
                $numbers[$key] = is_int($entry[$key] ?? 0) ? ($entry[$key] ?? 0) : -1;
            }
            $kind = $entry['k'] ?? '';
            if (min($numbers) < 0 || $numbers['e'] <= $numbers['s'] || !in_array($kind, ['y', 'g', 'r', 'x'], true)) {
                continue;
            }
            $clean[] = ['t' => $entry['t']] + $numbers + ['k' => $kind];
        }
        return $clean;
    }

    /**
     * Reading times of a stored response.
     *
     * @param string|null $json
     * @return array{tabs: int[], visits: int[], first: int[], active: int[]} Seconds and counts by tab key or slot
     */
    public static function dwell(?string $json): array {
        $data = json_decode((string) $json, true, 4);
        $result = [];
        $key = '/^[a-z0-9]{4,12}$/';
        $slot = '/^\d{1,4}$/';
        foreach (['tabs' => $key, 'visits' => $key, 'first' => $slot, 'active' => $slot] as $part => $pattern) {
            $result[$part] = [];
            $values = is_array($data[$part] ?? null) ? array_slice($data[$part], 0, 200, true) : [];
            foreach ($values as $name => $number) {
                if (preg_match($pattern, (string) $name) && is_numeric($number) && $number >= 0) {
                    $result[$part][$name] = (int) min($number, DAYSECS);
                }
            }
        }
        return $result;
    }
}
