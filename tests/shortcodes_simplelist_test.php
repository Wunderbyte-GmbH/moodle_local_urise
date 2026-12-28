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

namespace local_urise;

use advanced_testcase;
use cache_helper;
use context_course;
use local_wunderbyte_table\external\load_data;
use mod_booking\singleton_service;
use mod_booking_generator;
use stdClass;
use tool_mocktesttime\time_mock;

/**
 * Tests of the compact list shortcode of local_urise.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_urise\shortcodes::unifiedsimplelist
 * @covers \local_urise\shortcodes::generate_table_for_simplelist
 * @covers \local_urise\table\urise_table::set_display_options
 *
 * @runInSeparateProcess
 * @runTestsInSeparateProcesses
 */
final class shortcodes_simplelist_test extends advanced_testcase {
    /** @var string The template of the compact list. */
    private const SIMPLELIST = 'local_urise/table_listsimple';

    /**
     * Tests set up: a booking instance with options.
     */
    public function setUp(): void {
        global $PAGE;

        parent::setUp();
        $this->resetAfterTest(true);
        time_mock::init();
        time_mock::set_mock_time(strtotime('now'));
        singleton_service::destroy_instance();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $bookingmanager = $this->getDataGenerator()->create_user();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Test Booking',
            'eventtype' => 'Test event',
            'course' => $course->id,
            'bookingmanager' => $bookingmanager->username,
        ]);
        $this->setAdminUser();

        set_config('multibookinginstances', $booking->id, 'local_urise');
        set_config('shortcodessetinstance', $booking->cmid, 'local_urise');
        set_config('shortcodelists_showdescriptions', 0, 'local_urise');

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        foreach (['Option one', 'Option two', 'Option three'] as $text) {
            $plugingenerator->create_option((object) ['text' => $text, 'bookingid' => $booking->id]);
        }

        $PAGE->set_context(context_course::instance($course->id));
        $PAGE->set_course($course);
        $PAGE->set_url(new \moodle_url('/local/urise/tests/shortcodes_simplelist_test.php'));
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        cache_helper::purge_by_event('changesinwunderbytetable');
        $_POST = [];
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Build the table of a shortcode like a page request does.
     *
     * @param array $args
     * @param string $shortcode
     * @param string $template
     * @return \local_urise\table\urise_table
     */
    private function table(array $args, string $shortcode = 'unifiedsimplelist', string $template = self::SIMPLELIST) {
        $env = new stdClass();
        $next = function () {
        };
        $args += ['all' => 1];
        [$table] = shortcodes::unifiedview($shortcode, $args, null, $env, $next, $template);
        // The id of the cached definition is built from the query when the table is printed.
        $table->recreateidstring();
        return $table;
    }

    /**
     * Render a table and load its first row through the data webservice.
     *
     * @param \local_urise\table\urise_table $table
     * @return array with the keys template and row
     */
    private function load($table): array {
        $table->printtable(100, $table->useinitialsbar, $table->downloadhelpbutton);
        $result = load_data::execute($table->tablecachehash, 0, '', '', '', 0, 0, '', '');
        $content = json_decode($result['content'], true);
        return [
            'template' => $result['template'],
            'row' => $content['table']['rows'][0] ?? [],
        ];
    }

    /**
     * The names of the columns in an area of a loaded row, sorted by name.
     * The order on the page is set by the stylesheet, the table hands the columns over in the order of its query.
     *
     * @param array $row
     * @param string $area
     * @return array
     */
    private function keys(array $row, string $area): array {
        $keys = array_column($row[$area] ?? [], 'key');
        sort($keys);
        return $keys;
    }

    /**
     * The shortcode is registered and returns the rows in the compact template.
     */
    public function test_shortcode_renders_the_compact_template(): void {
        $shortcodes = [];
        require(__DIR__ . '/../db/shortcodes.php');
        $this->assertSame('local_urise\shortcodes::unifiedsimplelist', $shortcodes['unifiedsimplelist']['callback']);

        $env = new stdClass();
        $next = function () {
        };
        $html = shortcodes::unifiedsimplelist('unifiedsimplelist', ['all' => 1], null, $env, $next);
        $this->assertStringContainsString('urise-listsimple-container', $html);
        $this->assertSame(3, substr_count($html, '<article class="urise-simplelist-row'));
        $this->assertStringContainsString('Option one', $html);
    }

    /**
     * Without arguments every area holds its default columns.
     */
    public function test_default_columns(): void {
        $loaded = $this->load($this->table([]));
        $this->assertSame(self::SIMPLELIST, $loaded['template']);
        $row = $loaded['row'];
        $this->assertSame(['text'], $this->keys($row, 'listtitle'));
        $this->assertSame(['organisation'], $this->keys($row, 'listmeta'));
        $this->assertSame(['kompetenzen'], $this->keys($row, 'listchips'));
        $this->assertSame(['action', 'bookings', 'botags'], $this->keys($row, 'liststatus'));
        $this->assertSame(['format', 'kurssprache', 'showdates', 'umfang'], $this->keys($row, 'listfacts'));
        $this->assertSame(['course', 'invisibleoption', 'price'], $this->keys($row, 'listactions'));
        $this->assertArrayNotHasKey('leftside', $row);
        $this->assertArrayNotHasKey('cardheader', $row);
    }

    /**
     * Columns named in hidecolumns are left out, an area without columns is left out as a whole.
     */
    public function test_hidecolumns(): void {
        $row = $this->load($this->table(['hidecolumns' => 'umfang, format,kompetenzen']))['row'];
        $this->assertSame(['kurssprache', 'showdates'], $this->keys($row, 'listfacts'));
        $this->assertArrayNotHasKey('listchips', $row);
        $this->assertSame(['organisation'], $this->keys($row, 'listmeta'));
    }

    /**
     * Columns named in showcolumns are added to their area.
     */
    public function test_showcolumns(): void {
        $row = $this->load($this->table(['showcolumns' => '"location,teacher,description"']))['row'];
        $this->assertSame(['description', 'text'], $this->keys($row, 'listtitle'));
        $this->assertSame(['location', 'organisation', 'teacher'], $this->keys($row, 'listmeta'));
    }

    /**
     * The title stays, unknown column names are ignored.
     */
    public function test_title_cannot_be_hidden_and_unknown_columns_are_ignored(): void {
        $row = $this->load($this->table(['hidecolumns' => 'text,nosuchcolumn', 'showcolumns' => 'alsonotacolumn']))['row'];
        $this->assertSame(['text'], $this->keys($row, 'listtitle'));
        foreach (array_keys(shortcodes::simplelist_areas()) as $area) {
            $this->assertNotContains('nosuchcolumn', $this->keys($row, $area));
            $this->assertNotContains('alsonotacolumn', $this->keys($row, $area));
        }
    }

    /**
     * Two shortcodes with different columns are two tables, each with its own columns.
     */
    public function test_two_shortcodes_keep_their_own_columns(): void {
        $first = $this->table(['hidecolumns' => 'umfang']);
        $second = $this->table(['showcolumns' => 'location']);
        $this->assertNotSame($first->uniqueid, $second->uniqueid);
        $this->assertNotSame($first->idstring, $second->idstring, 'Same query, other columns: two cached table definitions.');

        $rowfirst = $this->load($first)['row'];
        $rowsecond = $this->load($second)['row'];
        $this->assertNotContains('umfang', $this->keys($rowfirst, 'listfacts'));
        $this->assertNotContains('location', $this->keys($rowfirst, 'listmeta'));
        $this->assertContains('umfang', $this->keys($rowsecond, 'listfacts'));
        $this->assertContains('location', $this->keys($rowsecond, 'listmeta'));
    }

    /**
     * The same shortcode twice is one cached table definition, the cards of the same query are another one.
     */
    public function test_cached_definition_is_shared_only_by_the_same_shortcode(): void {
        $first = $this->table(['hidecolumns' => 'umfang,format']);
        $same = $this->table(['hidecolumns' => 'umfang,format']);
        $switcher = $this->table(['hidecolumns' => 'umfang,format', 'switchtemplates' => 1]);
        $cards = $this->table([], 'unifiedcards', 'local_urise/table_card');
        $plain = $this->table([]);
        $this->assertSame($first->idstring, $same->idstring);
        $this->assertNotSame($plain->idstring, $cards->idstring);
        $this->assertNotSame($plain->idstring, $first->idstring);
        $this->assertNotSame($switcher->idstring, $first->idstring, 'Other options: another table definition.');

        $this->assertSame('local_urise/table_card', $this->load($cards)['template']);
        $this->assertSame(self::SIMPLELIST, $this->load($plain)['template']);
    }

    /**
     * Arranging the table again, as a template switch does, keeps the chosen columns and adds nothing twice.
     */
    public function test_arranging_again_keeps_the_columns(): void {
        $table = $this->table(['hidecolumns' => 'umfang', 'showcolumns' => 'location']);
        $before = $table->subcolumns;
        $table->apply_template_layout(self::SIMPLELIST, 0);
        foreach (array_keys(shortcodes::simplelist_areas()) as $area) {
            $this->assertSame(array_keys($before[$area] ?? []), array_keys($table->subcolumns[$area] ?? []), $area);
        }
        $this->assertArrayNotHasKey('umfang', $table->subcolumns['listfacts']);
        $this->assertArrayHasKey('location', $table->subcolumns['listmeta']);
    }

    /**
     * With the switcher, the compact list shortcode offers cards, list and compact list,
     * the cards shortcode keeps offering the text list.
     */
    public function test_switcher_templates(): void {
        $simple = $this->table(['switchtemplates' => 1]);
        $this->assertSame(
            ['local_urise/table_card', 'local_urise/table_list', self::SIMPLELIST],
            array_column($simple->switchtemplates['templates'] ?? [], 'template')
        );
        $cards = $this->table(['switchtemplates' => 1], 'unifiedcards', 'local_urise/table_card');
        $this->assertSame(
            ['local_urise/table_card', 'local_urise/table_list', 'local_urise/table_listtext'],
            array_column($cards->switchtemplates['templates'] ?? [], 'template')
        );
    }

    /**
     * The other course shortcodes do not get the areas of the compact list.
     */
    public function test_cards_are_not_affected(): void {
        $loaded = $this->load($this->table(['hidecolumns' => 'umfang'], 'unifiedcards', 'local_urise/table_card'));
        $this->assertSame('local_urise/table_card', $loaded['template']);
        $this->assertArrayHasKey('cardbody', $loaded['row']);
        foreach (array_keys(shortcodes::simplelist_areas()) as $area) {
            $this->assertArrayNotHasKey($area, $loaded['row']);
        }
    }
}
