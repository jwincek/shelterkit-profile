<?php
/**
 * Plugin Name:       ShelterKit Shelter Details
 * Plugin URI:        https://github.com/jwincek/shelterkit-profile
 * Description:       Your shelter's name, address, phone, email, Brand color and social media, entered once under Settings → Shelter Details and shown with core blocks, patterns and structured data for search engines.
 * Version:           1.8.0
 * Requires at least: 6.9
 * Requires PHP:      8.1
 * Author:            Jerome Wincek
 * Author URI:        https://github.com/jwincek
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shelterkit-shelter-details
 *
 * @package ShelterKit_Shelter_Details
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ShelterKit Pets and ShelterKit Donations carry their own copy of Shelter
// Details. Every copy registers here, and on plugins_loaded the registry loads
// the highest version present, so this plugin and those copies can be active
// together. Copies of equal versions hold the same code, and differ only in
// whose translations their strings use.
//
// includes/shelterkit/ is made from src/ by bin/sync-shelter-profile.sh, with
// this plugin's text domain, as each plugin makes its copy. Never edit it:
// change src/ and run `composer plugin:copy`.
require_once __DIR__ . '/includes/shelterkit/class-shelterkit-profile-versions.php';
ShelterKit_Profile_Versions::register( '1.8.0', __DIR__ . '/includes/shelterkit/class-shelterkit-profile.php' );
