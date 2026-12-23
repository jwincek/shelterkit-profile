<?php
/**
 * Removing ShelterKit Shelter Details deletes nothing, on purpose.
 *
 * The shelter's details (`shelterkit_organization`) and the "Search engines"
 * setting (`shelterkit_structured_data`) are shared by every ShelterKit plugin.
 * ShelterKit Pets and ShelterKit Donations carry their own copy of Shelter
 * Details and go on reading them after this plugin is gone, and someone who
 * reinstalls it finds them as they left them. The README's rule 7 asks the
 * same of every plugin.
 *
 * @package ShelterKit_Shelter_Details
 */

declare( strict_types = 1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
