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

namespace qtype_exhibit\external;

use context;
use context_module;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_quiz\quiz_attempt;
use moodle_exception;
use qtype_exhibit\local\reveal;
use qtype_exhibit\output\fragment;
use question_attempt;
use question_engine;
use question_usage_by_activity;

/**
 * Hands out the content of a tab that was closed when the page was opened.
 *
 * Only the owner of a running attempt gets it, and only when the server finds the tab open.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class open_tab extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'usageid' => new external_value(PARAM_INT, 'Question usage'),
            'slot' => new external_value(PARAM_INT, 'Slot of the exhibit'),
            'tabkey' => new external_value(PARAM_ALPHANUM, 'Key of the tab'),
        ]);
    }

    /**
     * Returns the tab or the time still to wait.
     *
     * @param int $usageid
     * @param int $slot
     * @param string $tabkey
     * @return array
     */
    public static function execute(int $usageid, int $slot, string $tabkey): array {
        global $PAGE;
        ['usageid' => $usageid, 'slot' => $slot, 'tabkey' => $tabkey] = self::validate_parameters(
            self::execute_parameters(),
            ['usageid' => $usageid, 'slot' => $slot, 'tabkey' => $tabkey]
        );
        $qa = self::question_attempt($usageid, $slot);
        $question = $qa->get_question();
        $tab = $question instanceof \qtype_exhibit_question ? ($question->tabs[$tabkey] ?? null) : null;
        if (!$tab) {
            throw new moodle_exception('error_notab', 'qtype_exhibit');
        }
        if (!reveal::readable($qa)) {
            throw new moodle_exception('error_noattempt', 'qtype_exhibit');
        }
        $state = reveal::state($tab, $qa);
        if (!$state['open']) {
            return ['open' => false, 'wait' => $state['wait'], 'html' => '', 'js' => ''];
        }
        return ['open' => true, 'wait' => 0] + fragment::collect(
            static fn(): string => $PAGE->get_renderer('qtype_exhibit')->content($qa)->render($tab)
        );
    }

    /**
     * Loads the exhibit after checking that it belongs to a running attempt of the signed-in person.
     *
     * @param int $usageid
     * @param int $slot
     * @return question_attempt
     */
    private static function question_attempt(int $usageid, int $slot): question_attempt {
        global $CFG, $DB, $USER;
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $usage = $DB->get_record('question_usages', ['id' => $usageid], 'id, contextid, component');
        if ($usage && $usage->component === 'mod_quiz') {
            $attempt = quiz_attempt::create_from_usage_id($usageid);
            self::validate_context(context_module::instance($attempt->get_cmid()));
            if (!$attempt->is_own_attempt() || $attempt->get_state() !== quiz_attempt::IN_PROGRESS) {
                throw new moodle_exception('error_noattempt', 'qtype_exhibit');
            }
            if (!$attempt->is_preview_user()) {
                $attempt->require_capability('mod/quiz:attempt');
                $manager = $attempt->get_access_manager(time());
                if ($manager->prevent_access() || $manager->is_preflight_check_required($attempt->get_attemptid())) {
                    throw new moodle_exception('error_noattempt', 'qtype_exhibit');
                }
            }
            return self::exhibit($attempt->get_question_usage(), $slot);
        }
        // Previews from the question bank belong to the context of the person who started them.
        $context = $usage ? context::instance_by_id($usage->contextid) : null;
        if (!$context || $context->contextlevel != CONTEXT_USER || (int) $context->instanceid !== (int) $USER->id) {
            throw new moodle_exception('error_noattempt', 'qtype_exhibit');
        }
        self::validate_context($context);
        return self::exhibit(question_engine::load_questions_usage_by_activity($usageid), $slot);
    }

    /**
     * Question of a slot. The question engine answers a wrong number with a message for programmers.
     *
     * @param question_usage_by_activity $usage
     * @param int $slot
     * @return question_attempt
     */
    private static function exhibit(question_usage_by_activity $usage, int $slot): question_attempt {
        if (!in_array($slot, $usage->get_slots())) {
            throw new moodle_exception('error_notab', 'qtype_exhibit');
        }
        return $usage->get_question_attempt($slot);
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'open' => new external_value(PARAM_BOOL, 'Whether the tab is open'),
            'wait' => new external_value(PARAM_INT, 'Seconds to wait'),
            'html' => new external_value(PARAM_RAW, 'Content'),
            'js' => new external_value(PARAM_RAW, 'Scripts of the content'),
        ]);
    }
}
