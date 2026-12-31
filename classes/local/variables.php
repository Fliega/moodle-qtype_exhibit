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
 * Values that differ from attempt to attempt, written as {{name}} in the texts.
 *
 * A definition is a list of entries with name, kind, value and step:
 * - range: value "118..126", step 1 or 0.5 and so on
 * - list: value "a; b; c", the entry follows the number of the variant, so it stays in line with STACK or calculated
 *   questions that have the same variant group and the same number of variants
 * - question: value "1 w" reads the wildcard {w} of the calculated question one place after the exhibit
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class variables {
    /** Kinds of variables. */
    public const KINDS = ['range', 'list', 'question'];
    /** Most variables in one exhibit. */
    public const MAX = 30;
    /** Most different values of a range. */
    private const MAX_STEPS = 100000;

    /**
     * Cleans definitions from a form, a file or the database. Entries that make no sense are left out.
     *
     * @param mixed $data JSON text or list
     * @return array
     */
    public static function clean($data): array {
        $list = is_string($data) ? json_decode($data, true) : $data;
        $clean = [];
        foreach (is_array($list) ? $list : [] as $entry) {
            $entry = (array) $entry;
            $row = [];
            foreach (['name', 'kind', 'value', 'step'] as $key) {
                $row[$key] = is_scalar($entry[$key] ?? null) ? trim((string) $entry[$key]) : '';
            }
            if (self::problem($row) === null && !isset($clean[$row['name']])) {
                $clean[$row['name']] = $row;
            }
        }
        return array_values(array_slice($clean, 0, self::MAX));
    }

    /**
     * Says what is wrong with an entry.
     *
     * @param array $row
     * @return string|null Key of a text, null when the entry is fine
     */
    public static function problem(array $row): ?string {
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $row['name'])) {
            return 'error_varname';
        }
        switch ($row['kind']) {
            case 'range':
                return self::range($row) === null ? 'error_varrange' : null;
            case 'list':
                $items = self::items($row['value']);
                foreach ($items as $item) {
                    // The values are put into finished pages, also into attributes, so nothing with a meaning in HTML.
                    if (!preg_match('/^[\p{L}\p{N} .,:%\/()+*°µ²³_-]{1,80}$/u', $item)) {
                        return 'error_varlist';
                    }
                }
                return $items ? null : 'error_varlist';
            case 'question':
                return preg_match('/^[+-]?[1-9]\d?\s+[A-Za-z]\w{0,39}$/', $row['value']) ? null : 'error_varquestion';
            default:
                return 'error_varname';
        }
    }

    /**
     * Entries of a list.
     *
     * @param string $value
     * @return string[]
     */
    private static function items(string $value): array {
        return array_values(array_filter(array_map('trim', explode(';', $value)), static fn($item) => $item !== ''));
    }

    /**
     * Start, step, number of values and decimals of a range.
     *
     * @param array $row
     * @return array|null
     */
    private static function range(array $row): ?array {
        $number = '-?\d{1,9}(?:\.\d{1,6})?';
        if (!preg_match('/^(' . $number . ')\s*\.\.\s*(' . $number . ')$/', $row['value'], $match)) {
            return null;
        }
        $step = $row['step'] === '' ? '1' : $row['step'];
        if (!preg_match('/^\d{1,9}(?:\.\d{1,6})?$/', $step) || (float) $step <= 0) {
            return null;
        }
        // The tolerance keeps 0.1 .. 0.3 with a step of 0.1 at three values.
        $count = (int) floor(((float) $match[2] - (float) $match[1]) / (float) $step + 1e-6) + 1;
        if ($count < 1 || $count > self::MAX_STEPS) {
            return null;
        }
        $decimals = max(array_map(static fn($text) => strlen(explode('.', $text)[1] ?? ''), [$match[1], $step]));
        return ['from' => (float) $match[1], 'step' => (float) $step, 'count' => $count, 'decimals' => $decimals];
    }

    /**
     * Works out the values of a variant. The same variant always gives the same values, also on another site.
     *
     * @param array $definitions
     * @param int $variant Counted from 1
     * @param string $group
     * @return string[] By name; variables that come from another question are missing
     */
    public static function generate(array $definitions, int $variant, string $group = ''): array {
        $values = [];
        foreach ($definitions as $row) {
            if ($row['kind'] === 'list') {
                $items = self::items($row['value']);
                $values[$row['name']] = $items[(max(1, $variant) - 1) % count($items)];
            } else if ($row['kind'] === 'range') {
                $range = self::range($row);
                $number = hexdec(substr(hash('sha256', $group . '|' . $row['name'] . '|' . $variant), 0, 12));
                $value = $range['from'] + ($number % $range['count']) * $range['step'];
                $values[$row['name']] = number_format($value, $range['decimals'], '.', '');
            }
        }
        return $values;
    }

    /**
     * Puts values into a text. Inside of tags and formulas only the value is written, elsewhere it gets an element of its
     * own, which counts as one character for highlights. So highlights of people with different values can be compared.
     *
     * @param string $text
     * @param string[] $values
     * @param bool $wrap
     * @return string
     */
    public static function fill(string $text, array $values, bool $wrap = true): string {
        if (!$values || strpos($text, '{{') === false) {
            return $text;
        }
        $token = '\{\{\s*([a-z][a-z0-9_]*)\s*\}\}';
        $plain = static fn(string $part): string => preg_replace_callback(
            '/' . $token . '/',
            static fn($match) => isset($values[$match[1]]) ? s($values[$match[1]]) : $match[0],
            $part
        );
        if (!$wrap) {
            return $plain($text);
        }
        $formula = '\\\\\((?:[^\\\\]|\\\\[^)])*+\\\\\)|\\\\\[(?:[^\\\\]|\\\\[^\]])*+\\\\\]|\$\$[^$]*+\$\$';
        $result = preg_replace_callback(
            '/' . $formula . '|<[^>]*+>|' . $token . '/',
            static function ($match) use ($values, $plain) {
                if (!isset($match[1])) {
                    return $plain($match[0]);
                }
                return isset($values[$match[1]])
                    ? '<span class="qexh-var" data-qexh-atom="1">' . s($values[$match[1]]) . '</span>' : $match[0];
            },
            $text
        );
        return $result ?? $plain($text);
    }
}
