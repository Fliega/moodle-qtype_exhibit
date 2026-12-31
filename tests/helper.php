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
 * Exhibits for tests.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_exhibit_test_helper extends question_test_helper {
    /**
     * Names of the exhibits.
     *
     * @return string[]
     */
    public function get_test_questions() {
        return ['case', 'plain'];
    }

    /**
     * A clinical case: text with a variable, a table that opens after 60 seconds, and a text that opens after the next question.
     *
     * @return stdClass
     */
    public function get_exhibit_question_form_data_case(): stdClass {
        $form = $this->get_exhibit_question_form_data_plain();
        $form->name = 'Case A & B';
        $form->tabsdata = json_encode([
            [
                'tabkey' => 'chart',
                'title' => 'Chart & <b>notes</b>',
                'contenttype' => 'html',
                'content' => '<p>The patient is {{age}} years old. p &lt; 0.05</p>',
            ],
            [
                'tabkey' => 'labs',
                'title' => 'Labs',
                'contenttype' => 'datagrid',
                'content' => "Test | Result\nSodium | 118 [L]",
                'unlocktype' => 'timer',
                'unlockvalue' => 60,
            ],
            [
                'tabkey' => 'secret',
                'title' => 'Outcome',
                'contenttype' => 'html',
                'content' => '<p>Hyponatraemia confirmed</p>',
                'unlocktype' => 'answered',
                'unlockvalue' => 1,
            ],
        ]);
        $form->variables = json_encode([['name' => 'age', 'kind' => 'range', 'value' => '60..90', 'step' => '1']]);
        $form->microtools = ['calculator' => 1, 'ranges' => 1, 'tts' => 0];
        return $form;
    }

    /**
     * An exhibit with one text.
     *
     * @return stdClass
     */
    public function get_exhibit_question_form_data_plain(): stdClass {
        return (object) [
            'name' => 'Lease',
            'questiontext' => ['text' => '', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML],
            'defaultmark' => 0,
            'tabsdata' => json_encode([
                ['tabkey' => 'lease', 'title' => 'Lease', 'contenttype' => 'html', 'content' => '<p>Clause one. Clause two.</p>'],
            ]),
            'variables' => '[]',
            'variants' => 20,
            'variantgroup' => '',
            'microtools' => [],
            'highlighter' => 1,
            'scratchpad' => 1,
            'watermark' => 1,
            'clipboardfence' => 0,
            'delivery' => 'secure',
            'files' => 0,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
        ];
    }
}
