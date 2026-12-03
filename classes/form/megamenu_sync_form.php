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

namespace local_urise\form;

use local_urise\megamenu\editor;
use local_urise\megamenu\linksync;
use local_urise\megamenu\menu;
use MoodleQuickForm;

/**
 * Compares the links of a block or card with the catalogue filters they were loaded from.
 *
 * The form is opened with the path of the block or card. It lists the differences, the editor chooses
 * which of them to apply to the draft.
 *
 * @package local_urise
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class megamenu_sync_form extends megamenu_form {
    /** @var string[] Kinds of differences, in the order they are shown. */
    private const KINDS = ['add', 'remove', 'rename'];

    /** @var array|null Differences between the links and their filters. */
    private ?array $differences = null;

    /**
     * Adds a checkbox per difference.
     *
     * @param MoodleQuickForm $mform
     */
    protected function define_fields(MoodleQuickForm $mform): void {
        $differences = $this->get_differences();
        $empty = true;
        foreach ($differences as $column => $difference) {
            if (empty($difference['add']) && empty($difference['remove']) && empty($difference['rename'])) {
                continue;
            }
            $empty = false;
            $mform->addElement(
                'static',
                "filter_{$column}",
                get_string('megamenu:filtercolumn', 'local_urise'),
                s($difference['name'])
            );
            foreach (self::KINDS as $kind) {
                $first = true;
                foreach ($difference[$kind] as $key => $entry) {
                    $name = self::field_name($kind, $column, (string)$key);
                    $label = $first ? get_string("megamenu:sync{$kind}", 'local_urise') : '';
                    $mform->addElement('advcheckbox', $name, $label, s($this->describe($kind, $entry)));
                    // A label that differs may have been changed on purpose.
                    $mform->setDefault($name, $kind === 'rename' ? 0 : 1);
                    if ($first) {
                        $mform->addHelpButton($name, "megamenu:sync{$kind}", 'local_urise');
                    }
                    $first = false;
                }
            }
        }
        if ($empty) {
            $mform->addElement('static', 'uptodate', '', get_string('megamenu:syncuptodate', 'local_urise'));
        }
    }

    /**
     * Returns the name of the checkbox of a difference.
     *
     * @param string $kind add, remove or rename.
     * @param string $column Shortname of the filter.
     * @param string $key Value of the filter to add, or id of the link to remove or rename.
     * @return string
     */
    public static function field_name(string $kind, string $column, string $key): string {
        return $kind . '_' . substr(sha1($column . '|' . $key), 0, 12);
    }

    /**
     * The form has no data of its own.
     *
     * @param array $item
     * @return array
     */
    protected function to_form(array $item): array {
        return [];
    }

    /**
     * Applies the differences that were chosen to the links of the block or card.
     *
     * @param \stdClass $data
     * @return array The new links and the filter options that are known now.
     */
    protected function from_form(\stdClass $data): array {
        $chosen = [];
        foreach ($this->get_differences() as $column => $difference) {
            foreach (self::KINDS as $kind) {
                $chosen[$column][$kind] = array_filter(
                    $difference[$kind],
                    fn($key) => !empty($data->{self::field_name($kind, $column, (string)$key)}),
                    ARRAY_FILTER_USE_KEY
                );
            }
        }
        return linksync::apply($this->get_element(), $chosen);
    }

    /**
     * Saves the block or card to the draft, unless nothing changes.
     *
     * @return array The new editor structure.
     */
    public function process_dynamic_submission(): array {
        $element = $this->get_element();
        if (array_intersect_key($element, ['links' => 1, 'loaded' => 1]) === $this->from_form($this->get_data())) {
            return editor::export_structure($this->get_path()[1] ?? '');
        }
        return parent::process_dynamic_submission();
    }

    /**
     * Returns the block or card the form was opened for.
     *
     * @return array
     */
    private function get_element(): array {
        return editor::get(menu::get(true), $this->get_path()) ?? [];
    }

    /**
     * Returns the differences between the links of the block or card and their filters.
     *
     * @return array
     */
    private function get_differences(): array {
        if ($this->differences === null) {
            $this->differences = linksync::compare($this->get_element());
        }
        return $this->differences;
    }

    /**
     * Describes a difference.
     *
     * @param string $kind add, remove or rename.
     * @param array $entry
     * @return string
     */
    private function describe(string $kind, array $entry): string {
        if ($kind !== 'rename') {
            $text = menu::text($entry);
            return $text === '' ? get_string('megamenu:untitled', 'local_urise') : $text;
        }
        $changes = [];
        foreach ($entry['changes'] as $lang => $change) {
            $changes[] = get_string('megamenu:syncrenameitem', 'local_urise', (object)[
                'old' => $change['old'] === '' ? '–' : $change['old'],
                'new' => $change['new'],
                'lang' => $lang,
            ]);
        }
        return implode(', ', $changes);
    }
}
