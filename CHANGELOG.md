# Changelog

Versions are `ShelterKit_Profile::VERSION`. Releases before 1.4.0 were made by hand inside the plugins named below. 1.4.0 is the first release from this repository.

## [1.8.0] - 2026-12-23

The profile as a plugin of its own, ShelterKit Shelter Details, ready to submit to WordPress.org (#25): its main file and readme, the shared CI and release workflow, and its listing art and screenshots. `src/` changes in one string.

- **The repository is also a plugin, ShelterKit Shelter Details** (`shelterkit-shelter-details`), to submit to WordPress.org (#25). Its main file registers a copy of `src/` in `includes/shelterkit/`, made by `composer plugin:copy` with the plugin's own text domain, so on a site with ShelterKit Pets or Donations the highest version still loads. It has a WordPress.org readme, and uninstalling it deletes nothing, since the shelter's details are shared. `src/` is unchanged, and the plugins keep their copies.
- **The plugin is checked and built as every ShelterKit plugin is,** with shelterkit-dev v1.4.0's shared workflows and scripts (#25): PHPCS, `php -l` up to the newest PHP, PHPUnit on WordPress 6.9 to 7.2 and on the newest PHP, `bin/versions.php`, and the built zip with Plugin Check. CI now ends with one "CI passed" job for branch protection.
- **WordPress.org listing assets for the plugin** (#25), in `.wordpress-org/`: an icon and banner in the ShelterKit plugins' shared style, with a house and an "i" badge, and five screenshots of a fictional shelter, captioned in the readme. Their sources are in `assets-src/`, with a script that renders the icon and banner and one that captures the screenshots, plus demo content that refuses to run on a site with another shelter's details. The release workflow checks the screenshots against their captions before every build, and the build leaves `assets-src/` out.
- **The Shelter Details screen's introduction names no plugin's feature.** It said the details were used for "printed kennel cards", which only ShelterKit Pets makes, and the screen now also runs without Pets. It now reads "Entered once and used everywhere the shelter identifies itself: in blocks and patterns on your site, and in every ShelterKit plugin." This is the one change to `src/`, so plugins pick it up at their next sync, and one translatable string changes.
- **A tag builds the plugin's zip and publishes nothing,** until WordPress.org approves the plugin and the `PUBLISH_PLUGIN` repository variable is set. `.distignore` keeps everything but the plugin's own files out of the zip.

## [1.7.0] - 2026-12-23

What ShelterKit Pets did for the shelter's details, moved into the profile, so sites without Pets get it too: Site Health (#15), the address and phone on one line (#14), and the AnimalShelter structured data (#13). And the shelter's social profiles, for Social Icons (#10), and a version of the accent for text (#21).

- **A Site Health test, "Shelter contact details",** added by the copy that loads, whichever plugins are active. It is "recommended" until an address, phone or email is filled in, with a link to Shelter Details, and its wording names no plugin. It keeps the ID Pets used, `shelterkit_profile_contact_details`, now `ShelterKit_Profile::SITE_HEALTH_TEST`, so a site still running Pets 3.2.0 to 3.4.0 shows one row, with Pets' wording.
- **A "ShelterKit Shelter Details" section in Site Health's Info tab:** the version loaded and the plugin folder it came from, every copy registered, which fields are filled in (never what they hold), whether a Brand color is set, and the accent's colors.
- **A binding key, `address_phone`:** the address and phone on one line, joined by a translatable ` · `, or whichever of the two is filled in. It's what Pets' kennel card shows through its own `petsync/shelter` source, which Pets can now hand to the profile. A block bound to it is left out when neither is filled in. Unlike Pets' line, a town without a street shows, as the `address` key does.
- **AnimalShelter structured data,** in a new file, `class-shelterkit-profile-schema.php`, which the copy that loads loads from beside itself. A "Search engines" checkbox on Shelter Details switches it on; it's off by default and stored in its own option, `shelterkit_structured_data`. With no SEO plugin, every page gets a JSON-LD block built from the shelter's details, once an address, phone or email is filled in. With SEOPress, Slim SEO or The SEO Framework, the organization they already describe becomes an AnimalShelter and nothing is added. With Yoast SEO, Rank Math or All in One SEO, nothing happens. Site Health's Info section says which applies.
  - **Moved from ShelterKit Pets 3.4.0,** with its checkbox wording, apart from one description: the details are described on every page, not on pet pages, and an email alone is enough.
  - **While Pets 1.3.0 to 3.4.0 is active,** with its own copy, the profile's does nothing, so a page never gets two descriptions and the screen never shows two checkboxes.
- **Social profiles in Shelter Details,** in a "Social media" section: Facebook, Instagram, TikTok, YouTube, X, Bluesky, Threads, LinkedIn and Mastodon, stored as `social_facebook` and so on. Only an `https://` address is kept; an `http://` one is saved as `https://`, and anything else as blank. New public methods: `social_services()`, `social_profiles()` and `sanitize_social_url()`.
- **A Social Icon's link can be bound to Shelter Details,** with a new binding key, `social`. The profile makes core's Social Icon `url` bindable. An icon links to the profile for its own service, and isn't printed while that profile is blank; an icon for another service keeps its own link. The editor offers `social` only on a Social Icon, and only `social` there.
- **A "Shelter social links" pattern** for footers: Social Icons with a bound icon for all nine services, so a profile filled in later appears without the page being edited.
- **The AnimalShelter structured data lists the social profiles** as `sameAs`.
- **Site Health's Info section** names the services with a profile, never the addresses.
- **`binding_value()` is for plugins to call too,** from an older bindings source of their own, so its signature is now fixed.
- **The accent as text, `--shelterkit-accent-text`,** printed with the other accent properties. It reaches 4.5:1 on the page, on a 4% panel of the text color and on the 10% accent tint. With a `theme.json`, it is `color-mix(in srgb, var(--shelterkit-accent) N%, currentcolor)`, keeping the most of the accent that reads, up to 70%, so it also adapts inside sections with colors of their own. When the accent is the page's text color, as with the button colors of Twenty Twenty-Four and Twenty Twenty-Five, it is plain `currentcolor`. When the page's own text can't carry it, and on classic themes, it is a fixed color, moved toward black or white only as far as it has to; a classic theme's is worked out from its Customizer background color. It is left out when the page's colors aren't known, and plugins keep their own fallback.
  - **`accent_colors()`** returns `accent_text`, the color it gives on the page.
  - **A new public method, `accent_text( $accent )`,** works out the same kind of value for a block's own accent, from a hex color or a palette color's custom property.
  - **Site Health's Info section** shows it as "Accent as text": the share and the color it gives on the page, the text color, or the fixed color.
- **Fixed:** a stored field that isn't text, such as an array written by other code, read as "Array" with a PHP warning, wherever the profile was read. It now reads as blank.

## [1.6.0] - 2026-12-21

The Brand color as one accent for every ShelterKit plugin (#12).

- **Three custom properties on `:root`,** printed by the copy that loads, on the front end and in the editor's canvas: `--shelterkit-accent`, `--shelterkit-on-accent` and `--shelterkit-accent-hover`. Plugins read them between a block's own Accent and their own defaults, starting with each plugin's release that syncs this version.
- **Without a Brand color, the accent is the theme's button colors,** changes made in the Site Editor included, when the theme has a `theme.json`. A translucent background is flattened onto the page. Otherwise nothing is printed.
- **Text on the accent always reaches 4.5:1:** the theme's button text when it does, otherwise white, or black when white doesn't. The text reaches it on the hover shade too.
- **New public methods:** `accent_colors()`, `brand_color()` and `block_color()`. `block_color()` replaces the copies Pets and Donations each carried.
- **The Brand color field** now says that leaving it blank uses the theme's button colors. Its warning about white text on a light color is now a note that blocks put black text on it.
- `white_text_contrast()` shares the new contrast code. Its results are unchanged.

## [1.5.0] - 2026-12-18

Shelter Details in any block (#2).

- **A block bindings source, `shelterkit/profile`.** Paragraphs, headings, list items, buttons, images and navigation links can show the shelter's name, address or any part of it, phone, email, website and tax ID. Two prepared lines are offered too: `Tax ID: …` and `© year name`.
  - Bound to a button's or navigation link's URL, the phone calls, the email writes, the website opens, and the address searches a map; the `shelterkit_profile_directions_url` filter changes the map.
  - A block bound to a blank field is not printed.
  - The copy that loads registers the source itself; plugins call nothing.
- **Three patterns** in a "Shelter" category: contact details, contact buttons, and a copyright and tax ID line. Each is built with the shelter's current details as its saved text, which WordPress shows if no ShelterKit plugin is active.
- **`shelterkit-profile-bindings.js`,** the editor's half of the source. It gives the editor each field's value and the list of fields for the block's Attributes panel. Plain JavaScript, no build step, and every string comes from PHP.
- **A binding may name a location,** reserved for the multiple locations planned next (#4). This version knows only `main`, which is also what a binding without a location means. A block bound to any other location keeps its saved text, in the editor and on the page, so where this copy is the one loaded it never shows the main location's details as its own.
- **Shelter Details is always at Settings → Shelter Details,** registered by the copy that loads. Before, the plugin carrying the newest copy put the screen in its own menu, so it moved between Pets and Donations whenever the other one synced a newer copy.
  - The screen ID is now `settings_page_shelterkit-profile`, and `ShelterKit_Profile::PAGE` holds its slug, which is unchanged.
  - `add_settings_page()` still works for plugins written for 1.4.0, but ignores the menu it is given and never lists the screen twice.
  - The old Pets address, `edit.php?post_type=vcps_pet&page=shelterkit-profile`, redirects to the new one, which WordPress would otherwise refuse.
- **The sync script copies every file in `src/`, and itself.** A sync replaces `bin/sync-shelter-profile.sh` with the release's copy, and `--check` fails when they differ or a file is missing. Plugins on an older script copy this one by hand once.

## [1.4.0] - 2026-12-13

- **Brand color.** Shelter Details gains one hex color that blocks use for buttons, links and highlights (ShelterKit Pets #168). The sanitiser, `sanitize_color()`, keeps a 3- or 6-digit hex and nothing else, because the value is printed into stylesheets.
- WordPress's color picker on that field, loaded on the Shelter Details screen alone.
- A warning under the field when white text on the color is below 4.5:1, from `white_text_contrast()`.
- Moved into this repository. Plugins now carry a copy made by `bin/sync-shelter-profile.sh` instead of a hand-made one. The header comments say so, and the classes and `render_page()` gained docblocks. There is no change in behavior.

## [1.3.0] - 2026-08-24

- **Saving merges into the stored option instead of replacing it** (ShelterKit Donations). A copy that does not know a field no longer erases it.

## [1.2.0] - 2026-08-23

- **Tax ID** field, `tax_id` (ShelterKit Donations 3.0.0).

## [1.1.0] - 2026-08-17

- Two actions for the host plugin: `shelterkit_profile_settings` adds fields to the Shelter Details form, and `shelterkit_profile_saved` saves them (ShelterKit Pets, for its structured-data setting).

## [1.0.0] - 2026-08-17

- The shared profile: one class, one option (`shelterkit_organization`), and the Shelter Details screen (ShelterKit Pets).
