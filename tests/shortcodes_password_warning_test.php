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

/**
 * Tests for the warning about shortcodes that are used without the shortcode password.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_urise;

use advanced_testcase;
use core_component;
use mod_booking\shortcodes_handler;

/**
 * Tests for the warning about shortcodes that are used without the shortcode password.
 *
 * The shortcodes of local_urise do not enforce the shortcode password of mod_booking yet. They are
 * rendered in any case, admins get a warning above them when the password is missing.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_urise\shortcodes
 */
final class shortcodes_password_warning_test extends advanced_testcase {
    /** @var string CSS class that marks the warning in the output. */
    private const WARNINGCLASS = 'mod-booking-shortcode-nopassword-warning';

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        // No booking instances are chosen (multibookinginstances), so the shortcodes show a message only.
    }

    /**
     * Renders the shortcode of this test.
     *
     * @param array $args arguments of the shortcode
     * @return string
     */
    private function render(array $args = []): string {
        return shortcodes::unifiedlist('unifiedlist', $args, null, (object)[], fn($text) => $text);
    }

    /**
     * Without a shortcode password, an admin sees the warning directly above the shortcode.
     */
    public function test_admin_is_warned_when_no_password_is_set(): void {
        $this->setAdminUser();
        $warning = shortcodes_handler::missing_password_warning('unifiedlist');
        $this->assertStringContainsString(
            get_string('shortcodeswithoutpasswordwarning', 'mod_booking', (object)[
                'shortcode' => 'unifiedlist',
                'url' => (new \moodle_url(
                    '/admin/settings.php',
                    ['section' => 'modsettingbooking'],
                    'admin-shortcodespassword'
                ))->out(),
            ]),
            $warning
        );

        $output = $this->render();
        $this->assertStringStartsWith($warning, $output);
        $this->assertSame($warning . get_string('nobookinginstancesselected', 'local_urise'), $output);
        $this->assertSame(1, substr_count($output, self::WARNINGCLASS));
    }

    /**
     * With a shortcode password, the shortcode is still rendered without it, but the admin is warned.
     * With the password there is no warning.
     */
    public function test_admin_is_warned_when_shortcode_has_not_the_password(): void {
        $this->setAdminUser();
        set_config('shortcodespassword', 'top_secret123', 'booking');

        foreach ([[], ['password' => 'wrong']] as $args) {
            $output = $this->render($args);
            $this->assertStringStartsWith(shortcodes_handler::missing_password_warning('unifiedlist', $args), $output);
            $this->assertStringContainsString('without the shortcode password', $output);
            $this->assertStringContainsString(get_string('nobookinginstancesselected', 'local_urise'), $output);
        }

        $output = $this->render(['password' => 'top_secret123']);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringContainsString(get_string('nobookinginstancesselected', 'local_urise'), $output);
    }

    /**
     * Other users never see the warning.
     */
    public function test_other_users_are_not_warned(): void {
        $this->setUser($this->getDataGenerator()->create_user());
        $output = $this->render();
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringContainsString(get_string('nobookinginstancesselected', 'local_urise'), $output);

        set_config('shortcodespassword', 'top_secret123', 'booking');
        $this->assertStringNotContainsString(self::WARNINGCLASS, $this->render());
    }

    /**
     * [navbarhtml] is exempt: it shows no warning, also to admins.
     */
    public function test_navbarhtml_shows_no_warning(): void {
        $this->setAdminUser();
        set_config('extrashortcodeone', 'Communities of U:RISE', 'local_urise');
        $output = shortcodes::navbarhtml('navbarhtml', ['category' => 'communities'], null, (object)[], fn($text) => $text);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringContainsString('Communities of U:RISE', $output);
    }

    /**
     * The pages of this plugin render their shortcodes as trusted: no warning there, while the same
     * shortcode in a text shows it.
     */
    public function test_shortcodes_rendered_by_pages_show_no_warning(): void {
        // Without the filter, a shortcode in a text stays text.
        if (!array_key_exists('shortcodes', core_component::get_plugin_list('filter'))) {
            $this->markTestSkipped('The plugin filter_shortcodes is not installed.');
        }
        filter_set_global_state('shortcodes', TEXTFILTER_ON);
        $this->setAdminUser();

        $this->assertStringContainsString(self::WARNINGCLASS, format_text('[unifiedlist]', FORMAT_HTML));
        $output = shortcodes_handler::render_trusted('[unifiedlist]', FORMAT_HTML);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
        $this->assertStringNotContainsString('[unifiedlist]', $output, 'The shortcode was rendered.');
    }
}
