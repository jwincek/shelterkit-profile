<?php
/**
 * The repository is also a plugin of its own, ShelterKit Shelter Details
 * (#25), for the WordPress.org directory.
 *
 * Its copy in includes/shelterkit/ is made from src/ by the same sync script
 * every plugin uses, with the plugin's slug as the text domain. Its main
 * file, readme and copy must agree with the source, or the plugin would
 * announce one version and run another.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class PluginTest extends WP_UnitTestCase {

	private const SLUG = 'shelterkit-shelter-details';

	private function path( string $file ): string {
		return dirname( __DIR__ ) . '/' . $file;
	}

	private function read( string $file ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file in this repository.
		return (string) file_get_contents( $this->path( $file ) );
	}

	/** @return array<string, string> The main file's header. */
	private function header(): array {
		return get_file_data(
			$this->path( self::SLUG . '.php' ),
			array(
				'name'    => 'Plugin Name',
				'version' => 'Version',
				'wp'      => 'Requires at least',
				'php'     => 'Requires PHP',
				'domain'  => 'Text Domain',
				'license' => 'License',
			)
		);
	}

	/** @return array<string, string> The readme's header fields, by name. */
	private function readme_fields(): array {
		preg_match_all( '/^([A-Z][A-Za-z ]+):\s*(.+)$/m', explode( '== Description ==', $this->read( 'readme.txt' ) )[0], $m, PREG_SET_ORDER );
		$fields = array();
		foreach ( $m as $match ) {
			$fields[ $match[1] ] = trim( $match[2] );
		}
		return $fields;
	}

	/**
	 * WordPress.org takes the text domain from the slug, and Plugin Check
	 * treats any other domain as an error. The main file is named after the
	 * slug too, as the directory expects.
	 */
	public function test_the_main_file_carries_the_slug(): void {
		$header = $this->header();

		$this->assertSame( 'ShelterKit Shelter Details', $header['name'] );
		$this->assertSame( self::SLUG, $header['domain'] );
		$this->assertSame( 'GPLv2 or later', $header['license'] );
	}

	/**
	 * One version everywhere: the header WordPress shows, the copy the
	 * registry compares, and the readme's stable tag the directory serves.
	 */
	public function test_the_plugin_announces_the_version_it_runs(): void {
		$version = shelterkit_profile_tests_source_version();

		$this->assertSame( $version, $this->header()['version'], 'the main file\'s Version header' );
		$this->assertSame( 1, preg_match_all( "/ShelterKit_Profile_Versions::register\\(\\s*'([0-9.]+)'/", $this->read( self::SLUG . '.php' ), $m ) );
		$this->assertSame( $version, $m[1][0], 'the version registered' );
		$this->assertSame( $version, $this->readme_fields()['Stable tag'] ?? null, 'the readme\'s Stable tag' );
	}

	/** The floors the profile is built and tested for. */
	public function test_the_minimums_agree(): void {
		$header = $this->header();
		$readme = $this->readme_fields();

		$this->assertSame( '6.9', $header['wp'] );
		$this->assertSame( $header['wp'], $readme['Requires at least'] ?? null );
		$this->assertStringContainsString( '<config name="minimum_wp_version" value="' . $header['wp'] . '"/>', $this->read( 'phpcs.xml.dist' ) );

		$this->assertSame( '8.1', $header['php'] );
		$this->assertSame( $header['php'], $readme['Requires PHP'] ?? null );
		$this->assertSame( '>=' . $header['php'], json_decode( $this->read( 'composer.json' ), true )['require']['php'] ?? null );
	}

	/**
	 * The copy is src/ with the placeholder domain replaced by the slug, and
	 * nothing else: what bin/sync-shelter-profile.sh makes. CI also runs the
	 * script's own --check.
	 */
	public function test_the_copy_is_the_source_with_the_plugins_text_domain(): void {
		$source = array_map( 'basename', glob( $this->path( 'src/*' ) ) );
		$copy   = array_map( 'basename', glob( $this->path( 'includes/shelterkit/*' ) ) );
		$this->assertSame( $source, $copy );

		foreach ( $source as $file ) {
			$this->assertSame(
				str_replace( "'shelterkit'", "'" . self::SLUG . "'", $this->read( 'src/' . $file ) ),
				$this->read( 'includes/shelterkit/' . $file ),
				"includes/shelterkit/{$file} is not src/{$file}. Run composer plugin:copy."
			);
		}
	}

	/**
	 * The main file registers its own copy with the registry, which loads
	 * the highest version present, so it runs beside the copies in other
	 * ShelterKit plugins.
	 */
	public function test_the_plugin_registers_its_copy(): void {
		$version = shelterkit_profile_tests_source_version();
		$before  = ShelterKit_Profile_Versions::registered()[ $version ] ?? null;

		require $this->path( self::SLUG . '.php' );
		$registered = ShelterKit_Profile_Versions::registered()[ $version ] ?? null;
		ShelterKit_Profile_Versions::register( $version, (string) $before );

		$this->assertSame( $this->path( 'includes/shelterkit/class-shelterkit-profile.php' ), $registered );
		$this->assertFileExists( (string) $registered );
	}

	/**
	 * Removing the plugin keeps the shelter's details and its "Search
	 * engines" setting: other ShelterKit plugins read them (README, rule 7).
	 */
	public function test_uninstall_deletes_nothing(): void {
		$uninstall = $this->read( 'uninstall.php' );

		$this->assertStringContainsString( "defined( 'WP_UNINSTALL_PLUGIN' )", $uninstall );
		$this->assertDoesNotMatchRegularExpression( '/delete_|\$wpdb|update_option|remove_/', $uninstall );
	}

	/** What the directory reads from the readme. */
	public function test_the_readme_has_what_the_directory_needs(): void {
		$readme = $this->read( 'readme.txt' );
		$fields = $this->readme_fields();

		$this->assertStringStartsWith( "=== ShelterKit Shelter Details ===\n", $readme );
		foreach ( array( 'Contributors', 'Tags', 'Tested up to', 'License', 'License URI' ) as $field ) {
			$this->assertNotEmpty( $fields[ $field ] ?? '', $field );
		}
		$this->assertSame( $this->header()['license'], $fields['License'] );
		$this->assertLessThanOrEqual( 5, count( explode( ',', $fields['Tags'] ) ), 'the directory reads five tags' );
		$this->assertTrue( version_compare( $fields['Tested up to'], $fields['Requires at least'], '>=' ) );

		// The short description: the first paragraph after the header.
		preg_match( '/\n\n([^=\n][^\n]*)\n\n== Description ==/', $readme, $short );
		$this->assertNotEmpty( $short[1] ?? '' );
		$this->assertLessThanOrEqual( 150, strlen( $short[1] ), 'the directory cuts the short description at 150 characters' );

		foreach ( array( 'Description', 'Installation', 'Frequently Asked Questions', 'Screenshots', 'Changelog' ) as $section ) {
			$this->assertStringContainsString( "\n== {$section} ==\n", $readme );
		}
	}
}
