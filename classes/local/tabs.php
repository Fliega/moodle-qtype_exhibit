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

use context;
use core_text;
use stdClass;

/**
 * Checks and stores the tabs of an exhibit. Every way into the database goes through {@see tabs::clean()}: the builder, an
 * imported file and a restored course.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tabs {
    /**
     * Brings one tab into a safe form.
     *
     * @param array $data
     * @param int $order
     * @return stdClass
     */
    public static function clean(array $data, int $order): stdClass {
        $text = static fn(string $key): string => is_scalar($data[$key] ?? null) ? (string) $data[$key] : '';
        $pick = static fn(string $key, array $allowed): string =>
            in_array($text($key), $allowed, true) ? $text($key) : $allowed[0];
        $files = $data['files'] ?? [];
        $files = is_string($files) ? json_decode($files, true) : $files;
        $names = [];
        foreach (is_array($files) ? $files : [] as $name) {
            $name = is_string($name) ? clean_param($name, PARAM_FILE) : '';
            if ($name !== '') {
                $names[] = $name;
            }
        }
        $tab = new stdClass();
        $tab->tabkey = preg_match('/^[a-z0-9]{4,12}$/', $text('tabkey')) ? $text('tabkey') : self::new_key();
        $tab->sortorder = $order;
        $tab->title = self::clean_title($text('title'));
        if ($tab->title === '') {
            $tab->title = get_string('tabnumber', 'qtype_exhibit', $order + 1);
        }
        $tab->contenttype = $pick('contenttype', config::TYPES);
        $tab->content = $text('content');
        $format = (int) $text('contentformat');
        $known = array_map('intval', [FORMAT_MOODLE, FORMAT_HTML, FORMAT_PLAIN, FORMAT_MARKDOWN]);
        $tab->contentformat = in_array($format, $known, true) ? $format : (int) FORMAT_HTML;
        $tab->files = json_encode(array_slice(array_values(array_unique($names)), 0, $tab->contenttype === 'pdf' ? 1 : 20));
        $tab->unlocktype = $pick('unlocktype', config::UNLOCKS);
        $limit = ['immediate' => 0, 'timer' => DAYSECS, 'answered' => 100][$tab->unlocktype];
        $tab->unlockvalue = min($limit, max($limit ? 1 : 0, (int) $text('unlockvalue')));
        $tab->unlockhint = (int) (!isset($data['unlockhint']) || !empty($data['unlockhint']));
        return $tab;
    }

    /**
     * Takes tags out of a title. A sign as in "p<0.05" is no tag and stays.
     *
     * @param string $title
     * @return string
     */
    private static function clean_title(string $title): string {
        $plain = preg_replace('~<!--.*?-->|</?[a-z][^<>]*>~is', '', fix_utf8($title));
        return trim(core_text::substr(trim(preg_replace('/\s+/u', ' ', $plain)), 0, 255));
    }

    /**
     * Title as plain text for the page. Filters are applied, for example for texts in several languages.
     *
     * @param stdClass $tab
     * @param context|null $context
     * @return string Not escaped
     */
    public static function title(stdClass $tab, ?context $context = null): string {
        // Without the first step, Moodle takes the rest of "Na<135" for a tag and cuts it off.
        $text = format_string(s($tab->title), true, ['escape' => false] + ($context ? ['context' => $context] : []));
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Key of a new tab.
     *
     * @return string
     */
    public static function new_key(): string {
        return 't' . core_text::strtolower(random_string(7));
    }

    /**
     * Cleans a list of tabs and makes sure that no key is there twice.
     *
     * @param array $list
     * @return stdClass[]
     */
    public static function clean_all(array $list): array {
        $result = [];
        foreach (array_slice(array_values($list), 0, config::MAX_TABS) as $order => $data) {
            $tab = self::clean((array) $data, $order);
            while (isset($result[$tab->tabkey])) {
                $tab->tabkey = self::new_key();
            }
            $result[$tab->tabkey] = $tab;
        }
        return array_values($result);
    }

    /**
     * Files that belong to a tab.
     *
     * @param stdClass $tab
     * @return string[]
     */
    public static function files(stdClass $tab): array {
        $names = json_decode((string) $tab->files, true);
        return is_array($names) ? $names : [];
    }

    /**
     * Whether a tab uses a file, as its document or inside of its text.
     *
     * @param stdClass $tab
     * @param string $name Path below the file area, without a leading slash
     * @return bool
     */
    public static function uses(stdClass $tab, string $name): bool {
        if (in_array($name, self::files($tab), true)) {
            return true;
        }
        if (!preg_match_all('~@@PLUGINFILE@@/([^"\'\s<>?#)]+)~', (string) $tab->content, $matches)) {
            return false;
        }
        $used = array_map(static fn($path) => rawurldecode(html_entity_decode($path, ENT_QUOTES)), $matches[1]);
        return in_array($name, $used, true);
    }
}
