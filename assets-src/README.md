# Listing artwork and screenshots

Sources for the ShelterKit Shelter Details page on WordPress.org. The files in `../.wordpress-org/` are made from them: edit here, then render or capture again.

Neither this folder nor `.wordpress-org/` ships to users. `.distignore` excludes both, and the build fails if either reaches the zip. When the plugin is published, the release workflow syncs `.wordpress-org/` to the plugin's `assets/` folder on WordPress.org, which sits beside `trunk/`, not inside it.

## Icon and banner

`icon.svg` and `banner.svg` are the sources. Render the PNGs with Chrome through Playwright:

```sh
PLAYWRIGHT_PATH=/path/to/node_modules/playwright node assets-src/render.js
```

It writes `icon-256x256.png`, `icon-128x128.png`, `banner-772x250.png` and `banner-1544x500.png`, and copies `icon.svg` beside them. Chrome renders them rather than `rsvg-convert`, because the banner's title and pills were spaced against Chrome's Helvetica Neue, and another renderer's font metrics would move them.

### The ShelterKit system

Shared with ShelterKit Pets, Donations and Events, so the family reads as one set. Their `assets-src/README.md` files have the same table.

| Element | Value |
| --- | --- |
| Icon background | vertical `#17A398` → `#0B6E67`, `rx="56"` on 256 |
| Banner background | diagonal `#17A398` → `#0E7E76` → `#095B55` |
| Glyph | solid white, one shape, holes punched with a mask |
| Badge | `#0B6E67` ring, `#FBBF3C` → `#EE9613` fill, white symbol, at (192,192) |
| Tagline | `#BFF0EA`, 19px |
| Pills | `#BFF0EA` at 95%, `#0B5F59` text, 30px tall, `rx="15"` |

Each plugin keeps that shell and changes the glyph and the badge's symbol. Pets has two arrows, Donations a plus and Events a clock. Shelter Details has a house, for the shelter, and an "i", for the information about it.

### What is specific to this one

- **The house is centred on x=102, not 128**, like the Events calendar, so the badge has clear space. The ring crops the house's corner the same way it crops the calendar's.
- **The door is punched through**, so the background gradient shows in it. A flat teal door would band against the gradient.
- **The outline is stroked with round joins**, which softens the roof and corners at small sizes.
- **The "i" is solid white on the amber disc**, like the Donations plus. A white disc with the "i" punched out was tried first and read as a plain dot in the 40px search row.
- **The title is 41px, with -0.4 letter spacing.** "ShelterKit Shelter Details" is 26 characters, the longest in the family, and at that size it ends where the Donations title does. Baselines and the pill row match the other three banners, which is worth checking again after any edit by stacking the four 772×250 banners.
- **The pill text is weight 500.** Chrome draws 600 as bold with Helvetica Neue, which looked heavier than the other banners' pills.

## Screenshots

`screenshots/fixtures.php` sets up demo content and `screenshots/capture.js` takes the shots. Use a throwaway site with Twenty Twenty-Five, ShelterKit Shelter Details active, and a user who can manage options.

```sh
wp eval-file assets-src/screenshots/fixtures.php setup

PLAYWRIGHT_PATH=/path/to/node_modules/playwright \
WP_URL=http://example.local WP_USER=admin WP_PASS='<throwaway password>' \
node assets-src/screenshots/capture.js screenshots-draft
```

- **The demo content** is the fictional Larkspur Lane Animal Shelter, the same one ShelterKit Pets' demo data uses: its details, a Brand color, three social profiles, and a "Visit us" page built from the contact details and social links patterns.
- **The fixtures refuse to run** on a site whose Shelter Details name another shelter, so a real shelter's details can't be overwritten or reach a screenshot.
- **Screenshot 5** shows Site Health listing two copies of Shelter Details, so take it with ShelterKit Pets active too: activate Pets, run the capture with `SHOTS=5`, then deactivate it.
- **The capture script** reaches only the site itself and blocks every other host, so no outside request runs and nothing from outside appears in a shot.

Review `screenshots-draft/`, copy the keepers into `.wordpress-org/`, then remove the demo page:

```sh
wp eval-file assets-src/screenshots/fixtures.php teardown
```

`screenshot-N.png` pairs with the Nth caption in `readme.txt`'s `== Screenshots ==` section, by position only. `bin/check-screenshots.sh` checks they agree, and the release workflow runs it before every build.
