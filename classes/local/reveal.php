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
    /**
     * State of one tab.
     *
     * @param stdClass $tab
     * @param question_attempt $qa
     * @return array{open: bool, wait: int, number: int} Seconds to wait, number of the question to answer
     */
    public static function state(stdClass $tab, question_attempt $qa): array {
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
     * Whether the exhibit itself is open at this moment. The quiz rule can close the page it is on.
     *
     * @param question_attempt $qa
     * @return bool
     */
    public static function readable(question_attempt $qa): bool {
        if (!class_exists('\quizaccess_case\local\guard')) {
            return true;
        }
        $now = \core\di::get(\core\clock::class)->time();
        return \quizaccess_case\local\guard::readable((int) $qa->get_usage_id(), (int) $qa->get_slot(), $now);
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
        return ['answered' => $answered, 'number' => (int) $number];
    }
}
