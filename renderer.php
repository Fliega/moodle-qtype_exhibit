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
 * Output of exhibits.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_exhibit\local\annotations;
use qtype_exhibit\local\config;
use qtype_exhibit\local\grid;
use qtype_exhibit\local\reveal;
use qtype_exhibit\local\tabs;
use qtype_exhibit\output\tab_content;
use qtype_exhibit\output\watermark;

/**
 * Renders an exhibit in an attempt or a review.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_exhibit_renderer extends qtype_renderer {
    /**
     * The exhibit with its tabs, tools and the fields that store the work of the learner.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $id = 'qexh-' . $qa->get_usage_id() . '-' . $qa->get_slot();
        $readonly = (bool) $options->readonly;
        $tabs = $this->tabs($qa, $question, $id);
        $context = $options->context ?? context::instance_by_id($question->contextid);
        $data = [
            'id' => $id,
            'readonly' => $readonly,
            'tabs' => $tabs,
            'hastabs' => (bool) $tabs,
            'single' => count($tabs) === 1,
            'highlighter' => $question->highlighter,
            'scratchpad' => $question->scratchpad,
            'notes' => (string) $qa->get_last_qt_var('scratchpad'),
            'maxnotes' => config::MAX_NOTES,
            'notesname' => $readonly ? '' : $qa->get_qt_field_name('scratchpad'),
            'watermark' => $question->watermark && watermark::needed($context, (int) $qa->get_usage_id())
                ? watermark::lines((int) $qa->get_usage_id()) + ['id' => $id] : false,
            'fields' => $this->fields($qa, $readonly),
            'calculator' => in_array('calculator', $question->microtools, true),
            'ranges' => in_array('ranges', $question->microtools, true)
                ? grid::parse((string) get_config('qtype_exhibit', 'labranges')) : false,
            'tts' => in_array('tts', $question->microtools, true),
        ];
        $this->page->requires->js_call_amd('qtype_exhibit/exhibit_tabs', 'init', [$id, [
            'usage' => (int) $qa->get_usage_id(),
            'slot' => (int) $qa->get_slot(),
            'readonly' => $readonly,
            'fence' => $question->clipboardfence && !$readonly,
            'offline' => (bool) $question->offline,
            'max' => config::MAX_HIGHLIGHTS,
        ]]);
        return $this->render_from_template('qtype_exhibit/exhibit_container', $data);
    }

    /**
     * Tabs with their content, or with the reason why they are closed.
     *
     * @param question_attempt $qa
     * @param qtype_exhibit_question $question
     * @param string $id
     * @return array
     */
    private function tabs(question_attempt $qa, qtype_exhibit_question $question, string $id): array {
        $content = $this->content($qa);
        $active = (string) $qa->get_last_qt_var('activetab');
        $tabs = [];
        foreach ($question->tabs as $key => $tab) {
            $state = reveal::state($tab, $qa);
            // The content of a closed tab never leaves the server, unless the author has asked for it.
            $send = $state['open'] || $question->offline;
            $tabs[$key] = [
                'id' => $id,
                'key' => $key,
                'title' => tabs::title($tab, context::instance_by_id($question->contextid)),
                'icon' => tab_content::icon($tab->contenttype),
                'locked' => !$state['open'],
                'wait' => $state['wait'],
                'number' => $state['number'],
                'answer' => !$state['open'] && $tab->unlocktype === 'answered' && $tab->unlockhint,
                'quiet' => !$tab->unlockhint,
                'locktext' => $state['open'] ? '' : $this->lock_text($tab, $state),
                'html' => $send ? $content->render($tab) : '',
                'active' => false,
            ];
        }
        if ($tabs) {
            $active = isset($tabs[$active]) ? $active : array_key_first($tabs);
            $tabs[$active]['active'] = true;
        }
        return array_values($tabs);
    }

    /**
     * Why a tab is closed.
     *
     * @param stdClass $tab
     * @param array $state
     * @return string
     */
    private function lock_text(stdClass $tab, array $state): string {
        if (!$tab->unlockhint) {
            return get_string('locked', 'qtype_exhibit');
        }
        return $tab->unlocktype === 'timer' ? get_string('lockedtimer', 'qtype_exhibit')
            : get_string('lockedanswer', 'qtype_exhibit', $state['number']);
    }

    /**
     * Writer for the content of tabs in this attempt.
     *
     * @param question_attempt $qa
     * @return tab_content
     */
    public function content(question_attempt $qa): tab_content {
        $question = $qa->get_question();
        return new tab_content(
            $this,
            static fn(string $text): string => $qa->rewrite_pluginfile_urls($text, 'qtype_exhibit', 'files', $question->id),
            $question->values($qa)
        );
    }

    /**
     * Hidden fields. They are ordinary fields of the quiz form, so Moodle saves them like answers.
     *
     * @param question_attempt $qa
     * @param bool $readonly
     * @return array
     */
    private function fields(question_attempt $qa, bool $readonly): array {
        $fields = [];
        foreach (['seen', 'highlights', 'activetab', 'unlocked', 'dwell'] as $name) {
            $value = (string) $qa->get_last_qt_var($name);
            if ($name === 'highlights') {
                $value = json_encode(annotations::highlights($value));
            }
            $fields[] = [
                'field' => $name,
                'name' => $readonly ? '' : $qa->get_qt_field_name($name),
                'value' => $name === 'seen' ? 1 : $value,
            ];
        }
        return $fields;
    }
}
