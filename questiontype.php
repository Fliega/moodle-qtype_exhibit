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
 * Question type class of exhibits.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_exhibit\local\config;
use qtype_exhibit\local\tabs;
use qtype_exhibit\local\variables;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/bank.php');

/**
 * An exhibit: material in tabs that learners read next to the questions. It has no mark.
 *
 * All files of an exhibit lie in the file area "files" with the id of the question as item id. Which tab uses a file is
 * worked out from the tabs, see {@see tabs::uses()}.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_exhibit extends question_type {
    /** Columns of the options that a form or file may set. */
    private const SWITCHES = ['watermark' => 1, 'scratchpad' => 1, 'highlighter' => 1, 'clipboardfence' => 0];

    /**
     * Exhibits get no number and no mark.
     *
     * @return bool
     */
    public function is_real_question_type() {
        return false;
    }

    /**
     * Random questions never draw an exhibit.
     *
     * @return bool
     */
    public function is_usable_by_random() {
        return false;
    }

    /**
     * There is nothing to analyse.
     *
     * @return bool
     */
    public function can_analyse_responses() {
        return false;
    }

    /**
     * Number of questions this counts as.
     *
     * @param stdClass $question
     * @return int
     */
    public function actual_number_of_questions($question) {
        return 0;
    }

    /**
     * Files are handled by the type itself.
     *
     * @return array
     */
    public function response_file_areas() {
        return [];
    }

    /**
     * Saves the question. The titles of the tabs become the question text, so that lists and the search of the question bank
     * show what is inside.
     *
     * @param stdClass $question
     * @param stdClass $form
     * @return stdClass
     */
    public function save_question($question, $form) {
        $titles = array_column($this->submitted_tabs($form), 'title');
        $form->questiontext = ['text' => s(implode(' | ', $titles)), 'format' => FORMAT_HTML];
        $form->generalfeedback = $form->generalfeedback ?? ['text' => '', 'format' => FORMAT_HTML];
        $form->defaultmark = 0;
        $form->penalty = 0;
        $form->length = 0;
        return parent::save_question($question, $form);
    }

    /**
     * Stores the last choices of the author for the next new exhibit.
     *
     * @param stdClass $fromform
     */
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        foreach (array_keys(self::SWITCHES) as $name) {
            $this->set_default_value($name, (int) !empty($fromform->$name));
        }
    }

    /**
     * Tabs as sent by the builder or read from a file.
     *
     * @param stdClass $form
     * @return stdClass[]
     */
    private function submitted_tabs(stdClass $form): array {
        $list = $form->tabsdata ?? '[]';
        $list = is_string($list) ? json_decode($list, true) : $list;
        return tabs::clean_all(is_array($list) ? $list : []);
    }

    /**
     * Saves options, tabs and files.
     *
     * @param stdClass $question
     * @return stdClass|bool|null
     */
    public function save_question_options($question) {
        global $DB;
        $context = $question->context;
        $options = $DB->get_record('qtype_exhibit_options', ['questionid' => $question->id]) ?: new stdClass();
        $options->questionid = $question->id;
        foreach (self::SWITCHES as $name => $default) {
            $options->$name = (int) !empty($question->$name ?? $default);
        }
        $delivery = $question->delivery ?? config::DELIVERY_SECURE;
        $options->delivery = $delivery === config::DELIVERY_OFFLINE ? $delivery : config::DELIVERY_SECURE;
        $tools = $question->microtools ?? [];
        $tools = is_string($tools) ? explode(',', $tools) : array_keys(array_filter((array) $tools));
        $options->microtools = implode(',', array_intersect(config::TOOLS, $tools));
        $options->variables = json_encode(variables::clean($question->variables ?? '[]'));
        $options->variants = min(1000, max(1, (int) ($question->variants ?? 20)));
        $options->variantgroup = core_text::substr(trim((string) ($question->variantgroup ?? '')), 0, 255);
        if (empty($options->id)) {
            $DB->insert_record('qtype_exhibit_options', $options);
        } else {
            $DB->update_record('qtype_exhibit_options', $options);
        }

        $draftid = (int) ($question->files ?? 0);
        $list = $this->submitted_tabs($question);
        $DB->delete_records('qtype_exhibit_tabs', ['questionid' => $question->id]);
        foreach ($list as $tab) {
            $tab->questionid = $question->id;
            if ($draftid) {
                $tab->content = file_rewrite_urls_to_pluginfile($tab->content, $draftid);
            }
            $DB->insert_record('qtype_exhibit_tabs', $tab);
        }
        if ($draftid) {
            file_save_draft_area_files($draftid, $context->id, 'qtype_exhibit', 'files', $question->id, self::file_options());
        }
        $this->remove_unused_files($context->id, (int) $question->id, $list);
        return null;
    }

    /**
     * Options of the file area.
     *
     * @return array
     */
    public static function file_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 200,
            'accepted_types' => array_merge(config::accepted_types('pdf'), config::accepted_types('media')),
        ];
    }

    /**
     * Deletes files that no tab uses any more.
     *
     * @param int $contextid
     * @param int $questionid
     * @param stdClass[] $list
     */
    private function remove_unused_files(int $contextid, int $questionid, array $list): void {
        foreach (get_file_storage()->get_area_files($contextid, 'qtype_exhibit', 'files', $questionid, 'id', false) as $file) {
            foreach ($list as $tab) {
                if (tabs::uses($tab, ltrim($file->get_filepath() . $file->get_filename(), '/'))) {
                    continue 2;
                }
            }
            $file->delete();
        }
    }

    /**
     * Loads options and tabs.
     *
     * @param stdClass $question
     * @return bool
     */
    public function get_question_options($question) {
        global $DB;
        parent::get_question_options($question);
        $options = $DB->get_record('qtype_exhibit_options', ['questionid' => $question->id]);
        $question->options = $options ?: (object) (self::SWITCHES + [
            'delivery' => config::DELIVERY_SECURE,
            'microtools' => '',
            'variables' => '[]',
            'variants' => 20,
            'variantgroup' => '',
        ]);
        $question->options->tabs = array_values(
            $DB->get_records('qtype_exhibit_tabs', ['questionid' => $question->id], 'sortorder, id')
        );
        return true;
    }

    /**
     * Fills the question used in an attempt.
     *
     * @param question_definition $question
     * @param stdClass $questiondata
     */
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $options = $questiondata->options;
        foreach (array_keys(self::SWITCHES) as $name) {
            $question->$name = !empty($options->$name);
        }
        $question->offline = $options->delivery === config::DELIVERY_OFFLINE;
        $question->microtools = array_values(array_intersect(config::TOOLS, explode(',', (string) $options->microtools)));
        $question->variables = variables::clean((string) $options->variables);
        $question->variants = max(1, (int) $options->variants);
        $question->variantgroup = (string) $options->variantgroup;
        $question->tabs = [];
        foreach ($options->tabs as $tab) {
            $tab = (object) (array) $tab;
            $question->tabs[$tab->tabkey] = $tab;
        }
    }

    /**
     * Deletes the data of a question.
     *
     * @param int $questionid
     * @param int $contextid
     */
    public function delete_question($questionid, $contextid) {
        global $DB;
        $DB->delete_records('qtype_exhibit_tabs', ['questionid' => $questionid]);
        $DB->delete_records('qtype_exhibit_options', ['questionid' => $questionid]);
        parent::delete_question($questionid, $contextid);
    }

    /**
     * Moves files to another context.
     *
     * @param int $questionid
     * @param int $oldcontextid
     * @param int $newcontextid
     */
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        get_file_storage()->move_area_files_to_new_context($oldcontextid, $newcontextid, 'qtype_exhibit', 'files', $questionid);
    }

    /**
     * Deletes files.
     *
     * @param int $questionid
     * @param int $contextid
     */
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        get_file_storage()->delete_area_files($contextid, 'qtype_exhibit', 'files', $questionid);
    }

    /**
     * Writes an exhibit to Moodle XML.
     *
     * @param stdClass $question
     * @param qformat_xml $format
     * @param mixed $extra
     * @return string
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $out = '';
        $options = $question->options;
        foreach (array_keys(self::SWITCHES) as $name) {
            $out .= "    <$name>" . (int) $options->$name . "</$name>\n";
        }
        $out .= '    <delivery>' . $format->xml_escape($options->delivery) . "</delivery>\n";
        $out .= '    <microtools>' . $format->xml_escape((string) $options->microtools) . "</microtools>\n";
        $out .= '    <variants>' . (int) $options->variants . "</variants>\n";
        $out .= '    <variantgroup>' . $format->writetext((string) $options->variantgroup, 0, true) . "</variantgroup>\n";
        $out .= '    <variables>' . $format->writetext((string) $options->variables, 0, true) . "</variables>\n";
        foreach ($options->tabs as $tab) {
            $out .= '    <tab key="' . s($tab->tabkey) . '" type="' . s($tab->contenttype) . '" ' .
                $format->format($tab->contentformat) . ">\n";
            $out .= '      <title>' . $format->writetext($tab->title, 0, true) . "</title>\n";
            $out .= $format->writetext((string) $tab->content, 3, false);
            $out .= '      <tabfiles>' . $format->writetext((string) $tab->files, 0, true) . "</tabfiles>\n";
            $out .= '      <unlock type="' . s($tab->unlocktype) . '" value="' . (int) $tab->unlockvalue .
                '" hint="' . (int) $tab->unlockhint . "\"/>\n";
            $out .= "    </tab>\n";
        }
        $files = get_file_storage()->get_area_files($question->contextid, 'qtype_exhibit', 'files', $question->id, 'id', false);
        return $out . '    <exhibitfiles>' . $format->write_files($files) . "</exhibitfiles>\n";
    }

    /**
     * Reads an exhibit from Moodle XML.
     *
     * @param array $data
     * @param stdClass $question
     * @param qformat_xml $format
     * @param mixed $extra
     * @return stdClass|false
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== 'exhibit') {
            return false;
        }
        $qo = $format->import_headers($data);
        $qo->qtype = 'exhibit';
        // The format counts every question as one. An exhibit has no number.
        $qo->length = 0;
        foreach (self::SWITCHES as $name => $default) {
            $qo->$name = (int) $format->getpath($data, ['#', $name, 0, '#'], $default);
        }
        $qo->delivery = $format->getpath($data, ['#', 'delivery', 0, '#'], config::DELIVERY_SECURE);
        $qo->microtools = (string) $format->getpath($data, ['#', 'microtools', 0, '#'], '');
        $qo->variants = (int) $format->getpath($data, ['#', 'variants', 0, '#'], 20);
        $qo->variantgroup = (string) $format->getpath($data, ['#', 'variantgroup', 0, '#', 'text', 0, '#'], '', true);
        $qo->variables = (string) $format->getpath($data, ['#', 'variables', 0, '#', 'text', 0, '#'], '[]', true);
        $qo->tabsdata = [];
        foreach ($format->getpath($data, ['#', 'tab'], []) as $tab) {
            $unlock = $format->getpath($tab, ['#', 'unlock', 0, '@'], []);
            $qo->tabsdata[] = [
                'tabkey' => $format->getpath($tab, ['@', 'key'], ''),
                'contenttype' => $format->getpath($tab, ['@', 'type'], 'html'),
                'contentformat' => $format->trans_format($format->getpath($tab, ['@', 'format'], 'html')),
                'title' => $format->getpath($tab, ['#', 'title', 0, '#', 'text', 0, '#'], '', true),
                'content' => $format->getpath($tab, ['#', 'text', 0, '#'], '', true),
                'files' => $format->getpath($tab, ['#', 'tabfiles', 0, '#', 'text', 0, '#'], '[]', true),
                'unlocktype' => $unlock['type'] ?? 'immediate',
                'unlockvalue' => $unlock['value'] ?? 0,
                'unlockhint' => (int) ($unlock['hint'] ?? 1),
            ];
        }
        $qo->files = $format->import_files_as_draft($format->getpath($data, ['#', 'exhibitfiles', 0, '#', 'file'], []));
        return $qo;
    }
}
