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
 * Ready-made sets of tabs for the first minute with a new exhibit.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class starters {
    /** Sets: icon and tabs as [key of the title, type, content]. */
    private const SETS = [
        'clinical' => ['fa-stethoscope', [
            ['chart', 'html', ['complaint', 'history', 'medication', 'examination']],
            ['vitals', 'datagrid', 'vitals'],
            ['lab', 'datagrid', 'lab'],
            ['imaging', 'media', ''],
        ]],
        'document' => ['fa-scale-balanced', [
            ['document', 'pdf', ''],
            ['background', 'html', ['facts', 'question']],
        ]],
        'data' => ['fa-chart-line', [
            ['report', 'html', ['summary', 'method']],
            ['figures', 'datagrid', 'figures'],
        ]],
        'technical' => ['fa-compass-drafting', [
            ['drawing', 'media', ''],
            ['materials', 'datagrid', 'materials'],
            ['specification', 'html', ['requirements', 'conditions']],
        ]],
        'blank' => ['fa-file', [['firsttab', 'html', []]]],
    ];

    /**
     * Cards to choose from.
     *
     * @return array
     */
    public static function cards(): array {
        $cards = [];
        foreach (self::SETS as $key => [$icon]) {
            $cards[] = [
                'key' => $key,
                'icon' => $icon,
                'name' => get_string("starter_$key", 'qtype_exhibit'),
                'about' => get_string("starter_{$key}_about", 'qtype_exhibit'),
            ];
        }
        return $cards;
    }

    /**
     * Tabs of all sets.
     *
     * @return array
     */
    public static function tabs(): array {
        $result = [];
        foreach (self::SETS as $key => [, $list]) {
            foreach ($list as [$title, $type, $content]) {
                if (is_array($content)) {
                    $text = '';
                    foreach ($content as $heading) {
                        $text .= '<h4>' . s(get_string("starter_h_$heading", 'qtype_exhibit')) . '</h4><p>...</p>';
                    }
                } else {
                    $text = $content === '' ? '' : get_string("starter_grid_$content", 'qtype_exhibit');
                    $grid = grid::parse($text);
                    $text = $text === '' ? '' : json_encode(array_merge([$grid['head']], $grid['rows']));
                }
                $result[$key][] = [
                    'title' => get_string("starter_t_$title", 'qtype_exhibit'),
                    'contenttype' => $type,
                    'content' => $text,
                ];
            }
        }
        return $result;
    }
}
