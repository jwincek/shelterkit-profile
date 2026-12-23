<?php
/**
 * Demo content for the WordPress.org screenshots: the fictional Larkspur Lane
 * Animal Shelter, which ShelterKit Pets' demo data also uses, and a page built
 * from the plugin's patterns.
 *
 * Run it with WP-CLI on a fresh, throwaway site, with ShelterKit Shelter
 * Details active and Twenty Twenty-Five as the theme:
 *
 *   wp eval-file assets-src/screenshots/fixtures.php setup
 *   wp eval-file assets-src/screenshots/fixtures.php teardown
 *
 * It refuses to run on a site whose Shelter Details name another shelter, so a
 * real shelter's details can never be overwritten or reach a screenshot.
 *
 * No strict_types declaration: wp eval-file runs the file through eval(),
 * where one is a fatal error.
 *
 * @package ShelterKit_Shelter_Details
 */

if ( ! defined( 'ABSPATH' ) || ! class_exists( 'ShelterKit_Profile' ) ) {
	fwrite( STDERR, "Run this with wp eval-file, with ShelterKit Shelter Details active.\n" );
	exit( 1 );
}

$shelterkit_demo_name = 'Larkspur Lane Animal Shelter';
$shelterkit_demo_slug = 'shelterkit-details-demo';
$shelterkit_demo_mode = $args[0] ?? '';

$shelterkit_current = ShelterKit_Profile::get( 'name' );
if ( '' !== $shelterkit_current && $shelterkit_demo_name !== $shelterkit_current ) {
	fwrite( STDERR, "Shelter Details here name another shelter ({$shelterkit_current}). Use a throwaway site.\n" );
	exit( 1 );
}

$shelterkit_page = get_page_by_path( $shelterkit_demo_slug, OBJECT, 'page' );

if ( 'teardown' === $shelterkit_demo_mode ) {
	if ( $shelterkit_page ) {
		wp_delete_post( $shelterkit_page->ID, true );
	}
	echo "Removed the demo page. Shelter Details are left as they are.\n";
	return;
}

if ( 'setup' !== $shelterkit_demo_mode ) {
	fwrite( STDERR, "Say setup or teardown.\n" );
	exit( 1 );
}

// Invented details. The phone number is in the 555-01xx range reserved for
// fiction, and the addresses use the .example domain.
update_option(
	'shelterkit_organization',
	array_merge(
		(array) get_option( 'shelterkit_organization', array() ),
		array(
			'name'             => $shelterkit_demo_name,
			'street_address'   => '214 Orchard Road',
			'locality'         => 'Fairview',
			'region'           => 'VT',
			'postal_code'      => '05000',
			'phone'            => '(802) 555-0142',
			'email'            => 'adopt@larkspurlane.example',
			'url'              => 'https://larkspurlane.example',
			'brand_color'      => '#2f6f9f',
			'social_facebook'  => 'https://www.facebook.com/LarkspurLaneAnimalShelter',
			'social_instagram' => 'https://www.instagram.com/larkspurlaneshelter',
			'social_youtube'   => 'https://www.youtube.com/@LarkspurLaneShelter',
		)
	)
);

$shelterkit_patterns = WP_Block_Patterns_Registry::get_instance();
$shelterkit_content  = '<!-- wp:paragraph --><p>Come and meet the animals, or ask us anything about adopting, fostering or volunteering.</p><!-- /wp:paragraph -->';
// Not the contact buttons too: the contact details pattern ends with its own
// Get directions button, and the page would show it twice.
foreach ( array( 'shelterkit/contact-details', 'shelterkit/social-links' ) as $shelterkit_name ) {
	$shelterkit_pattern = $shelterkit_patterns->get_registered( $shelterkit_name );
	if ( ! $shelterkit_pattern ) {
		fwrite( STDERR, "The pattern {$shelterkit_name} isn't registered.\n" );
		exit( 1 );
	}
	$shelterkit_content .= "\n\n" . $shelterkit_pattern['content'];
}

$shelterkit_id = wp_insert_post(
	array(
		'ID'           => $shelterkit_page ? $shelterkit_page->ID : 0,
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Visit us',
		'post_name'    => $shelterkit_demo_slug,
		'post_content' => $shelterkit_content,
	),
	true
);
if ( is_wp_error( $shelterkit_id ) ) {
	fwrite( STDERR, $shelterkit_id->get_error_message() . "\n" );
	exit( 1 );
}

echo 'Demo page: ' . get_permalink( $shelterkit_id ) . " (ID {$shelterkit_id})\n";
