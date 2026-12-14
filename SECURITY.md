# Security policy

## Reporting a vulnerability

Please report security problems privately, through GitHub:
**[Report a vulnerability](https://github.com/jwincek/shelterkit-profile/security/advisories/new)**
(the Security tab of this repository). Please do not open a public issue or
pull request for anything that could put a site at risk before it is fixed.

The code here runs only as a copy inside the ShelterKit plugins, so a problem
in it is a problem in each of them. A report here is enough: a fix is
released from this repository and synced into every plugin.

A useful report says:

- the profile version (`ShelterKit_Profile::VERSION`) or the plugin and its
  version, and the WordPress and PHP versions;
- what an attacker can do, and what they need first;
- steps to reproduce it.

## What is public by design

**Shelter Details**, the shelter's own name, address, phone, email, website,
tax ID and brand color, is meant to be seen. The plugins print it on pages,
kennel cards, receipts and structured data.

What should **not** be possible, and is worth reporting if you find a way:

- reading or saving the Shelter Details screen without `manage_options`, or
  saving it without its nonce;
- a stored value that reaches a page, a stylesheet or an email without being
  escaped for it (the brand color is printed into CSS, which is why it is held
  to a hex color);
- one plugin's copy erasing fields that another copy saved.

## Out of scope

WordPress core and other plugins: report those to their own projects. For
WordPress core, that is the
[WordPress HackerOne program](https://hackerone.com/wordpress).
