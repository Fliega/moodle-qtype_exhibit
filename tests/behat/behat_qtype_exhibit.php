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

// phpcs:disable moodle.Files.RequireLogin.Missing -- Behat loads this file.
require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

/**
 * Steps for reading an exhibit.
 *
 * @package    qtype_exhibit
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_qtype_exhibit extends behat_base {
    /**
     * Selects a passage of the open tab, as somebody does with the mouse.
     *
     * @When I select the passage :passage in the exhibit
     * @param string $passage A text without formatting inside
     */
    public function i_select_the_passage_in_the_exhibit(string $passage): void {
        $wanted = json_encode($passage);
        $found = $this->evaluate_script("(() => {
            for (const region of document.querySelectorAll('[data-qexh-text]')) {
                const walker = document.createTreeWalker(region, NodeFilter.SHOW_TEXT);
                while (region.offsetParent && walker.nextNode()) {
                    const start = walker.currentNode.data.indexOf($wanted);
                    if (start >= 0) {
                        getSelection().setBaseAndExtent(walker.currentNode, start, walker.currentNode, start + $wanted.length);
                        return true;
                    }
                }
            }
            return false;
        })()");
        if (!$found) {
            throw new \Behat\Mink\Exception\ExpectationException("No open tab shows \"$passage\".", $this->getSession());
        }
    }

    /**
     * Ends the login of a person, as after a long break.
     *
     * @Given the login of :username has ended
     * @param string $username
     */
    public function the_login_has_ended(string $username): void {
        \core\session\manager::destroy_user_sessions($this->get_user_id_by_identifier($username));
    }
}
