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

/**
 * Tests of the customurl argument of the filterview shortcode of local_urise.
 *
 * @package local_urise
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class shortcodes_customurl_test extends advanced_testcase {
    /**
     * The url of the customurl argument is read from a plain url and from a link, urls of other sites are refused.
     *
     * @covers \local_urise\shortcodes::resolve_customurl
     *
     * @dataProvider customurl_provider
     *
     * @param string $value value of the argument, {wwwroot} stands for the url of the site
     * @param string|null $expected expected url without the wwwroot, null when the value must be refused
     */
    public function test_resolve_customurl(string $value, ?string $expected): void {
        global $CFG;

        $url = shortcodes::resolve_customurl(str_replace('{wwwroot}', $CFG->wwwroot, $value));

        if ($expected === null) {
            $this->assertNull($url);
            return;
        }

        $this->assertNotNull($url);
        $this->assertSame($CFG->wwwroot . $expected, $url->out(false));
    }

    /**
     * Values of the customurl argument.
     *
     * @return array
     */
    public static function customurl_provider(): array {
        return [
            'relative url' => ['/course/index.php?categoryid=6', '/course/index.php?categoryid=6'],
            'relative url with spaces around' => ['  /course/index.php?categoryid=6 ', '/course/index.php?categoryid=6'],
            'relative url, ampersand saved by the editor' => [
                '/course/index.php?categoryid=6&amp;browse=courses',
                '/course/index.php?categoryid=6&browse=courses',
            ],
            'absolute url of this site' => ['{wwwroot}/course/index.php?categoryid=6', '/course/index.php?categoryid=6'],
            // The shortcode filter removes the quotes of the attributes of the link.
            'link created by the urltolink filter' => [
                '<a href={wwwroot}/course/index.php?categoryid=6 class=_blanktarget>{wwwroot}/course/index.php?categoryid=6</a>',
                '/course/index.php?categoryid=6',
            ],
            'link with quotes and one attribute only' => [
                '<a href="{wwwroot}/course/index.php?categoryid=6">Link</a>',
                '/course/index.php?categoryid=6',
            ],
            'url of another site' => ['https://evil.example/course/index.php?categoryid=6', null],
            'link to another site' => ['<a href=https://evil.example/ class=_blanktarget>Link</a>', null],
            'javascript' => ['javascript:alert(1)', null],
            'text only' => ['Link', null],
            'path not starting at the root of the site' => ['course/index.php?categoryid=6', null],
            'protocol relative url of another site' => ['//evil.example/course/index.php', null],
            'empty' => ['', null],
        ];
    }
}
