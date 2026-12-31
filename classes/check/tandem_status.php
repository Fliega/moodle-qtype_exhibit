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

namespace qtype_exhibit\check;

use core\check\check;
use core\check\result;
use core_plugin_manager;
use moodle_url;

/**
 * Checks that the quiz access rule of the suite is there and fits. Without it exhibits stand above the questions.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tandem_status extends check {
    /**
     * Name of the check.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('checktandem', 'qtype_exhibit');
    }

    /**
     * Where to change it.
     *
     * @return \action_link|null
     */
    public function get_action_link(): ?\action_link {
        return new \action_link(new moodle_url('/admin/plugins.php'), get_string('plugins', 'admin'));
    }

    /**
     * What is wrong with the other plugin.
     *
     * @return string|null 'missing', 'version' or null when all is well
     */
    public static function problem(): ?string {
        $rule = core_plugin_manager::instance()->get_plugin_info('quizaccess_case');
        if (!$rule || !$rule->versiondb) {
            return 'missing';
        }
        $own = core_plugin_manager::instance()->get_plugin_info('qtype_exhibit');
        return $own && (int) $own->release !== (int) $rule->release ? 'version' : null;
    }

    /**
     * Result.
     *
     * @return result
     */
    public function get_result(): result {
        $problem = self::problem();
        if ($problem === null && !get_config('quizaccess_case', 'enabled')) {
            $problem = 'disabled';
        }
        return new result(
            $problem ? result::WARNING : result::OK,
            get_string($problem ? "checktandem_$problem" : 'checktandem_ok', 'qtype_exhibit'),
            get_string('checktandem_details', 'qtype_exhibit')
        );
    }
}
