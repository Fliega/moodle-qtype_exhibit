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

namespace qtype_exhibit;

use advanced_testcase;
use context_module;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use moodle_exception;
use qtype_exhibit\external\open_tab;
use qtype_exhibit\external\preview_tab;
use qtype_exhibit\output\watermark;
use question_display_options;
use question_state;
use stdClass;

/**
 * Tests of exhibits in a quiz: what learners get to see, what is kept, and what a changed browser can reach.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qtype_exhibit_question
 * @covers \qtype_exhibit_renderer
 * @covers \qtype_exhibit\local\reveal
 * @covers \qtype_exhibit\external\open_tab
 * @covers \qtype_exhibit\external\preview_tab
 * @covers \qtype_exhibit\output\watermark
 */
final class attempt_test extends advanced_testcase {
    /** @var stdClass Learner */
    private stdClass $student;
    /** @var stdClass Quiz */
    private stdClass $quiz;
    /** @var \frozen_clock Clock */
    private $clock;

    /**
     * A quiz with an exhibit and a question, and an attempt that has just started.
     *
     * @param array $settings Settings of the exhibit
     * @return quiz_attempt
     */
    private function start(array $settings = []): quiz_attempt {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->clock = $this->mock_clock_with_frozen(time());
        // The quiz rule has an own clock for exhibits that nobody has opened yet.
        set_config('enabled', 0, 'quizaccess_case');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $this->student = $generator->create_and_enrol($course, 'student', ['lastname' => 'O\'Neil & Co']);
        // Names from an old import can hold anything.
        $DB->set_field('user', 'firstname', '<b>Ann</b>', ['id' => $this->student->id]);
        $this->student = \core_user::get_user($this->student->id);
        $this->quiz = $generator->create_module('quiz', ['course' => $course->id, 'grade' => 10]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => context_module::instance($this->quiz->cmid)->id]);
        $exhibit = $questions->create_question('exhibit', 'case', ['category' => $category->id] + $settings);
        $choice = $questions->create_question('truefalse', 'true', ['category' => $category->id]);
        quiz_add_quiz_question($exhibit->id, $this->quiz, 1, 0);
        quiz_add_quiz_question($choice->id, $this->quiz, 1, 1);
        quiz_settings::create($this->quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        $this->setUser($this->student);
        $attempt = $generator->get_plugin_generator('mod_quiz')->create_attempt($this->quiz->id, $this->student->id);
        $this->clock->set_to(time());
        return quiz_attempt::create($attempt->id);
    }

    /**
     * Hands in an attempt.
     *
     * @param quiz_attempt $attempt
     */
    private function submit(quiz_attempt $attempt): void {
        if (method_exists($attempt, 'process_submit')) {
            $attempt->process_submit(time(), false);
            quiz_attempt::create($attempt->get_attemptid())->process_grade_submission(time());
        } else {
            $attempt->process_finish(time(), false);
        }
    }

    /**
     * HTML of the exhibit.
     *
     * @param quiz_attempt $attempt
     * @param bool $review
     * @return string
     */
    private function html(quiz_attempt $attempt, bool $review = false): string {
        global $PAGE;
        $PAGE->set_url('/mod/quiz/attempt.php');
        $attempt = quiz_attempt::create($attempt->get_attemptid());
        return $attempt->render_question(1, $review, $PAGE->get_renderer('mod_quiz'));
    }

    /**
     * Closed tabs are not in the page. They open after the time, or after the answer.
     */
    public function test_reveal(): void {
        $attempt = $this->start();
        $html = $this->html($attempt);
        $this->assertStringContainsString('years old', $html);
        $this->assertDoesNotMatchRegularExpression('/\b118\b/', $html);
        $this->assertStringNotContainsString('Hyponatraemia', $html);
        $this->clock->bump(61);
        $this->assertMatchesRegularExpression('/\b118\b/', $this->html($attempt));
        $attempt->process_submitted_actions(time(), false, [2 => ['answer' => 0]]);
        $this->assertStringContainsString('Hyponatraemia', $this->html($attempt));
    }

    /**
     * An autosaved answer does not open a tab: it can still be taken back.
     */
    public function test_autosave_opens_nothing(): void {
        $attempt = $this->start();
        $attempt->process_auto_save(time());
        $this->assertStringNotContainsString('Hyponatraemia', $this->html($attempt));
    }

    /**
     * Marks and notes are kept, and the exhibit neither gives nor takes marks.
     */
    public function test_work_is_kept(): void {
        $attempt = $this->start();
        $marks = '[{"t":"chart","p":0,"s":4,"e":11,"k":"y"}]';
        $attempt->process_submitted_actions(time(), false, [
            1 => ['seen' => 1, 'highlights' => $marks, 'scratchpad' => "Ask <b>twice</b> & \"write\"", 'activetab' => 'chart'],
            2 => ['answer' => 1],
        ]);
        $html = $this->html($attempt);
        $this->assertStringContainsString(s($marks), $html);
        $this->assertStringContainsString('Ask &lt;b&gt;twice&lt;/b&gt;', $html);
        $attempt = quiz_attempt::create($attempt->get_attemptid());
        $this->submit($attempt);
        $qa = quiz_attempt::create($attempt->get_attemptid())->get_question_attempt(1);
        $this->assertNull($qa->get_fraction());
        $this->assertSame(question_state::$finished, $qa->get_state());
        $this->assertEquals(1, quiz_attempt::create($attempt->get_attemptid())->get_sum_marks());
        $this->assertStringContainsString('Hyponatraemia', $this->html($attempt, true));
    }

    /**
     * Titles are shown once escaped.
     */
    public function test_titles(): void {
        $html = $this->html($this->start());
        $this->assertStringContainsString('Chart &amp; notes', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * The web service opens a tab only in time, and only for the owner of the attempt.
     */
    public function test_open_tab(): void {
        $attempt = $this->start();
        $usage = (int) $attempt->get_uniqueid();
        $this->html($attempt);
        $early = open_tab::execute($usage, 1, 'labs');
        $this->assertFalse($early['open']);
        $this->assertSame('', $early['html']);
        $this->assertGreaterThan(0, $early['wait']);
        $this->clock->bump(61);
        $this->assertStringContainsString('118', open_tab::execute($usage, 1, 'labs')['html']);
        $this->assertFalse(open_tab::execute($usage, 1, 'secret')['open']);
        $other = $this->getDataGenerator()->create_and_enrol(get_course($this->quiz->course), 'student');
        $this->setUser($other);
        $this->expectException(moodle_exception::class);
        open_tab::execute($usage, 1, 'chart');
    }

    /**
     * Nothing is handed out for a finished attempt, or for another question.
     */
    public function test_open_tab_limits(): void {
        $attempt = $this->start();
        $usage = (int) $attempt->get_uniqueid();
        try {
            open_tab::execute($usage, 2, 'chart');
            $this->fail('A question that is no exhibit has no tabs.');
        } catch (moodle_exception $exception) {
            $this->assertSame('error_notab', $exception->errorcode);
        }
        $this->submit($attempt);
        $this->expectException(moodle_exception::class);
        open_tab::execute($usage, 1, 'chart');
    }

    /**
     * A file of a closed tab is refused, also when its address is known.
     */
    public function test_file_access(): void {
        $attempt = $this->start(['tabsdata' => json_encode([
            ['tabkey' => 'open1', 'title' => 'Open', 'contenttype' => 'media', 'files' => ['open.png']],
            ['tabkey' => 'late1', 'title' => 'Late', 'contenttype' => 'media', 'files' => ['late.png'], 'unlocktype' => 'timer',
                'unlockvalue' => 60],
        ])]);
        $this->html($attempt);
        $attempt = quiz_attempt::create($attempt->get_attemptid());
        $this->clock->set_to(time());
        $qa = $attempt->get_question_attempt(1);
        $options = new question_display_options();
        $id = $qa->get_question()->id;
        $may = static fn(string $name, int $item): bool =>
            $qa->get_question()->check_file_access($qa, $options, 'qtype_exhibit', 'files', [$item, $name], false);
        $this->assertTrue($may('open.png', $id));
        $this->assertFalse($may('late.png', $id));
        $this->assertFalse($may('unknown.png', $id));
        $this->assertFalse($may('open.png', $id + 1));
        $this->clock->bump(61);
        $this->assertTrue($may('late.png', $id));
    }

    /**
     * The waiting time of an exhibit that was never on the screen has not started, however long the attempt runs.
     */
    public function test_exhibit_of_later_page(): void {
        global $DB;
        $attempt = $this->start();
        $step = $attempt->get_question_attempt(1)->get_step(0)->get_id();
        $DB->set_field('question_attempt_steps', 'timecreated', -1, ['id' => $step]);
        $this->clock->bump(3600);
        $result = open_tab::execute((int) $attempt->get_uniqueid(), 1, 'labs');
        $this->assertFalse($result['open']);
        $this->assertSame(60, $result['wait']);
    }

    /**
     * The watermark names the reader. The exhibit and the site can turn it off.
     */
    public function test_watermark(): void {
        $attempt = $this->start();
        $html = $this->html($attempt);
        $this->assertStringContainsString('O&#039;Neil &amp; Co', $html);
        $this->assertStringNotContainsString('<b>Ann</b>', $html);
        $this->assertStringContainsString('UTC', $html);
        set_config('watermark', 0, 'qtype_exhibit');
        $this->assertFalse(watermark::allowed());
        $this->assertStringNotContainsString('UTC', $this->html($attempt));
    }

    /**
     * An exhibit without watermark has none.
     */
    public function test_watermark_of_exhibit(): void {
        $this->assertStringNotContainsString('UTC', $this->html($this->start(['watermark' => 0])));
    }

    /**
     * All tabs are sent at once only if the author wants the exhibit to work without a connection.
     */
    public function test_offline_delivery(): void {
        $this->assertStringContainsString('Hyponatraemia', $this->html($this->start(['delivery' => 'offline'])));
    }

    /**
     * The preview of the builder is for authors.
     */
    public function test_preview_tab(): void {
        $this->start();
        $context = context_module::instance($this->quiz->cmid);
        $tab = json_encode(['title' => 'x', 'contenttype' => 'html', 'content' => '<p>Hello {{a}}</p>']);
        $this->setAdminUser();
        $result = preview_tab::execute($context->id, file_get_unused_draft_itemid(), $tab);
        $this->assertStringContainsString('Hello', $result['html']);
        $this->setUser($this->student);
        $this->expectException(\required_capability_exception::class);
        preview_tab::execute($context->id, 1, $tab);
    }

    /**
     * In a quiz with a fixed order nobody reads an exhibit again after going on, unless the quiz does so.
     */
    public function test_sequential_quiz(): void {
        global $DB;
        $attempt = $this->start();
        $DB->set_field('quiz', 'navmethod', 'sequential', ['id' => $this->quiz->id]);
        $this->assertTrue(open_tab::execute((int) $attempt->get_uniqueid(), 1, 'chart')['open']);
        $DB->set_field('quiz_attempts', 'currentpage', 1, ['id' => $attempt->get_attemptid()]);
        $this->expectException(\moodle_exception::class);
        open_tab::execute((int) $attempt->get_uniqueid(), 1, 'chart');
    }

    /**
     * An author can hide what opens a tab. Then nothing on the page or from the server tells the waiting time.
     */
    public function test_hidden_reason(): void {
        $attempt = $this->start(['tabsdata' => json_encode([
            ['tabkey' => 'open', 'title' => 'a', 'contenttype' => 'html', 'content' => '<p>Text</p>'],
            ['tabkey' => 'late', 'title' => 'b', 'contenttype' => 'html', 'content' => '<p>Later</p>', 'unlocktype' => 'timer',
                'unlockvalue' => 777, 'unlockhint' => 0],
        ])]);
        $html = $this->html($attempt);
        // The number alone would also be found in the checksums and ids of the page now and then.
        $this->assertStringContainsString('data-wait="30"', $html);
        $this->assertDoesNotMatchRegularExpression('/\b77[0-9]\b/', $html);
        $this->assertStringContainsString('data-quiet', $html);
        $this->assertSame(30, open_tab::execute((int) $attempt->get_uniqueid(), 1, 'late')['wait']);
    }

    /**
     * An attempt that builds on the last one starts with an answer, and that answer opens the tab.
     */
    public function test_answer_of_last_attempt(): void {
        global $DB;
        $attempt = $this->start();
        $this->assertFalse(open_tab::execute((int) $attempt->get_uniqueid(), 1, 'secret')['open']);
        $step = $attempt->get_question_attempt(2)->get_step(0)->get_id();
        $DB->insert_record('question_attempt_step_data', ['attemptstepid' => $step, 'name' => 'answer', 'value' => '1']);
        $this->assertTrue(open_tab::execute((int) $attempt->get_uniqueid(), 1, 'secret')['open']);
    }

    /**
     * Data that is larger than an exhibit can make is not stored.
     */
    public function test_size_limits(): void {
        $question = $this->start()->get_question_attempt(1)->get_question();
        $this->assertFalse($question->is_same_response([], ['scratchpad' => str_repeat('x', 20000)]));
        foreach (['scratchpad' => 80001, 'highlights' => 65537, 'dwell' => 65537, 'unlocked' => 513] as $name => $size) {
            $this->assertTrue($question->is_same_response([], [$name => str_repeat('x', $size)]), $name);
        }
    }
}
