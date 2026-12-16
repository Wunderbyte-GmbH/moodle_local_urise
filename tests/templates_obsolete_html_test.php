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
 * Tests that the templates use no obsolete HTML.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_urise;

use advanced_testcase;

/**
 * Tests that the templates use no obsolete HTML.
 *
 * The HTML validation of the mustache lint reports obsolete attributes as warnings. This test
 * finds them without the lint.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class templates_obsolete_html_test extends advanced_testcase {
    /**
     * No iframe of a template has the obsolete attribute "scrolling". Scrollbars are hidden with CSS
     * in the page the frame shows (styles.css: body.local-urise-megamenu-preview-desktop).
     */
    public function test_iframes_have_no_scrolling_attribute(): void {
        global $CFG;

        $templates = glob($CFG->dirroot . '/local/urise/templates/*.mustache');
        $this->assertNotEmpty($templates);
        foreach ($templates as $template) {
            $this->assertDoesNotMatchRegularExpression(
                '/<iframe\b[^>]*\sscrolling\s*=/is',
                file_get_contents($template),
                basename($template) . ' has an iframe with the obsolete attribute "scrolling".'
            );
        }

        // The replacement in CSS must be there, otherwise the desktop preview shows scrollbars.
        $this->assertMatchesRegularExpression(
            '/body\.local-urise-megamenu-preview-desktop\s*\{[^}]*overflow:\s*hidden/',
            file_get_contents($CFG->dirroot . '/local/urise/styles.css')
        );
    }
}
