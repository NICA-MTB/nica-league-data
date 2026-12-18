# NICA League Data (WordPress plugin)

Teams, staff, sponsors and events (with optional event pages, results and photos) that the league director manages in the WordPress admin, plus CSV export so the data can be moved later. Separate from **NICA HubSpot Events**; both can be active at once (everything here is prefixed `nld_` / `nld-`).

No ACF. The fields are built in. New menu: **League Data** with Teams, Staff, Sponsors, Events, and Export & settings.

## Install

Plugins > Add New > Upload, activate. Then League Data > Export & settings > set **League name** (for example `Indiana`). It is added as a `league` column in every CSV.

## What gets entered

| Menu | Fields |
|---|---|
| Teams | name (title), logo, city, season, address, latitude, longitude, contact 1 role/name/email, contact 2 role/name/email, Facebook, Instagram, website, display order |
| Staff | name (title), title/role, email, photo, bio (the main editor), display order |
| Sponsors | name (title), logo, website, tier, display order |
| Events | name (title), start date, end date, **event type** (dropdown), **"Give this event its own page"** checkbox, header image, venue, address, registration link, **results links**, **photo links**, description (the main editor) |

- Results links and Photo links take as many rows as needed. Each row has an optional short label ("Saturday") and a link.
- Teams: type the address or city and click **Find map pin**; it fills latitude and longitude (uses OpenStreetMap search from the editor's own browser). Or type them by hand.
- Display order: lower numbers first, blank goes last (then alphabetical).
- **Published** items show on the site. Draft items stay hidden.
- Link fields accept `www.site.com` and add `https://` on save. Anything that isn't a web link is dropped.

## Event pages and event types

- **Event page checkbox.** Checked: the event gets a page at `yoursite.org/events/event-name/` (description, date, map, Register / Results / Photos buttons, share button), and its title links there in the lists. Unchecked: no page. Its address answers 404, it is left out of the sitemap, and its title is plain text. The event still appears in `[league-events]` and `[event-results]`.
- **Changing /events/.** League Data > Export & settings > *Event page URL*. The rewrite rules rebuild by themselves on save.
- **All events page.** Put `[league-events]` on a normal page, and enter that page's address under *All events page*; event pages then show an "All events" link back to it.
- **Event types** are a managed list: League Data > Event types. The Event form shows them as a dropdown, so spellings stay consistent. The list starts with Race, Camp, Clinic, Group Ride, Coach Training, Team Event, Volunteer Day, Meeting, Other; rename, add or delete freely. Renaming a type updates every event that uses it. The CSV's `event_type` column holds the type's name.
- **Use one events plugin per site.** This plugin and NICA HubSpot Events both claim `/events/`, so don't activate them together. When the site moves to HubSpot events, deactivate this one (its data stays, and the CSV export carries it over).
- **Hero spacing.** The page header image/color starts under your theme's header. If the title sits too high or low, change `--nld-header-offset` (default 190px desktop, 110px mobile) in `assets/display.css`.
- **Own layout.** Copy `templates/single-event.php` to `your-theme/nica-league-data/single-event.php`.

## Shortcodes

```
[league-events]                      upcoming events, in the layout chosen under Events > Event settings
[league-events layout="timeline"]    one page with its own layout: bars, timeline or grid
[league-events show="past" type="Race" limit="6" layout="grid" columns="2" filter="no"]
[event-results]                      Results & Photos page, year dropdown, opens on the latest year
[event-results default="all"]        opens on All years   (or default="2025")
[league-teams]                       map with pins + a team list beside it
[league-teams map="no" season="Fall"]
[league-staff]                       circles; click one for the bio pop-up
[league-sponsors heading="League Sponsors"]    rotating logo carousel
[league-sponsors per_view="4" interval="6"]    interval in seconds, 0 = no auto-rotate
```

- **Layouts.** Events > **Event settings** has a layout picker with pictures: **Bars** (full-width dark cards, the default and the best fit for events with many buttons), **Timeline** and **Grid** (classic cards, `columns="2"` or `"3"`). A shortcode can override it with `layout="bars|timeline|grid"`. Shortcodes written before layouts existed that use `columns="2"` or `"3"` keep the Grid. Directors see a one-time notice on the Dashboard and Events screens pointing to the picker.
- **Colors.** Event settings has three: **Accent** (badges, race labels, timeline dots, outlined buttons), **Button** (the filled button; follows the accent when left alone) and **Dark card** (Bars and the event page header; a deep shade of the league color when left alone). Text colors, white or near-black, are worked out from them. Older, longer color settings still apply until the page is saved once.
- **Race label.** A title like `Race #1 – Ride With Honor` (also `Round 2: ...`, `Stage 3 - ...`) shows as a small label "Race #1" above the title "Ride With Honor" in Bars and Timeline. Only number-style prefixes are split; other titles are left alone. `add_filter( 'nld_split_title', ... )` changes the rule.
- `[league-events]` shows upcoming events by default (`show="upcoming|past|all"`), soonest first (past: newest first). `type=` takes the type name; the filter buttons appear when there is more than one type.
- `[event-results]` lists every published Event that has a results or photo link, newest first. `/results-photos/?event_year=2025` opens that year.
- A single plain link reads "Results" / "Photos"; several read "Photos – Saturday" or "Photos – 2".
- **Teams.** Click a pin (or a name in the list) and a pop-up shows the team's logo, city, season, address, coaches, links and Directions. The list sits beside the map on wide layouts; on phones the map comes first with a **Show list** button below it. On phones one finger scrolls the page and two fingers move the map. Teams without a pin appear in the list and open their details in place. `per_page` is no longer used (old shortcodes still work).
- Staff without a bio are not clickable.
- **Color.** Everything follows your `--leaguePrimaryColor`: outlines, pins and highlights use it directly; date tiles, event cards and the event page header use a deep shade worked out from it. To fix a shade for one league: `.nld-teams, .nld-results-wrap, .nld-single, .nld-events-wrap { --nld-dark: #212d52; }`.
- **Buttons.** *Register* is the one filled button (your `leaguePrimaryBtn`); Results, Photos and Learn More are outlined. A link label that already says "Results" or "Photos" is used as is.
- The carousel pauses on hover and has a Pause button; it does not auto-rotate for people who ask their device for reduced motion.
- The map uses the bundled Leaflet with OpenStreetMap tiles (free, no key). Light use only; to change the tiles: `add_filter( 'nld_map_tiles', fn() => array( 'url' => 'https://.../{z}/{x}/{y}.png', 'attribution' => '...' ) );`
- Put the shortcodes in a Nimble Builder shortcode module (a bare shortcode in the classic editor can pick up stray `<p>` tags).

## CSV export

League Data > Export & settings > **Download CSV** for each category, or the "Export CSV" link above each list. Needs Editor or Administrator.

- Opens in Excel and Google Sheets (UTF-8, quoted fields).
- Column names match the HubDB columns planned for the later move: `name, logo, city, season, ..., league, sort, show`. Events add `event_type` (name), `has_page` (1/0) and `image`.
- Images export as the full-size file URL. Several links in one cell, one per line as `Label | https://...`.
- `show` is 1 for published, 0 for drafts. `bio` / `description` hold the HTML.
- Cells that start with `=`, `+`, `@` get a leading `'` so a spreadsheet never runs them as formulas.
- File name: `indiana-team-2026-11-23.csv`.

## League profile and tokens

League Data > **League profile** holds what makes this league *this league*: name, short name, state, state abbreviation, up to three colors, and six logos. Each becomes a token you can type anywhere:

```
[league_name]  [league_short_name]  [league_state]  [league_state_abbr]  [league_year]
[league_logo_circle]  [league_logo_oval]
[league_logo_lockup_abbreviation]  [league_logo_lockup_abbreviation_white]
[league_logo_lockup_full]  [league_logo_lockup_full_white]
```

- **Logos are pasted web addresses** (your HubSpot file links), not Media Library picks. A small preview shows next to each. Options: `[league_logo_circle width="120" align="center" class="x" alt="..."]` (`align` is `center`, `left` or `right`), `[league_logo_oval url="yes"]` (the address only).
- **Your own tokens:** one per line, `name | value`. Use them for anything that differs by league: `facebook | https://facebook.com/...` gives `[league_facebook]` (the address) and `[league_facebook link="yes" text="Follow us"]` (a link). The same works for email (`email | info@x.org`) and phone. A custom token can't reuse a built-in name.
- **Page text and Nimble Builder text modules** run tokens as shortcodes. **Page titles, menu labels, widget titles and the browser tab title** are not shortcode-aware, so the plugin swaps tokens there itself (switch off on the profile page if you don't want it). An unknown token is left as typed; a known token with nothing filled in disappears.
- **Colors: three, all optional.** Primary, Secondary and Tertiary (set only the ones the league uses). Under them, choose which color is used for **links, headings, callout block background and callout block button**. Each dropdown offers this league's three colors and the nine NICA colors (Red, Blue, Navy, Sunrise, Pale Orange, Subtle Red, Muted Blue, Cloud, Gray). The live preview looks like a real page (heading, link, a `leaguePrimaryBtn`-style button, and a callout with a title and button). Left on *Leave to the theme*, the callout shows as a dark panel with an outlined button; the preview shows the result and warns when links are hard to read on white or the callout button blends into the callout. The plugin prints these CSS variables in the page head: `--leaguePrimaryColor`, `--leagueSecondaryColor`, `--leagueTertiaryColor`, `--leagueLinkColor`, `--leagueLinkHoverColor`, `--leagueHeadingColor`, `--leagueCalloutBg`, `--leagueCalloutText`, `--leagueCalloutButton`, `--leagueCalloutButtonText`, `--leagueCalloutButtonHover`, `--leagueInitials` and `--leagueInitialsRows` (the state abbreviation in quotes, once or as three rows, for decorative CSS text: `content: var(--leagueInitialsRows)` with `white-space: pre`), plus `--league…On` (readable text color for each of the three). The `…Text` and `…On` colors are picked automatically, white or near-black, whichever reads better.
- **Wiring your theme once:** the profile page shows a ready-to-paste CSS block. Each rule is `color: var(--leagueLinkColor, #your-current-color)`: put the color your theme uses today after the comma. A role left on *Leave to the theme* prints nothing, so that fallback applies and nothing changes until a league picks a color. If the theme also sets these variables itself, remove its copy (whichever loads last wins; the plugin prints on `:root, body` at the end of the head).
- **A token in a page title also lands in the page's web address** if you type it before the page is first saved (`welcome-to-league_name`). Set the page slug by hand, or save the page once without the token.
- **WP-CLI** (on the server, over SSH): `wp nld profile export > profile.json`, `wp nld profile import profile.json`, `wp nld import teams teams.csv [--update] [--no-images]` (categories: teams, staff, sponsors, events).
- **New league in minutes:** on the finished site, *Download profile (.json)*. On the new site, *Import profile*. Then import the four CSVs if the new league starts from existing data. Logos are just web addresses, so they carry over as they are.
- The CSV `league` column uses the League name from Export & settings, or the profile's name when that is blank.

## Updating the plugin (no reimport)

Events, teams, staff, sponsors, event types and the profile live in the database, not in the plugin folder, so replacing the plugin files never touches them. On one site: Plugins > Add New > Upload Plugin, choose the zip, and pick **Replace current with uploaded**. Over SSH on many sites: `wp plugin install /path/nica-league-data.zip --force --activate`.

**Automatic update notices from GitHub:** put the repository address on the `NLD_GITHUB_REPO` line near the top of `nica-league-data.php` once (or define it in wp-config.php), then publish a new **Release** on GitHub for each version, tagged like `v0.5.1`, with the `Version:` line in the plugin header raised to match. Each site then shows "Update available" (Dashboard > Updates > "Check again" skips the wait). Requirements that commonly trip this up: the repo's top level must hold `nica-league-data.php` (not a folder inside it); a tag alone is not a release; a private repo needs `NLD_GITHUB_TOKEN`. League Data > Export & settings shows whether the repository is connected.

## CSV import

League Data > Export & settings > **Import from CSV**. Pick the category, choose the file, click Import. It reads the files the export makes, so moving a site's data into a fresh install (or back in after a theme rebuild) is: export each category, set up the new site, import each category.

- **Skip or update.** Entries are matched by name (events: name + start date). *Skip* leaves existing entries alone, so running it twice is safe. *Update* overwrites them with the CSV values, only for the columns the file has.
- **Images.** A logo or photo address that is already in this site's Media Library is reused. Otherwise, if the box is ticked, the file is downloaded into the Media Library (the old site must still be online). Anything that fails is listed after the import and left blank.
- **Event types** in the CSV are matched by name; a new name is added to the Event types list.
- Dates may be `2027-03-14` or `3/14/2027`. `show` = 1 publishes, 0 makes a draft. Results/photos use `Label | https://...`, one per line.
- Unknown columns, bad dates and invalid season values are reported or left blank, never guessed. The `league` column is ignored.
- Limits: 5 MB, 3000 rows per file. Needs Editor or Administrator. Edit/Excel-saved CSVs (including Windows encoding) are fine.
- Import in this order if you like: Sponsors, Staff, Teams, Events (they don't depend on each other).

## Changing the fields

Everything is in `NLD_Fields::schema()`. To add a field without editing the plugin: `add_filter( 'nld_schema', function ( $s ) { $s['nld_team']['fields'][] = array( 'key' => 'jersey_color', 'label' => 'Jersey color', 'type' => 'text' ); return $s; } );` Types: text, textarea, url, email, number, date, select (with `options`), checkbox, image, links. New fields save and appear in the CSV only if you also add the column name to `layout()` in `class-nld-export.php`.

## Notes

- Uninstalling or deactivating keeps all data.
- Teams, staff and sponsors have no public pages (no `/team/xyz/` URLs); they only show through the shortcodes. Events have pages only when the checkbox is on.
- After updating from 0.1.0, the first page load rebuilds the rewrite rules once. If an event page ever 404s unexpectedly, Settings > Permalinks > Save.
- Tested on a WordPress copy: saving, validation, image picker, repeater links, export, all four shortcodes, both plugins active together. Not tested on your real site or theme.

## Tests

`php tests/util-test.php`
