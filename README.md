# urise Dashboard #

TODO Describe the plugin shortly here.

TODO Provide more detailed description here.

## Shortcode password ##

For security reasons, future versions will only render the shortcodes of this plugin when they are used with the shortcode password of mod_booking, e.g.:

```text
[unifiedlist password="my$passw0rd"]
```

The password is the setting "Password" in the section "Shortcode settings" of the plugin settings of mod_booking (`booking | shortcodespassword`). It is the same password for the shortcodes of mod_booking and of this plugin.

To give sites time to switch, nothing changes for now except for a warning:

- The shortcodes of this plugin are rendered as before, with or without the password, also when a shortcode password is set.
- Directly above the output of every shortcode that is used without the shortcode password, a warning with a link to the setting is shown. When no shortcode password is set at all, it asks to set one and to use it in all shortcodes. When a password is set and the shortcode does not have it (or has a wrong one), it asks to use the shortcode password.
- Only users who can change the plugin settings (capability `moodle/site:config`) see the warning. All other users see the shortcode as before.
- To get rid of the warning, set the shortcode password and add `password="..."` to every shortcode. Mind the shortcodes of mod_booking (`[courselist]`, `[allbookingoptions]`, ...): they already enforce the password, so as soon as it is set they show "Shortcodes are protected by passwords" instead of their content until the password is added to them.
- The small shortcode `[navbarhtml]` is exempt: it only renders the HTML of a setting, shows no warning and needs no password.
- The pages of this plugin that render a shortcode themselves ("All courses" (allekurse.php) and "My courses" (meinekurse.php)) show no warning and need no password: there is no place to add it. This only holds for the shortcode of the page itself, not for shortcodes in texts shown on it.
- The warning comes from mod_booking, so the plugin requires mod_booking 2026121602 or later.

## Installing via uploaded ZIP file ##

1. Log in to your Moodle site as an admin and go to _Site administration >
   Plugins > Install plugins_.
2. Upload the ZIP file with the plugin code. You should only be prompted to add
   extra details if your plugin type is not automatically detected.
3. Check the plugin validation report and finish the installation.

## Installing manually ##

The plugin can be also installed by putting the contents of this directory to

    {your/moodle/dirroot}/local/urise

Afterwards, log in to your Moodle site as an admin and go to _Site administration >
Notifications_ to complete the installation.

Alternatively, you can run

    $ php admin/cli/upgrade.php

to complete the installation from the command line.

## License ##

2024 Wunderbyte Gmbh <info@wunderbyte.at>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
