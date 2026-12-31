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

use question_attempt;
use stdClass;

/**
 * Decides which tabs are open. The server decides, never the browser, unless the author chose offline delivery.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reveal {
    /** @var int Seconds between two questions of the browser whether a tab without a hint is open */
    private const POLL = 30;

    /**
     * State of one tab.
     *
     * @param stdClass $tab
     * @param question_attempt $qa
     * @return array{open: bool, wait: int, number: int} Seconds to wait, number of the question to answer
     */
    public static function state(stdClass $tab, question_attempt $qa): array {
        $state = self::exact_state($tab, $qa);
        // An author who hides the reason does not want the countdown to give it away. The page asks again now and then.
        if (!$state['open'] && !$tab->unlockhint) {
            return ['open' => false, 'wait' => $state['wait'] ? self::POLL : 0, 'number' => 0];
        }
        return $state;
    }

    /**
     * State of one tab with the real waiting time.
     *
     * @param stdClass $tab
     * @param question_attempt $qa
     * @return array
     */
    private static function exact_state(stdClass $tab, question_attempt $qa): array {
        $open = ['open' => true, 'wait' => 0, 'number' => 0];
        if ($tab->unlocktype === 'immediate' || $qa->get_state()->is_finished()) {
            return $open;
        }
        if ($tab->unlocktype === 'timer') {
            $wait = self::first_shown($qa) + (int) $tab->unlockvalue - \core\di::get(\core\clock::class)->time();
            return $wait <= 0 ? $open : ['open' => false, 'wait' => $wait, 'number' => 0];
        }
        $target = self::target((int) $qa->get_usage_id(), (int) $qa->get_slot() + (int) $tab->unlockvalue);
        // Without the other question nobody could ever open the tab, as in the preview of a single question.
        return !$target || $target['answered'] ? $open : ['open' => false, 'wait' => 0, 'number' => $target['number']];
    }

    /**
     * Whether the exhibit itself is open at this moment. The quiz can forbid going back or ahead, and the quiz rule can close
     * the page it is on.
     *
     * @param question_attempt $qa
     * @return bool
     */
    public static function readable(question_attempt $qa): bool {
        global $DB, $USER;
        // Pages close for the learner. A teacher who looks at a running attempt has passed the checks of the quiz review.
        $owner = $DB->get_field('quiz_attempts', 'userid', ['uniqueid' => $qa->get_usage_id()]);
        if ($owner && (int) $owner !== (int) $USER->id) {
            return true;
        }
        if (!self::in_sequence((int) $qa->get_usage_id(), (int) $qa->get_slot())) {
            return false;
        }
        if (!class_exists('\quizaccess_case\local\guard')) {
            return true;
        }
        $now = \core\di::get(\core\clock::class)->time();
        return \quizaccess_case\local\guard::readable((int) $qa->get_usage_id(), (int) $qa->get_slot(), $now);
    }

    /**
     * Whether a quiz with a fixed order of pages is on the page with the exhibit, or on one that still shows it.
     *
     * @param int $usageid
     * @param int $slot
     * @return bool
     */
    private static function in_sequence(int $usageid, int $slot): bool {
        global $CFG, $DB;
        $attempt = $DB->get_record_sql(
            "SELECT qa.id, qa.currentpage
               FROM {quiz_attempts} qa
               JOIN {quiz} q ON q.id = qa.quiz
              WHERE qa.uniqueid = :usage AND q.navmethod = 'sequential' AND qa.state IN ('notstarted', 'inprogress', 'overdue')",
            ['usage' => $usageid]
        );
        if (!$attempt) {
            return true;
        }
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $quizattempt = \mod_quiz\quiz_attempt::create((int) $attempt->id);
        $page = (int) $attempt->currentpage;
        return (int) $quizattempt->get_question_page($slot) === $page ||
            (class_exists('\quizaccess_case\local\workspace') &&
                \quizaccess_case\local\workspace::kept($quizattempt, $page) === $slot);
    }

    /**
     * When the learner first saw the exhibit.
     *
     * @param question_attempt $qa
     * @return int
     */
    private static function first_shown(question_attempt $qa): int {
        $time = null;
        if (class_exists('\quizaccess_case\local\progress')) {
            $time = \quizaccess_case\local\progress::first_shown((int) $qa->get_usage_id(), (int) $qa->get_slot());
        }
        if ($time === null) {
            // Newer versions of Moodle store -1 until the question is shown for the first time. The waiting time of an
            // exhibit that nobody has seen starts now. Otherwise its tabs would be open to everybody who asks early.
            $created = (int) $qa->get_step(0)->get_timecreated();
            $time = $created > 0 ? $created : \core\di::get(\core\clock::class)->time();
        }
        return $time;
    }

    /**
     * Whether a question was ever answered completely in this attempt, and its number. Autosaved answers do not count:
     * the learner has to save on purpose.
     *
     * @param int $usageid
     * @param int $slot
     * @return array{answered: bool, number: int}|null Null when there is no such question
     */
    private static function target(int $usageid, int $slot): ?array {
        global $DB;
        $params = ['usage' => $usageid, 'slot' => $slot];
        $id = $DB->get_field('question_attempts', 'id', ['questionusageid' => $usageid, 'slot' => $slot]);
        if (!$id) {
            return null;
        }
        $number = $DB->get_field_sql('SELECT SUM(q.length)
                                        FROM {question_attempts} qa
                                        JOIN {question} q ON q.id = qa.questionid
                                       WHERE qa.questionusageid = :usage AND qa.slot <= :slot', $params);
        [$insql, $inparams] = $DB->get_in_or_equal(['todo', 'invalid', 'unprocessed', 'gaveup'], SQL_PARAMS_NAMED, 'st', false);
        $answered = $DB->record_exists_select(
            'question_attempt_steps',
            "questionattemptid = :id AND sequencenumber > 0 AND state $insql",
            ['id' => $id] + $inparams
        );
        // An attempt that builds on the last one starts with the old answers. Saving them unchanged makes no new step.
        $answered = $answered || $DB->record_exists_sql(
            "SELECT 1
               FROM {question_attempt_steps} s
               JOIN {question_attempt_step_data} d ON d.attemptstepid = s.id
              WHERE s.questionattemptid = :id AND s.sequencenumber = 0 AND " . $DB->sql_like('d.name', ':own', true, true, true),
            ['id' => $id, 'own' => $DB->sql_like_escape('_') . '%']
        );
        return ['answered' => $answered, 'number' => (int) $number];
    }
}
