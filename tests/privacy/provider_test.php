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

namespace qtype_exhibit\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests of the privacy information.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \qtype_exhibit\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Every text of the description exists.
     */
    public function test_texts(): void {
        $items = provider::get_metadata(new collection('qtype_exhibit'))->get_collection();
        $this->assertCount(5, $items);
        foreach ($items as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'qtype_exhibit'), $item->get_summary());
        }
    }

    /**
     * The last choices of an author are exported, also a "no", and only to this author.
     */
    public function test_preferences(): void {
        $this->resetAfterTest();
        $author = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($author);
        \question_bank::get_qtype('exhibit')->save_defaults_for_new_questions((object) ['watermark' => 0, 'scratchpad' => 1]);
        provider::export_user_preferences($other->id);
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());
        provider::export_user_preferences($author->id);
        $data = writer::with_context(\context_system::instance())->get_user_preferences('qtype_exhibit');
        $this->assertSame([get_string('no'), get_string('yes')], [$data->watermark->value, $data->scratchpad->value]);
    }
}
