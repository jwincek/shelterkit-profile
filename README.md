# ShelterKit Profile

The shelter's own name, address, contact details, tax ID and brand color, stored once for every ShelterKit plugin, and the Shelter Details screen that edits them. Since 1.5.0 they also reach blocks: core blocks can show them, and three patterns are built from those blocks. Since 1.6.0 the Brand color, or else the theme's button color, is one accent for every ShelterKit block.

This repository is the profile's source. Each ShelterKit plugin carries its own copy in `includes/shelterkit/`, made from a tagged release by `bin/sync-shelter-profile.sh`. The repository is also a plugin of its own, ShelterKit Shelter Details, which carries one more copy, for sites that want Shelter Details without another ShelterKit plugin: see [The plugin](#the-shelterkit-shelter-details-plugin).

## Why a copy in every plugin

WordPress.org reviews one plugin per author at a time, so a separate Profile plugin would queue behind everything else, and every plugin that needed it would queue behind it. Instead, each plugin ships the same files. This is Action Scheduler's pattern:

- Every plugin registers its copy and that copy's version.
- On `plugins_loaded`, the highest version present is the one that loads.
- All copies read and write one option, `shelterkit_organization`.
- Any plugin works installed alone.

Before this repository existed, the copies were maintained by hand, and they drifted twice:

- The fix that made saving merge into the stored option, rather than replace it, reached Pets nearly four months after Donations.
- A new field was first given a version number that a sibling plugin had already shipped.

The ShelterKit Shelter Details plugin doesn't replace the copies. WordPress.org lets a directory plugin require only plugins hosted there, so no plugin can require it before it is approved, and afterwards the copies stay as the fallback for sites without it (#25).

## The files

| File | What it is |
|---|---|
| `src/class-shelterkit-profile.php` | `ShelterKit_Profile`: the fields, reading and saving, the Shelter Details screen, the blocks side (the bindings source, the patterns and the accent), and Site Health. |
| `src/class-shelterkit-profile-versions.php` | `ShelterKit_Profile_Versions`: the registry that picks which copy loads. |
| `src/class-shelterkit-profile-schema.php` | `ShelterKit_Profile_Schema`: the shelter in structured data, for search engines. Loaded by the copy of `class-shelterkit-profile.php` that wins, from beside itself. Since 1.7.0 |
| `src/shelterkit-profile-bindings.js` | The editor's half of the bindings source. Plain JavaScript, no build step. |
| `bin/sync-shelter-profile.sh` | The script each plugin carries, unchanged, to make and check its copy. |
| `shelterkit-shelter-details.php` | The ShelterKit Shelter Details plugin's main file: it registers the plugin's copy. |
| `includes/shelterkit/` | The plugin's copy of `src/`, made by `composer plugin:copy`. Never edited by hand. |
| `readme.txt`, `uninstall.php` | The plugin's WordPress.org readme, and its uninstall file, which deletes nothing. |
| `.wordpress-org/` | The plugin's WordPress.org banner, icon and screenshots. A published release syncs it to the plugin's `assets/` there. |
| `assets-src/` | Their sources: the icon and banner SVGs, the script that renders them, and the demo content and script for the screenshots. See [`assets-src/README.md`](assets-src/README.md). |
| `.distignore` | What the plugin's build leaves out: everything but the main file, `readme.txt`, `uninstall.php`, `LICENSE` and `includes/`. |
| `bin/build-dist.sh`, `bin/versions.php` and the other shared scripts | Copies from [shelterkit-dev](https://github.com/jwincek/shelterkit-dev), as every ShelterKit plugin carries. Everything in `bin/` is one, except `sync-shelter-profile.sh`. |

Everything in `src/` ships in every plugin.

## The ShelterKit Shelter Details plugin

The repository root is also a plugin, ShelterKit Shelter Details, with the slug and text domain `shelterkit-shelter-details`, to submit to WordPress.org (#25). It is one more copy, registered like any plugin's, so on a site with ShelterKit Pets or Donations the highest version loads, whichever plugin carries it.

- **`includes/shelterkit/` is generated.** `composer plugin:copy` runs the sync script with `SHELTERKIT_PROFILE_SOURCE=.`: it copies `src/`, rewrites the text domain to the plugin's, and sets the version in the main file's `register()` call. After changing `src/`, run it and commit both. `composer plugin:check`, which CI runs, fails when the copy differs from `src/`. Pull request diffs collapse the copy, through `.gitattributes`.
- **Uninstalling deletes nothing.** The shelter's details belong to every ShelterKit plugin, as rule 7 says.
- **Its version is the profile's.** The header's `Version`, the `register()` call and the readme's `Stable tag` all equal `ShelterKit_Profile::VERSION`, and `PluginTest` fails if they don't.
- **CI checks it as every ShelterKit plugin is checked,** with shelterkit-dev's shared workflow: PHPCS, `php -l` from PHP 8.1 to the newest PHP, PHPUnit on every WordPress version from `Requires at least` to `Tested up to`, `bin/versions.php check`, the shared scripts, and the built zip with Plugin Check. The profile's own jobs sit beside it, and branch protection requires only the last one, "CI passed".
- **A tag builds the zip and publishes nothing yet.** `release.yml` checks the tag, the versions and the release notes, builds and checks the zip, and keeps it with the run for 14 days. A zip handed out before WordPress.org approves the slug would install under a folder it might not keep, and never update. Once the plugin is approved, set the repository variable `PUBLISH_PLUGIN` to `true` and add the `SVN_USERNAME` and `SVN_PASSWORD` secrets: each tag then attaches the zip to a GitHub release and deploys it to WordPress.org.
- **Its WordPress.org banner, icon and screenshots are in `.wordpress-org/`,** made from the sources in `assets-src/`. The art follows the ShelterKit plugins' shared system, with a house and an "i" badge. The screenshots show a fictional shelter, and `assets-src/README.md` says how to render and capture them again. Before every build, the release workflow checks that the screenshots and the readme's captions agree.
- **No translation template is committed.** WordPress.org builds one from the code, and a committed one would need regenerating with every string change in `src/`.

## Using it in a plugin

Copy `bin/sync-shelter-profile.sh` from a release into the plugin's `bin/`. Then register the copy at file scope in the main plugin file, not on a hook, so the registry sees every plugin's copy before it chooses:

```php
require_once __DIR__ . '/includes/shelterkit/class-shelterkit-profile-versions.php';
ShelterKit_Profile_Versions::register( '1.7.0', __DIR__ . '/includes/shelterkit/class-shelterkit-profile.php' );
```

Then:

```sh
bin/sync-shelter-profile.sh v1.7.0   # make or replace the copy from a release
bin/sync-shelter-profile.sh --check  # fail unless the copy is exactly that release
```

The sync:

- fetches the tag;
- rewrites the placeholder text domain to the plugin's own, read from the main file's `Text Domain:` header;
- writes every file in the release's `src/` to `includes/shelterkit/`;
- sets the version in the `register()` call;
- replaces `bin/sync-shelter-profile.sh` with the release's copy, so the plugin always makes and checks its copy the way that release does.

Scripts from releases before 1.5.0 copy two fixed files and don't update themselves. To take 1.5.0 or later with one of them, copy the release's `bin/sync-shelter-profile.sh` into the plugin by hand first, then sync.

Regenerate the plugin's POT afterwards, because the profile's strings are part of it.

Add the check to the plugin's CI:

```yaml
  shared-profile:
    name: Shared profile matches its release
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
      - run: bin/sync-shelter-profile.sh --check
```

It fails on a hand edit, a wrong domain, a missing or extra file, a `register()` version that differs from the copy, or a sync script that isn't the release's. When a newer release exists, it prints a notice but does not fail.

## The Shelter Details screen

Since 1.5.0 the screen is always at **Settings → Shelter Details**, registered by whichever copy loads. A plugin registers nothing.

- **Link to it** with `menu_page_url( ShelterKit_Profile::PAGE, false )`, which returns '' for a user who can't open it.
- **Its screen ID is `settings_page_shelterkit-profile`,** for help tabs or scripts keyed on the screen.
- **Add fields to its form** with the `shelterkit_profile_settings` action, and save them on `shelterkit_profile_saved`, as before.
- **A "Social media" section,** since 1.7.0, below the shelter's details. See [Social profiles](#social-profiles).
- **Plugins written for 1.4.0** gate a call to `add_settings_page( $their_menu )` on `ShelterKit_Profile_Versions::winner()`. Under 1.5.0 that call is harmless: it ignores the menu and never lists the screen twice. Remove it when syncing 1.5.0.

Before 1.5.0 the plugin carrying the newest copy put the screen in its own menu, so it moved between Pets and Donations whenever the other one synced a newer copy. A request to the old Pets address, `edit.php?post_type=vcps_pet&page=shelterkit-profile`, now redirects to Settings. The screen is fixed only once every installed ShelterKit plugin carries 1.5.0 or later: while an older copy is the one that loads, it still uses its host's menu.

## Social profiles

Since 1.7.0, Shelter Details keeps the shelter's profile on nine services: Facebook, Instagram, TikTok, YouTube, X, Bluesky, Threads, LinkedIn and Mastodon. Each is a field of `shelterkit_organization`, `social_facebook` and so on, filled in under "Social media" on the screen.

- **Only an `https://` address is kept.** An `http://` one is saved as `https://`, since every one of these services serves its profiles over https. Anything else, such as a handle, an address without a scheme, a script or a host without a dot, is saved as blank. The address is checked again whenever it's read, so a value written straight to the option is held to the same rule.
- **`ShelterKit_Profile::social_profiles()`** returns the filled ones, service => address, in the order above. **`ShelterKit_Profile::social_services()`** returns every service with its translated name.
- **The services are core's Social Icon names,** so each has its icon. A service that isn't kept, such as GitHub, can still be added to a Social Icons block by hand, with its own link.
- **No "other profiles" list yet.** A profile on another service can't be entered here.

## In blocks

Since 1.5.0, whichever copy loads registers the following when its file loads. A plugin calls nothing to get them.

**A block bindings source, `shelterkit/profile`.** Core blocks can show any of these fields:

| Key | Shows |
|---|---|
| `name` | The shelter name, or the site title when it is blank |
| `address` | The address on one line, skipping blank parts |
| `address_phone` | The address and phone on one line, `12 Main Street, Franklin · 814-555-0100`, or whichever of the two is filled in. Not the email. Since 1.7.0 |
| `street_address`, `locality`, `region`, `postal_code`, `country` | One part of the address |
| `phone`, `email`, `url`, `tax_id` | The field as entered |
| `tax_id_line` | `Tax ID: 12-3456789`, translatable |
| `copyright` | `© 2026 Shelter name`, with the current year |
| `social` | Only for a Social Icon's link: the profile for the icon's own service. Since 1.7.0 |

Bound to a link (a Button's or a Navigation link's URL), four fields become links:
- `phone` calls the number, using the digits before any extension;
- `email` opens an email;
- `url` opens the website;
- `address` searches a map for the address. That link defaults to Google Maps, and the `shelterkit_profile_directions_url` filter changes it.

Other fields leave a link alone, and so does an Image block.

**A Social Icon's link can be bound** to `social`, since 1.7.0. Core doesn't let a Social Icon be bound, so the profile adds its `url` through the `block_bindings_supported_attributes_core/social-link` filter, keeping anything other code adds there.
- An icon for one of the nine services links to that profile, and isn't printed while the profile is blank, as core leaves out an icon with no link.
- An icon for another service keeps its own link.
- In the editor's Attributes panel, a Social Icon is offered `social` and nothing else, and every other block is offered everything else. The panel tells them apart by the context Social Icons passes its icons, since it isn't told which block it's for. So `social` is offered on any Social Icon, though it only fills the nine.

**A plugin with an older source of its own** can hand its bindings to the profile's callback, `ShelterKit_Profile::binding_value( $source_args, $block_instance, $attribute_name )`, as ShelterKit Pets plans to for its `petsync/shelter` (#14). Its signature never changes. A block bound to such a source isn't left out when its field is blank, because only `shelterkit/profile` bindings are checked for that.

**A binding may name a location:** `{"key":"phone","location":"main"}`. This version knows only the main location, whose details are the fields above, and a binding without a location means it too. A block bound to any other location keeps its saved text, in the editor and on the page, so where an older copy is the one loaded it never shows the main location's details as its own. Other locations are planned (#4).

**A block bound to a blank field is not printed,** so a missing phone leaves no empty paragraph and no Call us button that goes nowhere. If no ShelterKit plugin is active, WordPress shows each block's saved text instead.

**Four patterns** appear in the editor's "Shelter" category:
- **Shelter contact details:** name, address, phone, email and a Get directions button.
- **Shelter contact buttons:** Call us, Email us and Get directions.
- **Shelter copyright and tax ID:** one line of small text.
- **Shelter social links,** since 1.7.0: Social Icons with a bound icon for every service, so only the filled profiles show, and one filled in later appears without the page being edited. In the editor, the blank ones are dimmed, as core shows an icon with no link.

Each pattern is built from the shelter's details as they are now. Its saved text is therefore correct even where the source is missing.

**The editor script** gives the editor each field's value and the list of fields, which the block's Attributes panel offers. Without it, WordPress gives the editor only a PHP source's name, so every bound block would read "Shelter Details". The script takes every string from PHP and has nothing to translate.

## The accent

Since 1.6.0, whichever copy loads prints one accent for every ShelterKit block, on the front end and in the editor's canvas (`enqueue_block_assets`), from the `shelterkit-accent` style handle (`ShelterKit_Profile::ACCENT_STYLE`). Since 1.7.0 it also prints a version of the accent for text:

```css
:root {
	--shelterkit-accent: #7b2cbf;
	--shelterkit-on-accent: #ffffff;
	--shelterkit-accent-hover: #8f4cc9;
	--shelterkit-accent-text: color-mix(in srgb, var(--shelterkit-accent) 70%, currentcolor);
}
```

- **The accent** is the Brand color. Without one, it is the theme's own button background (`styles.elements.button.color`), changes made in the Site Editor included. A translucent background is flattened onto the page background. A theme without a `theme.json` gives no accent, because its buttons are styled by its own CSS, and neither does a background that is transparent or not a hex color. With no accent nothing is printed, and each plugin keeps its own colors.
- **The text on it** is the theme's button text, when the accent came from the theme and that text reaches 4.5:1 on it. Otherwise it is white when white reaches 4.5:1, and black when it doesn't. Black always does then.
- **The hover shade** is the accent mixed 15% toward the text, or 15% away from it when that would take the text below 4.5:1. So the text reads on both, and the shade also suits a gradient's second stop.
- **The accent as text** (since 1.7.0) reaches 4.5:1 where plugins put accent-colored text: on the page, on a 4% panel of the text color, and on the 10% accent tint behind a selected option.
  - **With a `theme.json`,** it is a share of the accent mixed with `currentcolor`: the most that reads, up to 70%. On the page, `currentcolor` is the page's text, so the value gives exactly the color worked out in PHP. Inside a section with colors of its own, it moves toward that section's text, which keeps it readable in more sections than any fixed color would.
  - **When the accent is the page's text color,** as it is with the button colors of Twenty Twenty-Four and Twenty Twenty-Five, there is no hue to keep, so it is plain `currentcolor`: the text color of whatever section it's in.
  - **When even the page's text can't carry it,** it is a fixed color instead: the accent moved toward black or white, whichever is farther from the page, only as far as it has to.
  - **On a classic theme,** whose text color the profile can't read, it is the same kind of fixed color, worked out from the Customizer's background color (`get_background_color()`).
  - **It is left out** when the page's colors aren't known: a page background that isn't an opaque hex color, a classic theme with a background image, or one without a background color.
  - **One case no accent can fix:** text in a section whose background is the accent itself, or close to it, such as a section colored with the Brand color. Use the plain text color there.

The first three are six-digit hex colors, worked out in PHP. `ShelterKit_Profile::accent_colors()` returns them as `accent`, `on_accent` and `accent_hover`, with `source` (`brand` or `theme`), and `accent_text`, the accent's text color on the page as a hex color, when it is known. It returns an empty array when there is no accent. `ShelterKit_Profile::brand_color()` returns the Brand color alone, checked again with `sanitize_color()`, or ''.

**In a plugin's stylesheet,** the shared accent sits between a block's own Accent and the plugin's defaults:

```css
.my-block__button {
	background: var(--my-accent, var(--shelterkit-accent, #2271b1));
	color: var(--my-on-accent, var(--shelterkit-on-accent, #fff));
}
.my-block__button:hover {
	background: var(--my-accent-hover, var(--shelterkit-accent-hover, #135e96));
}
.my-block__amount {
	color: var(--my-accent-text, var(--shelterkit-accent-text, color-mix(in srgb, var(--my-accent, #2271b1) 70%, currentcolor)));
}
```

A plugin that sets its own accent on a block must set that block's text, hover and accent-text colors too. Otherwise the block inherits `--shelterkit-on-accent` and `--shelterkit-accent-text`, which were chosen for the shared accent, not for the block's. Use `--shelterkit-accent-text` only for the `color` of text: never register it with `@property`, which would work `currentcolor` out once, on `:root`.

**`ShelterKit_Profile::accent_text( $accent )`** gives a block's own accent its text color, the same kind of value as `--shelterkit-accent-text`. It takes what `block_color()` returns: a hex color, or `var(--wp--preset--color--slug)`, which is looked up in the palette to work out the share and stays a custom property in the value. A translucent accent is flattened onto the page first. It returns '' when the accent or the page's colors aren't known. The block then needs a text color of its own, because the shared one was chosen for the shared accent:

```php
$accent = ShelterKit_Profile::block_color( $attributes['accentColor'] ?? '', $attributes['customAccentColor'] ?? '' );
if ( '' !== $accent ) {
	$text  = ShelterKit_Profile::accent_text( $accent );
	$style = '--my-accent:' . $accent . ';--my-accent-text:'
		. ( '' !== $text ? $text : 'color-mix(in srgb, ' . $accent . ' 70%, currentcolor)' ) . ';';
}
```

**`ShelterKit_Profile::block_color( $slug, $custom )`** turns a block's color attributes, as `withColors()` stores them, into a CSS value. A palette slug becomes `var(--wp--preset--color--slug)`, and a custom color must be a 3-, 4-, 6- or 8-digit hex color; anything else gives ''. It replaces the copies Pets and Donations each carried.

## Site Health

Since 1.7.0, whichever copy loads adds two things to **Tools → Site Health**. A plugin adds nothing.

- **A test, "Shelter contact details",** with the ID `shelterkit_profile_contact_details` (`ShelterKit_Profile::SITE_HEALTH_TEST`). It is "good" when an address, phone or email is filled in, and "recommended" otherwise, with a link to Shelter Details. The name alone doesn't count, because it falls back to the site title. Its wording names no plugin, so it holds for any mix of them.
- **A section in the Info tab, "ShelterKit Shelter Details"** (key `shelterkit-profile`, `ShelterKit_Profile::SITE_HEALTH_SECTION`), for support questions: the version that loaded and the plugin folder it came from, every copy registered, whether each field is filled in, which social profiles are (by service), whether a Brand color is set, and the accent's colors, including the accent as text and whether it's a share, the text color or a fixed color. It never lists what a field holds, because people paste "Copy site info to clipboard" into public forums. A folder's name is shown, never its path.

ShelterKit Pets 3.2.0 to 3.4.0 add a test with the same ID themselves, on a site with pets. Site Health keys tests by ID and the profile adds its own at priority 5, so while one of those is installed the site shows one row, with Pets' wording. Never rename the ID. A plugin that syncs 1.7.0 or later should remove its own copy of the test, and any row in its own Info section that repeats the profile's.

## Structured data

Since 1.7.0, a **Search engines** checkbox on Shelter Details describes the site to search engines as a schema.org [AnimalShelter](https://schema.org/AnimalShelter), from the shelter's details: its name, website (or the home page), phone, email, Tax ID and address, leaving out whatever is blank. Since 1.7.0 its social profiles are listed too, as `sameAs`, though they alone aren't enough to print anything. Whichever copy loads does this; a plugin adds nothing.

- **Off by default,** because it changes what search engines are told about a site.
- **Nothing is printed until an address, phone or email is filled in.** The name alone doesn't count, since it falls back to the site title. A half-filled description, a local business with no way to reach it, is worse than none.
- **Its own option, `shelterkit_structured_data`** (`ShelterKit_Profile_Schema::OPTION`), `'1'` when on and `''` when off. It isn't a field of `shelterkit_organization`: it's a setting rather than a detail of the shelter, and an unticked checkbox isn't posted, which the profile's merging save can't tell from a field another copy doesn't know. The checkbox posts a hidden field beside it, and the setting changes only when that arrives.

SEO plugins already describe the site as an Organization, and two descriptions of the same organization are worse than one. So what it does depends on the SEO plugin:

| SEO plugin | What it does |
| --- | --- |
| None | Prints its own JSON-LD block in `wp_head`, on every page |
| SEOPress | Changes the type SEOPress prints from `Organization` to `AnimalShelter`. A type the shelter chose there is left alone |
| Slim SEO, The SEO Framework | Changes the first `Organization` node in the graph they print to `AnimalShelter`. The rest of the node stays |
| Yoast SEO, Rank Math, All in One SEO | Nothing. There is no adapter for them yet, and printing a second organization beside theirs would be worse |

The filters were read from each plugin's own source. Site Health's Info section has a "Structured data" row saying which of these applies.

**ShelterKit Pets 1.3.0 to 3.4.0 carry their own copy,** `Petsync\Schema\Animal_Shelter`, with their own checkbox and setting (`animal_shelter_schema` in `petsync_settings`). While one of those is active, the profile's copy does nothing at all, so a page never gets two blocks and the screen never shows two checkboxes. That class name is the one place the source names a plugin's own code; `SourceContractTest` allows exactly it, in this one file. A plugin that syncs 1.7.0 or later should remove its own copy and carry its setting over by writing `shelterkit_structured_data` once.

## Rules

These keep copies of different versions safe on the same site.

1. **Never edit a copy,** this repository's `includes/shelterkit/` included. Change `src/`, tag a release, and sync.
2. **Version numbers come only from here.** They form one sequence for the whole family, and the highest wins. Two copies that both claim the same version would collide in the registry.
3. **Saving merges and never replaces.** A copy saves only the fields it declares. An older copy, left running when the plugin carrying a newer one is deactivated, must not erase the newer fields.
4. **Fields are only ever added.** Never rename or remove one, because an older copy may still read or write it.
5. **The registry's public methods are frozen.** Whichever plugin loads first defines `ShelterKit_Profile_Versions`, and that is not necessarily the plugin with the highest version. A newer plugin may be talking to an older registry. `SourceContractTest` fails if a public method is added, removed or changed.
6. **The quoted `'shelterkit'` is the text domain and nothing else.** The sync rewrites every occurrence of it. Option names, hooks and menu slugs must never be exactly that string; `SourceContractTest` checks this.
7. **Uninstalling a plugin must not delete `shelterkit_organization` or `shelterkit_structured_data`.** They belong to the shelter, and other ShelterKit plugins may still use them.
8. **Binding keys and pattern names are stored in post content.** A bound block saves `{"source":"shelterkit/profile","args":{"key":"phone"}}`, so never rename or remove a key, the `location` argument, the `main` location, the source or a pattern name.
9. **Everything in `src/` ships to every site of every plugin.** `SourceContractTest` lists the files, so adding one is a decision.
10. **The screen stays at `options-general.php?page=shelterkit-profile`.** Plugins link to it and people bookmark it, so neither the slug nor the menu moves again.
11. **The accent's custom properties are read by plugins' stylesheets.** Never rename or remove `--shelterkit-accent`, `--shelterkit-on-accent`, `--shelterkit-accent-hover` or `--shelterkit-accent-text`.

## Releasing

1. Change `src/`, and bump `ShelterKit_Profile::VERSION` and its `@version` tag together.
2. Run `bin/versions.php set X.Y.Z`. It sets the plugin's `Version` header and the readme's `Stable tag`, and turns `CHANGELOG.md`'s `## [Unreleased]` into `## [X.Y.Z]` with today's date. Then add a `= X.Y.Z =` section to the readme's changelog by hand.
3. Run `composer plugin:copy`, which updates the plugin's copy and its `register()` version.
4. If the change alters something a screenshot shows, such as the Shelter Details screen, the editor's field list or Site Health's section, capture the screenshots again, as `assets-src/README.md` describes.
5. Open a PR and merge it once CI is green. `bin/versions.php check`, `PluginTest` and the release dry run fail if any of the versions disagree.
6. Tag the merge commit `vX.Y.Z` and push the tag. CI checks that the tag matches `VERSION`, and `release.yml` builds the plugin's zip.
7. In each plugin, on a branch:
   - run `bin/sync-shelter-profile.sh vX.Y.Z`, which also updates the script;
   - regenerate the POT;
   - add a line to the plugin's changelog.

## Developing

```sh
composer install
bash bin/install-wp-tests.sh <db> <user> <pass> <host> 7.2   # an explicit version: "latest" is not a tag
composer test        # PHPUnit against WordPress
composer test:sync   # the sync script, against a throwaway plugin
composer test:js     # the editor script, against a stub of wp.blocks (Node only)
composer lint        # PHPCS
composer plugin:copy   # remake the plugin's copy after changing src/
composer plugin:check  # the plugin's copy matches src/
bin/versions.php check # every version agrees
bin/build-dist.sh --zip  # build the plugin into build/, as a release does
bin/check-screenshots.sh # the screenshots and the readme's captions agree
```

When Dependabot moves the shelterkit-dev pins in the workflows, run `bin/sync-shelterkit-dev.sh` on its branch and push the result: CI fails until the shared scripts match the release the pins name.

To try an unreleased change in a plugin, point the sync at a local checkout:

```sh
SHELTERKIT_PROFILE_SOURCE=~/path/to/shelterkit-profile bin/sync-shelter-profile.sh
```

The plugin's `--check` fails until the change is released and synced from its tag, which is the point.

## License

GPL-2.0-or-later.
