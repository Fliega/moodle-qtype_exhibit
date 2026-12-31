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
 * Exhibit during an attempt.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_exhibit\local\config;
use qtype_exhibit\local\reveal;
use qtype_exhibit\local\tabs;
use qtype_exhibit\local\variables;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * An exhibit in an attempt.
 *
 * It uses the behaviour "deferredfeedback", whatever the quiz has chosen, because that one saves again and again and also
 * by autosave. The behaviour for descriptions saves only once, so notes written later would be lost. No mark is ever given:
 * {@see self::grade_response()} ends in the neutral state "finished".
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_exhibit_question extends question_definition implements question_automatically_gradable {
    /** @var bool Shows the name of the reader over the exhibit. */
    public $watermark = true;
    /** @var bool Offers notes. */
    public $scratchpad = true;
    /** @var bool Offers highlights. */
    public $highlighter = true;
    /** @var bool Copied text goes to the notes only. */
    public $clipboardfence = false;
    /** @var bool Locked tabs are part of the page. */
    public $offline = false;
    /** @var string[] Tools. */
    public $microtools = [];
    /** @var array Definitions of variables. */
    public $variables = [];
    /** @var int Number of variants. */
    public $variants = 20;
    /** @var string Questions with the same group get the same variant. */
    public $variantgroup = '';
    /** @var stdClass[] Tabs by key. */
    public $tabs = [];
    /** @var string[]|null Values stored when the attempt started. */
    private $values = null;

    /**
     * See the description of the class.
     *
     * @param question_attempt $qa
     * @param string $preferredbehaviour
     * @return question_behaviour
     */
    public function make_behaviour(question_attempt $qa, $preferredbehaviour) {
        return question_engine::make_behaviour('deferredfeedback', $qa, $preferredbehaviour);
    }

    /**
     * What the browser may send.
     *
     * @return array
     */
    public function get_expected_data() {
        return [
            'seen' => PARAM_BOOL,
            'highlights' => PARAM_RAW,
            'scratchpad' => PARAM_RAW,
            'activetab' => PARAM_ALPHANUM,
            'unlocked' => PARAM_TEXT,
            'dwell' => PARAM_RAW,
        ];
    }

    /**
     * There is no answer to give.
     *
     * @return array
     */
    public function get_correct_response() {
        return ['seen' => 1];
    }

    /**
     * Number of variants.
     *
     * @return int
     */
    public function get_num_variants() {
        foreach ($this->variables as $row) {
            if ($row['kind'] !== 'question') {
                return $this->variants;
            }
        }
        return 1;
    }

    /**
     * Questions with the same text here get the same variant in a quiz.
     *
     * @return string
     */
    public function get_variants_selection_seed() {
        return $this->variantgroup !== '' ? $this->variantgroup : parent::get_variants_selection_seed();
    }

    /**
     * Draws the values.
     *
     * @param question_attempt_step $step
     * @param int $variant
     */
    public function start_attempt(question_attempt_step $step, $variant) {
        $this->values = variables::generate($this->variables, (int) $variant, $this->variantgroup);
        if ($this->values) {
            $step->set_qt_var('_vars', json_encode($this->values));
        }
    }

    /**
     * Reads the values again.
     *
     * @param question_attempt_step $step
     */
    public function apply_attempt_state(question_attempt_step $step) {
        $values = json_decode((string) $step->get_qt_var('_vars'), true);
        $this->values = is_array($values) ? array_filter($values, 'is_string') : [];
    }

    /**
     * All values of this attempt, with those of calculated questions.
     *
     * @param question_attempt $qa
     * @return string[]
     */
    public function values(question_attempt $qa): array {
        global $DB;
        // Variables added in a newer version of the exhibit are missing in the attempt.
        $values = ($this->values ?? []) + variables::generate($this->variables, (int) $qa->get_variant(), $this->variantgroup);
        foreach ($this->variables as $row) {
            if ($row['kind'] !== 'question') {
                continue;
            }
            [$offset, $wildcard] = preg_split('/\s+/', $row['value']);
            $value = $DB->get_field_sql(
                "SELECT d.value
                   FROM {question_attempts} qa
                   JOIN {question_attempt_steps} s ON s.questionattemptid = qa.id AND s.sequencenumber = 0
                   JOIN {question_attempt_step_data} d ON d.attemptstepid = s.id AND d.name = :name
                  WHERE qa.questionusageid = :usage AND qa.slot = :slot",
                ['name' => '_var_' . $wildcard, 'usage' => (int) $qa->get_usage_id(), 'slot' => $qa->get_slot() + (int) $offset]
            );
            // Only numbers are taken over: the value goes into finished pages.
            $values[$row['name']] = is_numeric($value) ? format_float((float) $value, -1) : '?';
        }
        return $values;
    }

    /**
     * An exhibit that was opened is complete.
     *
     * @param array $response
     * @return bool
     */
    public function is_complete_response(array $response) {
        return !empty($response['seen']);
    }

    /**
     * Every exhibit can be finished.
     *
     * @param array $response
     * @return bool
     */
    public function is_gradable_response(array $response) {
        return true;
    }

    /**
     * Saves a step only when something has changed. Data that is too large was not made by the exhibit and is not stored.
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        foreach (config::MAX_BYTES as $name => $limit) {
            if (strlen((string) ($newresponse[$name] ?? '')) > $limit) {
                return true;
            }
        }
        foreach (array_keys($this->get_expected_data()) as $name) {
            if ((string) ($prevresponse[$name] ?? '') !== (string) ($newresponse[$name] ?? '')) {
                return false;
            }
        }
        return true;
    }

    /**
     * Text for the history of the question.
     *
     * @param array $response
     * @return string
     */
    public function summarise_response(array $response) {
        $notes = trim((string) ($response['scratchpad'] ?? ''));
        return $notes === '' ? get_string('seen', 'qtype_exhibit')
            : get_string('summarynotes', 'qtype_exhibit', shorten_text($notes, 200, true));
    }

    /**
     * Not possible for notes.
     *
     * @param string $summary
     * @return array
     */
    public function un_summarise_response(string $summary) {
        return [];
    }

    /**
     * There is nothing to classify.
     *
     * @param array $response
     * @return array
     */
    public function classify_response(array $response) {
        return [];
    }

    /**
     * Nothing can be wrong.
     *
     * @param array $response
     * @return string
     */
    public function get_validation_error(array $response) {
        return '';
    }

    /**
     * Ends without a mark.
     *
     * @param array $response
     * @return array
     */
    public function grade_response(array $response) {
        return [null, question_state::$finished];
    }

    /**
     * There are no hints.
     *
     * @param int $hintnumber
     * @param question_attempt $qa
     * @return question_hint|null
     */
    public function get_hint($hintnumber, question_attempt $qa) {
        return null;
    }

    /**
     * There is no right answer.
     *
     * @return string|null
     */
    public function get_right_answer_summary() {
        return null;
    }

    /**
     * Names of the tabs, for reports.
     *
     * @return string
     */
    public function get_question_summary() {
        return implode(' | ', array_column($this->tabs, 'title'));
    }

    /**
     * Files of a tab are served only while the tab is open, also when somebody guesses the address.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @param string $component
     * @param string $filearea
     * @param array $args
     * @param bool $forcedownload
     * @return bool
     */
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component !== 'qtype_exhibit' || $filearea !== 'files') {
            return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
        }
        if ((int) array_shift($args) !== (int) $this->id || !reveal::readable($qa)) {
            return false;
        }
        $name = implode('/', $args);
        foreach ($this->tabs as $tab) {
            if (tabs::uses($tab, $name) && ($this->offline || reveal::state($tab, $qa)['open'])) {
                return true;
            }
        }
        return false;
    }
}
