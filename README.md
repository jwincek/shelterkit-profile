# ShelterKit Profile

The shelter's own name, address, contact details, tax ID and brand color, stored once for every ShelterKit plugin, and the Shelter Details screen that edits them.

This repository is the profile's source. It is not a plugin and is never installed on a site. Each ShelterKit plugin carries its own copy in `includes/shelterkit/`, made from a tagged release by `bin/sync-shelter-profile.sh`.

## Why a copy in every plugin

WordPress.org reviews one plugin per author at a time, so a separate Profile plugin would queue behind everything else, and every plugin that needed it would queue behind it. Instead, each plugin ships the same two files. This is Action Scheduler's pattern:

- Every plugin registers its copy and that copy's version.
- On `plugins_loaded`, the highest version present is the one that loads.
- All copies read and write one option, `shelterkit_organization`.
- Any plugin works installed alone.

Before this repository existed, the copies were maintained by hand, and they drifted twice:

- The fix that made saving merge into the stored option, rather than replace it, reached Pets nearly four months after Donations.
- A new field was first given a version number that a sibling plugin had already shipped.

## The files

| File | What it is |
|---|---|
| `src/class-shelterkit-profile.php` | `ShelterKit_Profile`: the fields, reading and saving, and the Shelter Details screen. |
| `src/class-shelterkit-profile-versions.php` | `ShelterKit_Profile_Versions`: the registry that picks which copy loads. |
| `bin/sync-shelter-profile.sh` | The script each plugin carries, unchanged, to make and check its copy. |

## Using it in a plugin

Copy `bin/sync-shelter-profile.sh` into the plugin's `bin/`. Then register the copy at file scope in the main plugin file, not on a hook, so the registry sees every plugin's copy before it chooses:

```php
require_once __DIR__ . '/includes/shelterkit/class-shelterkit-profile-versions.php';
ShelterKit_Profile_Versions::register( '1.4.0', __DIR__ . '/includes/shelterkit/class-shelterkit-profile.php' );
```

Then:

```sh
bin/sync-shelter-profile.sh v1.4.0   # make or replace the copy from a release
bin/sync-shelter-profile.sh --check  # fail unless the copy is exactly that release
```

The sync:

- clones the tag;
- rewrites the placeholder text domain to the plugin's own, read from the main file's `Text Domain:` header;
- writes `includes/shelterkit/`;
- sets the version in the `register()` call.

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

It fails on a hand edit, a wrong domain, an extra file, or a `register()` version that differs from the copy. When a newer release exists, it prints a notice but does not fail.

## Rules

These keep copies of different versions safe on the same site.

1. **Never edit a copy.** Change this repository, tag a release, and sync.
2. **Version numbers come only from here.** They form one sequence for the whole family, and the highest wins. Two copies that both claim the same version would collide in the registry.
3. **Saving merges and never replaces.** A copy saves only the fields it declares. An older copy, left running when the plugin carrying a newer one is deactivated, must not erase the newer fields.
4. **Fields are only ever added.** Never rename or remove one, because an older copy may still read or write it.
5. **The registry's public methods are frozen.** Whichever plugin loads first defines `ShelterKit_Profile_Versions`, and that is not necessarily the plugin with the highest version. A newer plugin may be talking to an older registry. `SourceContractTest` fails if a public method is added, removed or changed.
6. **The quoted `'shelterkit'` is the text domain and nothing else.** The sync rewrites every occurrence of it. Option names, hooks and menu slugs must never be exactly that string; `SourceContractTest` checks this.
7. **Uninstalling a plugin must not delete `shelterkit_organization`.** The option belongs to the shelter, and other ShelterKit plugins may still use it.

## Releasing

1. Change `src/`, and bump `ShelterKit_Profile::VERSION` and its `@version` tag together.
2. Add a `CHANGELOG.md` entry, then open a PR and merge it once CI is green.
3. Tag the merge commit `vX.Y.Z` and push the tag. CI checks that the tag matches `VERSION`.
4. In each plugin, on a branch:
   - run `bin/sync-shelter-profile.sh vX.Y.Z`;
   - regenerate the POT;
   - add a line to the plugin's changelog.

## Developing

```sh
composer install
bash bin/install-wp-tests.sh <db> <user> <pass> <host> 7.2   # an explicit version: "latest" is not a tag
composer test        # PHPUnit against WordPress
composer test:sync   # the sync script, against a throwaway plugin
composer lint        # PHPCS
```

To try an unreleased change in a plugin, point the sync at a local checkout:

```sh
SHELTERKIT_PROFILE_SOURCE=~/path/to/shelterkit-profile bin/sync-shelter-profile.sh
```

The plugin's `--check` fails until the change is released and synced from its tag, which is the point.

## License

GPL-2.0-or-later.
