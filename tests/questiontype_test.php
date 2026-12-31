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
use qformat_xml;
use question_bank;
use stdClass;

/**
 * Tests of saving, loading, exporting and importing.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qtype_exhibit
 * @covers \qtype_exhibit\local\tabs
 */
final class questiontype_test extends advanced_testcase {
    /** Smallest picture. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /**
     * Makes an exhibit with a picture.
     *
     * @return stdClass Question data
     */
    private function exhibit(): stdClass {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
        require_once($CFG->dirroot . '/question/type/exhibit/tests/helper.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $draft = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draft,
            'filepath' => '/',
            'filename' => 'x ray.png',
        ], base64_decode(self::PNG));
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => context_module::instance($quiz->cmid)->id]);
        $question = $generator->create_question('exhibit', 'case', [
            'category' => $category->id,
            'files' => $draft,
            'tabsdata' => json_encode(array_merge(
                json_decode((new \qtype_exhibit_test_helper())->get_exhibit_question_form_data_case()->tabsdata, true),
                [['tabkey' => 'xray', 'title' => 'X-ray', 'contenttype' => 'media', 'files' => ['x ray.png']]]
            )),
        ]);
        return question_bank::load_question_data($question->id);
    }

    /**
     * Everything that was saved is loaded again.
     */
    public function test_save_and_load(): void {
        $data = $this->exhibit();
        $this->assertCount(4, $data->options->tabs);
        $this->assertEquals('calculator,ranges', $data->options->microtools);
        $question = question_bank::make_question($data);
        $this->assertSame(['chart', 'labs', 'secret', 'xray'], array_keys($question->tabs));
        $this->assertSame('Chart & notes', $question->tabs['chart']->title);
        $this->assertSame('timer', $question->tabs['labs']->unlocktype);
        $this->assertSame(20, $question->get_num_variants());
        $files = get_file_storage()->get_area_files($data->contextid, 'qtype_exhibit', 'files', $data->id, 'id', false);
        $this->assertCount(1, $files);
    }

    /**
     * A question that is moved or deleted takes its files along.
     */
    public function test_files_follow(): void {
        global $DB;
        $data = $this->exhibit();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $context = context_module::instance($quiz->cmid);
        question_bank::get_qtype('exhibit')->move_files($data->id, $data->contextid, $context->id);
        $storage = get_file_storage();
        $this->assertCount(1, $storage->get_area_files($context->id, 'qtype_exhibit', 'files', $data->id, 'id', false));
        question_bank::get_qtype('exhibit')->delete_question($data->id, $context->id);
        $this->assertCount(0, $storage->get_area_files($context->id, 'qtype_exhibit', 'files', $data->id, 'id', false));
        $this->assertFalse($DB->record_exists('qtype_exhibit_tabs', ['questionid' => $data->id]));
        $this->assertFalse($DB->record_exists('qtype_exhibit_options', ['questionid' => $data->id]));
    }

    /**
     * Moodle XML brings back the same exhibit with its files.
     */
    public function test_xml(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $data = $this->exhibit();
        $format = new qformat_xml();
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz>' . $format->writequestion($data) . '</quiz>';
        $question = (new qformat_xml())->readquestions([$xml])[0];
        $this->assertSame('exhibit', $question->qtype);
        $this->assertSame('Case A & B', $question->name);
        $this->assertCount(4, $question->tabsdata);
        $this->assertSame(array_values($data->options->tabs)[0]->content, $question->tabsdata[0]['content']);
        $this->assertEquals(60, $question->tabsdata[1]['unlockvalue']);
        $this->assertSame('x ray.png', file_get_drafarea_files($question->files)->list[0]->filename);
    }

    /**
     * Values that did not come from the form are brought into a safe form.
     */
    public function test_clean(): void {
        $tab = \qtype_exhibit\local\tabs::clean([
            'tabkey' => '"><script>',
            'title' => '<img src=x onerror=alert(1)>',
            'contenttype' => 'php',
            'unlocktype' => 'timer',
            'unlockvalue' => -5,
            'files' => ['../../config.php', ['x']],
        ], 0);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{4,12}$/', $tab->tabkey);
        $this->assertStringNotContainsString('<', $tab->title);
        $this->assertSame('html', $tab->contenttype);
        $this->assertSame(1, $tab->unlockvalue);
        $this->assertStringNotContainsString('/', implode('', json_decode($tab->files)));
    }

    /**
     * Titles as authors write them, and what is kept.
     *
     * @return array
     */
    public static function title_provider(): array {
        return [
            'values with a sign' => ['Na<135 & p<0.05', 'Na<135 & p<0.05'],
            'a sign at the end' => ['pH <', 'pH <'],
            'real tags' => ['Lab <b>values</b><br>', 'Lab values'],
            'a tag with code' => ['X-ray<script src="https://example.com/x.js"></script>', 'X-ray'],
            'a comment' => ['Labs<!-- old -->', 'Labs'],
            'entities stay as they are typed' => ['A &amp; B', 'A &amp; B'],
            'spaces and lines' => ["  Day 1:\n\tward  round ", 'Day 1: ward round'],
            'only tags' => ['<i></i>', 'Tab 3'],
        ];
    }

    /**
     * A title keeps signs such as "smaller than", and loses tags.
     *
     * @dataProvider title_provider
     * @param string $typed
     * @param string $kept
     */
    public function test_titles(string $typed, string $kept): void {
        $tab = \qtype_exhibit\local\tabs::clean(['title' => $typed], 2);
        $this->assertSame($kept, $tab->title);
        $this->assertSame($kept, \qtype_exhibit\local\tabs::title($tab, \context_system::instance()));
    }

    /**
     * A title of any length fits into its column, also with letters of several bytes.
     */
    public function test_long_title(): void {
        $tab = \qtype_exhibit\local\tabs::clean(['title' => str_repeat("\u{00fc}", 400)], 0);
        $this->assertSame(str_repeat("\u{00fc}", 255), $tab->title);
    }

    /**
     * An exhibit that goes through a file into another course has the same tabs, and its files are stored there.
     */
    public function test_import_into_another_course(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $data = $this->exhibit();
        $DB->set_field('qtype_exhibit_tabs', 'title', 'Na<135 & "p<0.05"', ['questionid' => $data->id, 'tabkey' => 'labs']);
        question_bank::notify_question_edited($data->id);
        $data = question_bank::load_question_data($data->id);
        $file = make_request_directory() . '/exhibit.xml';
        file_put_contents($file, '<?xml version="1.0" encoding="UTF-8"?><quiz>' .
            (new qformat_xml())->writequestion($data) . '</quiz>');
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $context = context_module::instance($quiz->cmid);
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);
        $format = new qformat_xml();
        $format->setCategory($category);
        $format->setCourse($course);
        $format->setContexts([$context]);
        $format->setFilename($file);
        $format->setRealfilename('exhibit.xml');
        $format->setStoponerror(true);
        $format->displayprogress = false;
        ob_start();
        $done = $format->importprocess();
        ob_end_clean();
        $this->assertTrue($done);
        $id = $DB->get_field('question', 'MAX(id)', ['qtype' => 'exhibit']);
        $this->assertNotEquals($data->id, $id);
        $copy = question_bank::load_question_data($id);
        $strip = static fn(array $tabs): array => array_map(
            static fn($tab): array => array_diff_key((array) $tab, ['id' => 1, 'questionid' => 1]),
            $tabs
        );
        $this->assertEquals($strip($data->options->tabs), $strip($copy->options->tabs));
        $this->assertSame('Na<135 & "p<0.05"', $copy->options->tabs[1]->title);
        $stored = get_file_storage()->get_area_files($context->id, 'qtype_exhibit', 'files', $id, 'id', false);
        $this->assertSame(['x ray.png'], array_values(array_map(static fn($one): string => $one->get_filename(), $stored)));
        $this->assertSame(base64_decode(self::PNG), reset($stored)->get_content());
    }

    /**
     * A file that no tab shows any more does not stay behind with the question.
     */
    public function test_unused_file_is_removed(): void {
        global $USER;
        $data = $this->exhibit();
        $draft = file_get_unused_draft_itemid();
        foreach (['kept.png', 'inside.png', 'left.png'] as $name) {
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draft,
                'filepath' => '/',
                'filename' => $name,
            ], base64_decode(self::PNG));
        }
        $address = \moodle_url::make_draftfile_url($draft, '/', 'inside.png')->out(false);
        $question = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question('exhibit', 'case', [
            'category' => $data->category,
            'files' => $draft,
            'tabsdata' => json_encode([
                ['tabkey' => 'media', 'title' => 'Picture', 'contenttype' => 'media', 'files' => ['kept.png']],
                ['tabkey' => 'text', 'title' => 'Text', 'content' => '<p><img src="' . $address . '" alt="Scan"></p>'],
            ]),
        ]);
        $files = get_file_storage()->get_area_files($data->contextid, 'qtype_exhibit', 'files', $question->id, 'filename', false);
        $names = array_map(static fn($one): string => $one->get_filename(), $files);
        sort($names);
        $this->assertSame(['inside.png', 'kept.png'], $names);
        $tabs = question_bank::load_question_data($question->id)->options->tabs;
        $this->assertStringContainsString('@@PLUGINFILE@@/inside.png', $tabs[1]->content);
    }
}
