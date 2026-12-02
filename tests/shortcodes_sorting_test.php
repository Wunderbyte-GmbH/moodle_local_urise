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
 * Tests of the sorting of the course shortcodes of local_urise when a page holds several of them.
 *
 * A table keeps its sorting in the session under its unique id, and a reload via ajax (e.g. when the user
 * comes back to the browser tab) sorts the table by what is stored there. Every shortcode on a page therefore
 * needs a unique id of its own. With a shared id, the last shortcode on the page decided the sorting of all the
 * others on the next reload.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_urise\shortcodes::unifiedview
 *
 * @runInSeparateProcess
 * @runTestsInSeparateProcesses
 */
final class shortcodes_sorting_test extends advanced_testcase {
    /** @var string The cards template. */
    private const CARDS = 'local_urise/table_card';

    /** @var string The list template. */
    private const LISTTEMPLATE = 'local_urise/table_list';

    /** @var array Arguments of the cards shortcode: the latest start date first. */
    private const CARDSARGS = ['sortby' => 'coursestarttime', 'sortorder' => 'desc', 'requirelogin' => 'false'];

    /** @var array Titles of the options, in the order the cards shortcode shows them (start date descending). */
    private const BYSTARTDESC = ['Sorttest Charlie', 'Sorttest Alpha', 'Sorttest Delta', 'Sorttest Bravo'];

    /**
     * Tests set up: a booking instance with options whose order by title differs from the order by start date.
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

        // The shortcodes show the options of the booking instances chosen in the settings of local_urise.
        set_config('multibookinginstances', $booking->id, 'local_urise');
        set_config('shortcodessetinstance', $booking->cmid, 'local_urise');

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        // Title => start of the option in days from now.
        $options = ['Sorttest Alpha' => 30, 'Sorttest Bravo' => 10, 'Sorttest Charlie' => 40, 'Sorttest Delta' => 20];
        foreach ($options as $text => $days) {
            $start = strtotime("+$days days");
            $plugingenerator->create_option((object) [
                'text' => $text,
                'bookingid' => $booking->id,
                'optiondateid_0' => 0,
                'daystonotify_0' => 0,
                'coursestarttime_0' => $start,
                'courseendtime_0' => $start + HOURSECS,
            ]);
        }

        $PAGE->set_context(context_course::instance($course->id));
        $PAGE->set_course($course);
        $PAGE->set_url(new \moodle_url('/local/urise/tests/shortcodes_sorting_test.php'));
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
     * Build the table of a shortcode on the current page.
     *
     * @param string $shortcode
     * @param array $args
     * @param string $template
     * @return \local_wunderbyte_table\wunderbyte_table
     */
    private function build_table(string $shortcode, array $args, string $template) {
        $env = new stdClass();
        $next = function () {
        };
        [$table] = shortcodes::unifiedview($shortcode, $args, null, $env, $next, $template);
        return $table;
    }

    /**
     * Render a shortcode on the current page, like a page request does.
     *
     * @param string $shortcode
     * @param array $args
     * @param string $template
     * @return string the hash of the cached table definition
     */
    private function render_shortcode(string $shortcode, array $args, string $template): string {
        $table = $this->build_table($shortcode, $args, $template);
        $table->printtable(100, $table->useinitialsbar, $table->downloadhelpbutton);
        return $table->tablecachehash;
    }

    /**
     * Reload a table through the data webservice without any sorting given, like coming back to the browser tab does.
     *
     * @param string $hash
     * @return array titles of the options in the order of the rows
     */
    private function reload_titles(string $hash): array {
        $_POST = [];
        $result = load_data::execute($hash, 0, '', '', '', 0, 0, '', '');

        // The rows follow each other in the content, so the first position of a title gives the position of its row.
        $positions = [];
        foreach (self::BYSTARTDESC as $title) {
            $position = strpos($result['content'], $title);
            $this->assertNotFalse($position, "The option '$title' is missing in the reloaded table.");
            $positions[$title] = $position;
        }
        asort($positions);
        return array_keys($positions);
    }

    /**
     * Shortcodes that share a page with the cards shortcode. Without a sortby argument they are sorted by the title.
     *
     * @return array
     */
    public static function second_shortcode_provider(): array {
        return [
            'filterview' => ['filterview', ['search' => 1, 'requirelogin' => 'false'], self::CARDS],
            'unifiedlist' => ['unifiedlist', ['all' => 1, 'requirelogin' => 'false'], self::LISTTEMPLATE],
            'unifiedcards with other arguments' => ['unifiedcards', ['all' => 1, 'requirelogin' => 'false'], self::CARDS],
        ];
    }

    /**
     * The cards keep the sorting of their shortcode on a reload, also when another shortcode follows on the page.
     *
     * @dataProvider second_shortcode_provider
     * @param string $shortcode the shortcode that follows the cards on the page
     * @param array $args
     * @param string $template
     */
    public function test_reload_keeps_the_sorting_when_another_shortcode_is_on_the_page(
        string $shortcode,
        array $args,
        string $template
    ): void {
        $hash = $this->render_shortcode('unifiedcards', self::CARDSARGS, self::CARDS);
        $this->assertSame(self::BYSTARTDESC, $this->reload_titles($hash), 'The cards alone are sorted by their shortcode.');

        // The second shortcode of the page is rendered after the cards, and stores its own sorting in the session.
        $this->render_shortcode($shortcode, $args, $template);

        $this->assertSame(
            self::BYSTARTDESC,
            $this->reload_titles($hash),
            "The shortcode '$shortcode' on the same page must not change the sorting of the cards."
        );
    }

    /**
     * Every shortcode has a unique id of its own, and it is the same on every request.
     */
    public function test_uniqueid_is_distinct_per_shortcode_and_stable(): void {
        $cards = $this->build_table('unifiedcards', self::CARDSARGS, self::CARDS)->uniqueid;

        $this->assertSame(
            $cards,
            $this->build_table('unifiedcards', self::CARDSARGS, self::CARDS)->uniqueid,
            'The same shortcode gets the same unique id on every request, the choices of the user are stored under it.'
        );

        $uniqueids = [$cards];
        foreach (self::second_shortcode_provider() as [$shortcode, $args, $template]) {
            $uniqueids[] = $this->build_table($shortcode, $args, $template)->uniqueid;
        }
        // The same arguments in another shortcode are another table as well.
        $uniqueids[] = $this->build_table('unifiedlist', self::CARDSARGS, self::LISTTEMPLATE)->uniqueid;

        $this->assertSame($uniqueids, array_values(array_unique($uniqueids)), 'No two shortcodes share a unique id.');
        foreach ($uniqueids as $uniqueid) {
            $this->assertMatchesRegularExpression('/^[a-zA-Z0-9_]+$/', $uniqueid);
        }
    }
}
