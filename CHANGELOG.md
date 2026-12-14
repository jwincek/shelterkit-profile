# Changelog

Versions are `ShelterKit_Profile::VERSION`. Releases before 1.4.0 were made by hand inside the plugins named below. 1.4.0 is the first release from this repository.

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
