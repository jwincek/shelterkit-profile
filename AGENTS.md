# AGENTS.md

How coding agents should work on ShelterKit Profile. Read the [README](README.md) before changing anything, its "Rules" above all: they are what keep copies of different versions safe on the same site. This file lists what is easy to get wrong despite them.

## Everything in `src/` runs on every site

Each ShelterKit plugin that carries the profile, today ShelterKit Pets and ShelterKit Donations, copies the files in a release's `src/` into its own `includes/shelterkit/` with `bin/sync-shelter-profile.sh`. The repository root is also a plugin, ShelterKit Shelter Details, with one more copy in its own `includes/shelterkit/`. A site with two of those plugins has two copies, possibly of different versions, and only the highest version loads.

So:

- **Code in `src/` must run on the plugins' floors,** PHP 8.1 and WordPress 6.9, next to a copy of any other version. An older copy may still be running, saving, or answering a newer plugin's calls.
- **Fields, binding keys, pattern names and the accent's custom properties are only ever added, and the registry's public methods never change,** not even by an addition, as the README's Rules say. They are stored in sites' databases and post content, read by plugins' stylesheets, or called by copies already installed.
- **`SourceContractTest` records promises to copies already on sites.** When it fails, the change is usually what needs rethinking. Update the test only for a deliberate decision, such as a new file in `src/`, and say so in the pull request.
- **The quoted string `'shelterkit'` is the text domain and nothing else.** The sync rewrites every occurrence to the plugin's slug, so an option, hook or menu slug can never be exactly that string.
- **A new file in `src/` ships to every site,** and `SourceContractTest` lists the files, so adding one is a decision to explain in the pull request.
- **`includes/shelterkit/` is generated from `src/`.** Never edit it. After changing `src/`, run `composer plugin:copy` and commit the result; CI fails while the two differ.
- **Everything in `bin/` except `sync-shelter-profile.sh` is a copy from shelterkit-dev.** Never edit those copies: change them in shelterkit-dev, and update them here with `bin/sync-shelterkit-dev.sh`.

## Checking a change

```sh
composer lint        # PHPCS
composer test        # PHPUnit against WordPress
composer test:sync   # the sync script, against a throwaway plugin
composer test:js     # the editor script, against a stub of wp.blocks
composer plugin:check  # the plugin's copy matches src/
bin/versions.php check # every version agrees
bin/build-dist.sh --zip  # the plugin's zip, as a release builds it
bin/check-screenshots.sh # the screenshots and the readme's captions agree
```

The README's "Developing" section explains the test library and how to try an unreleased change in a real plugin with `SHELTERKIT_PROFILE_SOURCE`. A plugin's `--check` fails until the change is released and synced from its tag, which is the point.

A fix comes with the test that would have caught it, and that test fails once the fix is reverted. Try it.

A change to something a WordPress.org screenshot shows, such as the Shelter Details screen, the editor's field list or Site Health's section, needs the screenshots captured again. `assets-src/README.md` explains how, on a throwaway site with the fictional demo shelter. Never capture them on a site with a real shelter's details.

## Planned changes

Several changes are already designed in open issues: Locations (#4 and #5), a plugins tab and setup checklist (#8 and #11), and a shared Accent panel in the editor (#12), and the plugin's release workflow and WordPress.org listing (#25). Read the issue that covers a change before starting it, and keep its decisions or say in the issue why not.

## Pull requests and releases

A person reviews and merges pull requests, and decides when to release. Agents prepare both, and don't merge.

- **Work on a branch** and open a pull request.
- **A release pull request** bumps `ShelterKit_Profile::VERSION` and its `@version` tag together, runs `bin/versions.php set X.Y.Z` (the plugin's header, the readme's `Stable tag` and the dated `CHANGELOG.md` heading), adds the readme's changelog section, and runs `composer plugin:copy`. Version numbers come only from here, and two copies claiming one version collide.
- **Never push a `v*` tag unless asked.** CI checks the tag against `VERSION`, and `release.yml` builds the plugin from it; plugins then sync from it. Don't set the `PUBLISH_PLUGIN` variable or add WordPress.org secrets: the account owner does that once the plugin is approved.
- **After a release, each plugin that carries the profile needs its own pull request:** run `bin/sync-shelter-profile.sh vX.Y.Z` there, regenerate the plugin's translation template if it commits one, and add a changelog line.
- **Put every `@` word in backticks** in commit messages, pull request descriptions, issues, comments and release notes, docblock tags such as `@since` and `@param` included. GitHub links a bare one to the account of that name, and in a pull request, issue or comment notifies that person.

## This repository is public

Nothing about a particular shelter, site, person or machine goes into code, tests, fixtures, commits, pull requests or issues: no real names, addresses, phone numbers, tax IDs, site URLs or local paths. Invent example data.

## Markdown

Don't hard-wrap Markdown in this repository: a paragraph is one line, as in the README.
