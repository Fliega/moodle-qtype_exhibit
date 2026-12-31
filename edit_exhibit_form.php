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
 * Editing form of exhibits.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_exhibit\check\tandem_status;
use qtype_exhibit\local\config;
use qtype_exhibit\local\starters;
use qtype_exhibit\local\tabs;
use qtype_exhibit\local\variables;
use qtype_exhibit\output\tab_content;
use qtype_exhibit\output\watermark;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/repository/lib.php');
require_once($CFG->dirroot . '/question/type/exhibit/questiontype.php');

/**
 * The form shows a name and the builder. Everything else has a sensible default and waits in one closed section.
 *
 * The builder (amd/src/builder.js) keeps the tabs in the hidden field "tabsdata". There is one editor for all text tabs and one
 * draft area, "files", for the files of all tabs.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_exhibit_edit_form extends question_edit_form {
    /**
     * Adds the builder and the options.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_inner($mform) {
        global $OUTPUT, $PAGE;
        // Nothing here has a mark or an answer. The question text is made from the titles of the tabs.
        foreach (['questiontext', 'generalfeedback'] as $name) {
            if ($mform->elementExists($name)) {
                $mform->removeElement($name);
            }
            $mform->addElement('hidden', $name . '[text]', '');
            $mform->setType($name . '[text]', PARAM_RAW);
            $mform->addElement('hidden', $name . '[format]', FORMAT_HTML);
            $mform->setType($name . '[format]', PARAM_INT);
            $mform->addElement('hidden', $name . '[itemid]', 0);
            $mform->setType($name . '[itemid]', PARAM_INT);
        }
        $mform->removeElement('defaultmark');
        $mform->addElement('hidden', 'defaultmark', 0);
        $mform->setType('defaultmark', PARAM_RAW);
        $mform->addElement('hidden', 'tabsdata', '[]');
        $mform->setType('tabsdata', PARAM_RAW);
        $mform->addElement('hidden', 'variables', '[]');
        $mform->setType('variables', PARAM_RAW);

        $mform->addElement('html', $OUTPUT->render_from_template('qtype_exhibit/builder', $this->builder()));
        $mform->addElement('editor', 'tabeditor', get_string('tabtext', 'qtype_exhibit'), ['rows' => 16], $this->text_options());
        $mform->setType('tabeditor', PARAM_RAW);

        $mform->addElement('header', 'moreoptions', get_string('moreoptions', 'qtype_exhibit'));
        $mform->setExpanded('moreoptions', false);
        foreach (['category', 'status', 'idnumber'] as $name) {
            if ($mform->elementExists($name)) {
                $mform->addElement($mform->removeElement($name, false));
            }
        }
        $tools = [];
        foreach (config::TOOLS as $tool) {
            $tools[] = $mform->createElement('advcheckbox', $tool, '', get_string("tool_$tool", 'qtype_exhibit'));
        }
        $mform->addGroup($tools, 'microtools', get_string('tools', 'qtype_exhibit'), ' ');
        foreach (['highlighter' => 1, 'scratchpad' => 1, 'watermark' => 1, 'clipboardfence' => 0] as $name => $default) {
            $off = $name === 'watermark' && !watermark::allowed();
            $label = get_string($off ? 'watermark_off' : "{$name}_label", 'qtype_exhibit');
            $mform->addElement('advcheckbox', $name, get_string($name, 'qtype_exhibit'), $label);
            $mform->setDefault($name, $this->get_default_value($name, $default));
        }
        $mform->addElement('select', 'delivery', get_string('delivery', 'qtype_exhibit'), config::deliveries());
        $mform->setDefault('delivery', get_config('qtype_exhibit', 'delivery') ?: config::DELIVERY_SECURE);
        $mform->addHelpButton('delivery', 'delivery', 'qtype_exhibit');
        $mform->addElement('static', 'variablebox', get_string('variables', 'qtype_exhibit'), html_writer::div(
            html_writer::tag('p', get_string('variables_intro', 'qtype_exhibit'), ['class' => 'mb-2']),
            '',
            ['data-region' => 'qexh-variables']
        ));
        $mform->addHelpButton('variablebox', 'variables', 'qtype_exhibit');
        $mform->addElement('text', 'variants', get_string('variants', 'qtype_exhibit'), ['size' => 5]);
        $mform->setType('variants', PARAM_INT);
        $mform->setDefault('variants', 20);
        $mform->addHelpButton('variants', 'variants', 'qtype_exhibit');
        $mform->addElement('text', 'variantgroup', get_string('variantgroup', 'qtype_exhibit'), ['size' => 30, 'maxlength' => 255]);
        $mform->setType('variantgroup', PARAM_TEXT);
        $mform->addHelpButton('variantgroup', 'variantgroup', 'qtype_exhibit');
        $mform->addElement(
            'filemanager',
            'files',
            get_string('allfiles', 'qtype_exhibit'),
            null,
            qtype_exhibit::file_options()
        );
        $PAGE->requires->js_call_amd('qtype_exhibit/builder', 'init');
    }

    /**
     * Options of the editor.
     *
     * @return array
     */
    private function text_options(): array {
        return ['maxfiles' => 200, 'subdirs' => 0, 'context' => $this->context, 'noclean' => true, 'autosave' => false];
    }

    /**
     * Data for the builder.
     *
     * @return array
     */
    private function builder(): array {
        global $CFG, $USER;
        $upload = 0;
        foreach (repository::get_instances(['type' => 'upload', 'currentcontext' => $this->context]) as $repository) {
            $upload = (int) $repository->id;
        }
        $problem = tandem_status::problem();
        $types = [];
        foreach (config::TYPES as $type) {
            $types[] = ['type' => $type, 'icon' => tab_content::icon($type), 'name' => get_string("type_$type", 'qtype_exhibit')];
        }
        return [
            'config' => json_encode([
                'context' => (int) $this->context->id,
                'upload' => $upload,
                'maxtabs' => config::MAX_TABS,
                'maxvariables' => variables::MAX,
                'maxbytes' => (int) get_user_max_upload_file_size($this->context),
                'icons' => config::ICONS,
                'drafts' => "$CFG->wwwroot/draftfile.php/" . context_user::instance($USER->id)->id . '/user/draft/',
                'starters' => starters::tabs(),
            ]),
            'banner' => $problem === null ? '' : get_string("checktandem_$problem", 'qtype_exhibit'),
            'starters' => starters::cards(),
            'types' => $types,
        ];
    }

    /**
     * Fills the form. The core method reads the fields for the question text and the feedback, which this form does not have,
     * unless there is some text already.
     *
     * @param stdClass $question
     */
    public function set_data($question) {
        $question->questiontext = !empty($question->questiontext) ? $question->questiontext : '-';
        $question->generalfeedback = !empty($question->generalfeedback) ? $question->generalfeedback : '-';
        parent::set_data($question);
    }

    /**
     * Prepares a stored exhibit for the builder.
     *
     * @param stdClass $question
     * @return stdClass
     */
    protected function data_preprocessing($question) {
        global $USER;
        $question = parent::data_preprocessing($question);
        $draftid = file_get_submitted_draft_itemid('files');
        $contextid = empty($question->contextid) ? $this->context->id : $question->contextid;
        file_prepare_draft_area(
            $draftid,
            $contextid,
            'qtype_exhibit',
            'files',
            empty($question->id) ? null : (int) $question->id,
            qtype_exhibit::file_options()
        );
        $question->files = $draftid;
        $question->tabeditor = ['text' => '', 'format' => FORMAT_HTML, 'itemid' => $draftid];
        if (empty($question->options)) {
            return $question;
        }
        $list = [];
        $user = context_user::instance($USER->id);
        foreach ($question->options->tabs ?? [] as $tab) {
            $list[] = [
                'tabkey' => $tab->tabkey,
                'title' => $tab->title,
                'contenttype' => $tab->contenttype,
                'content' => file_rewrite_pluginfile_urls($tab->content, 'draftfile.php', $user->id, 'user', 'draft', $draftid),
                'contentformat' => (int) $tab->contentformat,
                'files' => tabs::files($tab),
                'unlocktype' => $tab->unlocktype,
                'unlockvalue' => (int) $tab->unlockvalue,
                'unlockhint' => (int) $tab->unlockhint,
            ];
        }
        $question->tabsdata = json_encode($list);
        foreach (['watermark', 'scratchpad', 'highlighter', 'clipboardfence', 'delivery', 'variants', 'variantgroup'] as $name) {
            $question->$name = $question->options->$name ?? null;
        }
        $question->variables = json_encode(variables::clean((string) $question->options->variables));
        $question->microtools = array_fill_keys(array_filter(explode(',', (string) $question->options->microtools)), 1);
        return $question;
    }

    /**
     * Checks the tabs and variables.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $list = json_decode($data['tabsdata'], true);
        if (!is_array($list) || !$list) {
            $errors['name'] = get_string('error_notabs', 'qtype_exhibit');
        }
        $names = [];
        foreach ((array) json_decode($data['variables'], true) as $row) {
            $row = array_map('strval', array_filter((array) $row, 'is_scalar'));
            $row += ['name' => '', 'kind' => '', 'value' => '', 'step' => ''];
            $problem = isset($names[$row['name']]) ? 'error_vartwice' : variables::problem($row);
            $names[$row['name']] = true;
            if ($problem !== null) {
                $errors['variablebox'] = get_string($problem, 'qtype_exhibit', $row['name']);
            }
        }
        if ($data['variants'] < 1 || $data['variants'] > 1000) {
            $errors['variants'] = get_string('error_variants', 'qtype_exhibit');
        }
        return $errors;
    }

    /**
     * Name of the type.
     *
     * @return string
     */
    public function qtype() {
        return 'exhibit';
    }
}
