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

use html_writer;
use moodle_url;
use qtype_exhibit\local\config;
use qtype_exhibit\local\grid;
use qtype_exhibit\local\tabs;
use qtype_exhibit\local\variables;
use renderer_base;
use stdClass;

/**
 * Turns one tab into HTML. Used in attempts, in the builder and in the heatmap; they differ only in the addresses of files.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tab_content {
    /** @var callable Turns a text with @@PLUGINFILE@@ into one with real addresses. */
    private $rewrite;

    /**
     * Constructor.
     *
     * @param renderer_base $output
     * @param callable $rewrite
     * @param string[] $values Values of the variables
     */
    public function __construct(
        /** @var renderer_base Renderer. */
        private renderer_base $output,
        callable $rewrite,
        /** @var string[] Values of the variables. */
        private array $values
    ) {
        $this->rewrite = $rewrite;
    }

    /**
     * HTML of a tab.
     *
     * @param stdClass $tab
     * @return string
     */
    public function render(stdClass $tab): string {
        switch ($tab->contenttype) {
            case 'datagrid':
                return $this->grid($tab);
            case 'pdf':
                return $this->pdf($tab);
            case 'media':
                return $this->media($tab);
            default:
                return $this->region($tab, 0, $this->text($tab));
        }
    }

    /**
     * Part of a tab whose text can be highlighted.
     *
     * @param stdClass $tab
     * @param int $page
     * @param string $html
     * @return string
     */
    private function region(stdClass $tab, int $page, string $html): string {
        return html_writer::div($html, 'qexh-text', ['data-qexh-text' => $tab->tabkey, 'data-page' => $page]);
    }

    /**
     * Text written by the author, treated like the text of any question.
     *
     * @param stdClass $tab
     * @return string
     */
    private function text(stdClass $tab): string {
        $text = ($this->rewrite)((string) $tab->content);
        $text = variables::fill($text, $this->values, (int) $tab->contentformat !== (int) FORMAT_PLAIN);
        return format_text($text, $tab->contentformat, ['noclean' => true, 'para' => false]);
    }

    /**
     * Address of a file.
     *
     * @param string $name
     * @return string
     */
    private function url(string $name): string {
        return ($this->rewrite)('@@PLUGINFILE@@/' . rawurlencode($name));
    }

    /**
     * A table.
     *
     * @param stdClass $tab
     * @return string
     */
    private function grid(stdClass $tab): string {
        $grid = grid::parse(variables::fill((string) $tab->content, array_map('strval', $this->values), false));
        $rows = [];
        foreach ($grid['rows'] as $row) {
            $cells = [];
            foreach ($row as $index => $cell) {
                [$text, $flag] = grid::flag($cell);
                $cells[] = ['text' => $text, 'first' => $index === 0, 'high' => $flag === 'high', 'low' => $flag === 'low'];
            }
            $rows[] = ['cells' => $cells, 'anchor' => grid::anchor($row[0] ?? '')];
        }
        return $this->region($tab, 0, $this->output->render_from_template('qtype_exhibit/tab_grid', [
            'title' => format_string($tab->title, true, ['escape' => false]),
            'head' => $grid['head'],
            'rows' => $rows,
        ]));
    }

    /**
     * A PDF file. The script draws the pages into the box.
     *
     * @param stdClass $tab
     * @return string
     */
    private function pdf(stdClass $tab): string {
        global $CFG;
        $name = tabs::files($tab)[0] ?? '';
        return $this->output->render_from_template('qtype_exhibit/tab_pdf', [
            'url' => $name === '' ? '' : $this->url($name),
            'key' => $tab->tabkey,
            'base' => (new moodle_url('/question/type/exhibit/thirdparty/pdfjs/'))->out(false),
        ]);
    }

    /**
     * Pictures, sounds and films with a caption.
     *
     * @param stdClass $tab
     * @return string
     */
    private function media(stdClass $tab): string {
        $caption = $this->text($tab);
        $alt = shorten_text(trim(html_to_text($caption, 0, false)), 250, true);
        $items = [];
        foreach (tabs::files($tab) as $name) {
            $type = explode('/', mimeinfo('type', $name))[0];
            $items[] = [
                'url' => $this->url($name),
                'image' => $type === 'image',
                'audio' => $type === 'audio',
                'video' => $type === 'video',
                'alt' => $alt !== '' ? $alt : format_string($tab->title, true, ['escape' => false]),
            ];
        }
        return $this->output->render_from_template('qtype_exhibit/tab_media', [
            'items' => $items,
            'caption' => $alt === '' ? '' : $this->region($tab, 0, $caption),
        ]);
    }

    /**
     * Icon of a kind of tab.
     *
     * @param string $type
     * @return string
     */
    public static function icon(string $type): string {
        return config::ICONS[$type] ?? config::ICONS['html'];
    }
}
