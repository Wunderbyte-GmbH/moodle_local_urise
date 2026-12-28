# Compact list

A list of booking options with one row per option, as an alternative to the cards. The shortcode is
`[unifiedsimplelist]`. It takes the same arguments as `[unifiedcards]` (filter, search, sort, paging,
category and so on) and two of its own for the columns.

Screen design: Figma "UWI_LeXA_Design", frame "02_Listingpage-Simple_1728x1117px" (node `5963:34103`),
row "Kurskachel_vs1" (node `5963:35250`). The design only covers the desktop width.

## Shortcode

```
[unifiedsimplelist all=1 filter=1 search=1 sort=1 filterontop=1 perpage=12]
[unifiedsimplelist all=1 hidecolumns="umfang,format"]
[unifiedsimplelist all=1 showcolumns="teacher,location,description"]
```

| Area of the row | Columns | Shown by default |
|---|---|---|
| Title | `text`, `description` | `text` always, `description` per setting `shortcodelists_showdescriptions` |
| Below the title | `organisation`, `teacher`, `location` | `organisation` |
| Competences | `kompetenzen` | yes |
| Top right | `botags` (badge), `bookings`, `action` (edit menu) | all |
| Facts on the right | `showdates`, `umfang`, `kurssprache`, `format`, `bookingopeningtime`, `bookingclosingtime` | the first four, the last two per setting |
| Bottom right | `invisibleoption`, `price` (price and button of the booking plugin), `course` | all |

`showcolumns` and `hidecolumns` take the column names, separated by commas. The title cannot be hidden,
unknown names are ignored. A column without a value takes no space in a row.

Guests can only page, sort and search with `requirelogin=false`, as in the other lists.

With `switchtemplates=1` the selector offers cards, list and the compact list.

## Where things are

| Part | Files |
|---|---|
| Shortcode, areas and default columns | `classes/shortcodes.php` (`unifiedsimplelist()`, `simplelist_areas()`, `generate_table_for_simplelist()`) |
| Column arguments, own table definition per shortcode | `classes/table/urise_table.php` (`$listcolumns`, `$idsalt`, `recreateidstring()`) |
| Templates | `templates/table_listsimple_container.mustache`, `table_listsimple.mustache`, `table_listsimple_row.mustache`, `table_listsimple_cell.mustache` |
| Styles | `styles.css`, from "Compact list." to the end |
| Tests | `tests/shortcodes_simplelist_test.php` |

## Things to know

- The table hands the columns of an area over in the order of its query, not in the order of the area.
  The row puts them in place with the CSS property `order`. Keyboard and screen reader follow the order of
  the query.
- Tables with the same query on the same page would share one cached definition. The compact list adds the
  template and the unique id of the shortcode to the id of the table, so every shortcode keeps its columns.
- Price and button come from the booking plugin and the theme (`bookit_button.mustache`). The list only
  sets size and position. The theme fixes the height of the button at 36 px.
- The paging is the one of the theme with page numbers. The design shows "Page 1 of 6" with two arrows.
- Below 768 px the right part of a row moves below the left part and the button takes the full width.
