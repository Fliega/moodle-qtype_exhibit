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

use core_text;

/**
 * Reads tables that authors paste from a spreadsheet or write by hand.
 *
 * The first line holds the headings. Cells are separated by tabs, vertical bars, semicolons or commas, whichever the
 * first line uses. A JSON list of lists works as well. A cell ending in [H] or [L] is marked as too high or too low.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grid {
    /** Most rows. */
    public const MAX_ROWS = 500;
    /** Most columns. */
    public const MAX_COLUMNS = 30;

    /**
     * Reads a table.
     *
     * @param string $text
     * @return array{head: string[], rows: array}
     */
    public static function parse(string $text): array {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return ['head' => [], 'rows' => []];
        }
        $lines = $text[0] === '[' ? self::from_json($text) : null;
        if ($lines === null) {
            $lines = self::from_text($text);
        }
        $lines = array_slice($lines, 0, self::MAX_ROWS + 1);
        $width = min(self::MAX_COLUMNS, max(array_map('count', $lines) ?: [0]));
        $lines = array_map(static fn($line) => array_slice(array_pad($line, $width, ''), 0, $width), $lines);
        $head = array_shift($lines) ?? [];
        return ['head' => $head, 'rows' => $lines];
    }

    /**
     * Reads a JSON list of lists.
     *
     * @param string $text
     * @return array|null Null when the text is something else
     */
    private static function from_json(string $text): ?array {
        $data = json_decode($text, true, 4);
        if (!is_array($data) || !$data) {
            return null;
        }
        $lines = [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                return null;
            }
            $lines[] = array_map(static fn($cell) => is_scalar($cell) ? trim((string) $cell) : '', array_values($row));
        }
        return $lines;
    }

    /**
     * Reads separated lines.
     *
     * @param string $text
     * @return array
     */
    private static function from_text(string $text): array {
        $first = strtok($text, "\n");
        $separator = ',';
        foreach (["\t", '|', ';'] as $candidate) {
            if (strpos($first, $candidate) !== false) {
                $separator = $candidate;
                break;
            }
        }
        $lines = [];
        foreach (explode("\n", $text) as $line) {
            if (trim($line) === '') {
                continue;
            }
            if ($separator === '|') {
                // Lines copied from Markdown start and end with a bar and may hold a line of dashes.
                $line = trim(trim($line), '|');
                if (preg_match('/^[\s|:-]+$/', $line)) {
                    continue;
                }
            }
            $lines[] = array_map(static fn($cell) => trim((string) $cell), str_getcsv($line, $separator, '"', ''));
        }
        return $lines;
    }

    /**
     * Splits the mark for high or low from a cell.
     *
     * @param string $cell
     * @return array{0: string, 1: string} Text and 'high', 'low' or ''
     */
    public static function flag(string $cell): array {
        if (preg_match('/^(.*?)\s*\[(H|HH|high|L|LL|low)\]$/isu', $cell, $match)) {
            return [$match[1], core_text::strtolower($match[2])[0] === 'h' ? 'high' : 'low'];
        }
        return [$cell, ''];
    }

    /**
     * Name of a row for links, made from its first cell.
     *
     * @param string $text
     * @return string
     */
    public static function anchor(string $text): string {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', core_text::strtolower($text)), '-');
    }
}
