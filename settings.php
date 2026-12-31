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
 * Settings of the exhibit question type.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox(
        'qtype_exhibit/watermark',
        new lang_string('watermark', 'qtype_exhibit'),
        new lang_string('watermark_desc', 'qtype_exhibit'),
        1
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_exhibit/delivery',
        new lang_string('delivery', 'qtype_exhibit'),
        new lang_string('delivery_desc', 'qtype_exhibit'),
        \qtype_exhibit\local\config::DELIVERY_SECURE,
        \qtype_exhibit\local\config::deliveries()
    ));
    $settings->add(new admin_setting_configtextarea(
        'qtype_exhibit/labranges',
        new lang_string('labranges', 'qtype_exhibit'),
        new lang_string('labranges_desc', 'qtype_exhibit'),
        \qtype_exhibit\local\config::default_ranges(),
        PARAM_RAW,
        60,
        12
    ));
}

// Both plugins of the suite share one category once the quiz access rule is installed.
if ($ADMIN->locate('exhibitsuite')) {
    $ADMIN->add('exhibitsuite', $settings);
    $settings = null;
}
