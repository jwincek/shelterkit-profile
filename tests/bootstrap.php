<?php
/**
 * Bootstrap for the profile's tests.
 *
 * Loads the WordPress PHPUnit test library (installed by
 * bin/install-wp-tests.sh), then registers src/ the way a host plugin
 * registers its copy, so the registry loads it on plugins_loaded exactly as it
 * does on a site.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	fwrite(
		STDERR,
		"WordPress test library not found at {$_tests_dir}.\n" .
		"Run bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] <wp-version> first,\n" .
		"or set WP_TESTS_DIR to its location.\n"
	);
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );
}

require_once $_tests_dir . '/includes/functions.php';

/**
 * The source's own version, read from its VERSION constant, as a host plugin
 * would pass it to register().
 */
function shelterkit_profile_tests_source_version(): string {
	$src = (string) file_get_contents( dirname( __DIR__ ) . '/src/class-shelterkit-profile.php' );
	return 1 === preg_match( "/public const VERSION = '([0-9.]+)';/", $src, $m ) ? $m[1] : '';
}

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		$src = dirname( __DIR__ ) . '/src/';
		require_once $src . 'class-shelterkit-profile-versions.php';
		ShelterKit_Profile_Versions::register( shelterkit_profile_tests_source_version(), $src . 'class-shelterkit-profile.php' );
	}
);

require $_tests_dir . '/includes/bootstrap.php';
