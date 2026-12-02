<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_urise\megamenu;

/**
 * Compares the links of a block or card with the catalogue filters they were loaded from.
 *
 * Loading links from a filter stores the options the filter had at that time with the block or card
 * ('loaded'). The filter may have got new options since, lost some or renamed them.
 *
 * @package local_urise
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class linksync {
    /**
     * Whether a block or card has links loaded from a filter that can be compared with.
     *
     * @param array $element
     * @return bool
     */
    public static function can_sync(array $element): bool {
        return !empty(array_intersect_key($element['loaded'] ?? [], filteroptions::get_loadable_columns()));
    }

    /**
     * Returns the filters a block or card was loaded from, with how many of their options it links.
     *
     * @param array $element
     * @return array shortname => ['name' => string, 'linked' => int, 'total' => int]
     */
    public static function get_loaded_filters(array $element): array {
        $filters = [];
        $columns = array_intersect_key(filteroptions::get_loadable_columns(), $element['loaded'] ?? []);
        foreach ($columns as $column => $definition) {
            $options = array_map('strval', array_keys($definition['options']));
            $filters[$column] = [
                'name' => $definition['name'],
                'linked' => count(array_intersect($options, self::find_links($element['links'] ?? [], $column)[1])),
                'total' => count($options),
            ];
        }
        return $filters;
    }

    /**
     * Stores the options a filter has now as the known ones.
     *
     * @param array $loaded shortname => values, as stored with a block or card.
     * @param string $column
     * @return array
     */
    public static function remember(array $loaded, string $column): array {
        $options = filteroptions::get_loadable_columns()[$column]['options'] ?? [];
        $loaded[$column] = array_map('strval', array_keys($options));
        return $loaded;
    }

    /**
     * Compares the links of a block or card with the options of the filters they were loaded from.
     *
     * @param array $element
     * @return array shortname => ['name' => string, 'add' => [value => texts], 'remove' => [link id => texts],
     *      'rename' => [link id => ['label' => texts, 'changes' => [lang => ['old' => string, 'new' => string]]]]]
     */
    public static function compare(array $element): array {
        $columns = filteroptions::get_loadable_columns();

        $differences = [];
        foreach (array_intersect_key($element['loaded'] ?? [], $columns) as $column => $known) {
            $options = array_map(fn($texts) => self::clean_texts($texts), filteroptions::get_option_labels($column));
            [$single, $linked] = self::find_links($element['links'] ?? [], $column);
            $difference = [
                'name' => $columns[$column]['name'],
                'add' => array_diff_key($options, array_flip($known), array_flip($linked)),
                'remove' => [],
                'rename' => [],
            ];
            foreach ($single as $id => $link) {
                $value = (string)reset($link['filters'][$column]);
                if (!isset($options[$value])) {
                    $difference['remove'][$id] = $link['label'];
                    continue;
                }
                $changes = [];
                foreach ($options[$value] as $lang => $text) {
                    if (($link['label'][$lang] ?? '') !== $text) {
                        $changes[$lang] = ['old' => $link['label'][$lang] ?? '', 'new' => $text];
                    }
                }
                if (!empty($changes)) {
                    $difference['rename'][$id] = [
                        'label' => array_merge($link['label'], $options[$value]),
                        'changes' => $changes,
                    ];
                }
            }
            $differences[$column] = $difference;
        }
        return $differences;
    }

    /**
     * Applies differences to a block or card: adds links for options, removes links and adopts labels.
     *
     * The options of every filter in $differences count as known afterwards, so an option that was not
     * added is not offered again.
     *
     * @param array $element
     * @param array $differences As returned by compare(), reduced to what is wanted.
     * @return array The new 'links' and 'loaded' of the element.
     */
    public static function apply(array $element, array $differences): array {
        $links = $element['links'] ?? [];
        $loaded = $element['loaded'] ?? [];
        foreach ($differences as $column => $difference) {
            $kept = [];
            foreach ($links as $link) {
                if (isset($difference['remove'][$link['id']])) {
                    continue;
                }
                if (isset($difference['rename'][$link['id']])) {
                    $link['label'] = $difference['rename'][$link['id']]['label'];
                }
                $kept[] = $link;
            }
            $links = $kept;
            if (!empty($difference['add'])) {
                foreach (filteroptions::build_links($column, array_keys($difference['add'])) as $link) {
                    $link['id'] = editor::new_id();
                    $links[] = $link;
                }
            }
            $loaded = self::remember($loaded, $column);
        }
        return ['links' => $links, 'loaded' => $loaded];
    }

    /**
     * Finds the links that filter by a filter only.
     *
     * @param array $links
     * @param string $column
     * @return array [link id => link with one value, values linked]
     */
    private static function find_links(array $links, string $column): array {
        $single = [];
        $linked = [];
        foreach ($links as $link) {
            $filters = $link['filters'] ?? [];
            if (($link['type'] ?? '') !== 'filter' || array_keys($filters) !== [$column]) {
                continue;
            }
            $linked = array_merge($linked, array_map('strval', $filters[$column]));
            if (count($filters[$column]) === 1) {
                $single[$link['id']] = $link;
            }
        }
        return [$single, $linked];
    }

    /**
     * Cleans texts the way the menu stores them, so they can be compared.
     *
     * @param array $texts language => text
     * @return array
     */
    private static function clean_texts(array $texts): array {
        $texts = array_map(fn($text) => trim(clean_param((string)$text, PARAM_TEXT)), $texts);
        return array_filter($texts, fn($text) => $text !== '');
    }
}
