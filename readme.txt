=== ShelterKit Shelter Details ===
Contributors: jeromewincek
Tags: animal shelter, rescue, contact information, structured data, block bindings
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your shelter's name, address, phone, email, Brand color and social media, entered once and shown with core blocks, patterns and search engine data.

== Description ==

ShelterKit Shelter Details is one place for your shelter's own details, and the blocks to show them, with any block theme and no other plugin.

Enter them once under **Settings → Shelter Details**:

* the shelter's name, street address, town or city, state or county, postal code and country;
* phone, email and website;
* the Tax ID (EIN);
* a Brand color;
* links to the shelter's Facebook, Instagram, TikTok, YouTube, X, Bluesky, Threads, LinkedIn and Mastodon profiles.

Change a detail there, and every page that shows it changes with it.

= Show them with core blocks =

* **Paragraphs, headings and buttons** can show any detail: the name, the address on one line or with the phone, the phone, email or website, the Tax ID, or a copyright line. A button bound to the phone, email or website calls, writes or opens it.
* **Social Icons** link to the profiles you entered. An icon for a service you haven't filled in stays hidden.
* **Four patterns:** contact details, contact buttons, a copyright and Tax ID line, and social links.
* **A block bound to a detail you haven't filled in** is left out of the page, rather than showing an empty line.

= One accent color =

The Brand color, or with none, your theme's own button color, becomes one accent that ShelterKit plugins and themes can use. It comes with a text color that reads on it, and a version of the accent that reads as text on your page.

= Site Health and search engines =

* **Tools → Site Health** recommends filling in an address, phone or email, and its Info tab lists which details are filled in, never what they hold, for support questions.
* **Structured data, if you switch it on,** tells search engines your site belongs to an animal shelter, with its name, address, phone and social profiles. With SEOPress, Slim SEO or The SEO Framework it refines what that plugin already says. With Yoast SEO, Rank Math or All in One SEO it adds nothing, so search engines never see two descriptions of the same organisation.

= Part of ShelterKit =

ShelterKit is a family of free plugins for animal shelters. [ShelterKit Pets](https://wordpress.org/plugins/shelterkit-pets/), for adoptable animals and kennel cards, and the other ShelterKit plugins all read the same Shelter Details, so a shelter enters its address once.

= Privacy =

Shelter Details makes no requests to other sites. Your details are stored in your own database, and shown only where you place them.

== Installation ==

1. Install and activate the plugin.
2. Go to **Settings → Shelter Details** and fill in what you have.
3. In the editor, insert one of the Shelter patterns, or connect a paragraph, heading or button to a detail in the block's settings.

== Frequently Asked Questions ==

= Do I need another ShelterKit plugin? =

No. Shelter Details works on its own.

= I already use ShelterKit Pets. Do I need this too? =

You don't have to. ShelterKit Pets and ShelterKit Donations carry their own copy of Shelter Details, so the screen is already there. With this plugin installed, you get Shelter Details updates as soon as they're released: whichever copy is newest is the one that runs.

= What happens to my details if I delete the plugin? =

They stay. Other ShelterKit plugins use them too, and if you reinstall, you'll find them as you left them.

= Does it work with a classic theme? =

The screen, the accent, Site Health and structured data do. Patterns and connected blocks work wherever you use the block editor.

= Will it add structured data on its own? =

No. It is off until you check **Describe this site as an animal shelter in its structured data** under Settings → Shelter Details, and it needs an address, phone number or email to say anything.

== Screenshots ==

1. Settings → Shelter Details: the shelter's name, address, contact details and Brand color, entered once.
2. Social media profiles, and the switch that describes the shelter to search engines.
3. The contact details and social links patterns on a page in Twenty Twenty-Five. Every line comes from Shelter Details, and only services with a profile show an icon.
4. Any paragraph, heading or button can show a detail: pick it from the block's Attributes panel, which lists each field with its current value.
5. Site Health's Info tab says which copy of Shelter Details is running, here beside the one bundled in ShelterKit Pets, and which details are filled in.

== Changelog ==

= 1.8.0 =
* The first release as a plugin of its own. ShelterKit Pets and ShelterKit Donations keep their own copy, and whichever is newest runs.
* The Shelter Details screen's introduction no longer mentions a ShelterKit Pets feature.

= 1.7.0 =
* A Site Health test, "Shelter contact details", and a Shelter Details section in Site Health's Info tab.
* The address and phone on one line, for any block.
* AnimalShelter structured data for search engines, switched on under Settings → Shelter Details.
* Social media profiles, shown by core's Social Icons block, and a social links pattern.
* A version of the accent color that stays readable as text.

The full history is in [CHANGELOG.md](https://github.com/jwincek/shelterkit-profile/blob/main/CHANGELOG.md).
