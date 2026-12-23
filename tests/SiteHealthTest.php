<?php
/**
 * Site Health: the contact details test and the Info section (#15).
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class SiteHealthTest extends WP_UnitTestCase {

	/**
	 * Values saved in the profile, none of which may reach the Info section.
	 * Invented, and distinctive enough not to appear by chance.
	 *
	 * @var array<string, string>
	 */
	private const DETAILS = array(
		'name'           => 'Juniper Hollow Animal Haven',
		'street_address' => '417 Quillfeather Lane',
		'locality'       => 'Marrowby',
		'region'         => 'Westmarch',
		'postal_code'    => '90417',
		'phone'          => '555-0142',
		'email'          => 'hello@juniper-hollow.example',
		'url'            => 'https://juniper-hollow.example/',
		'tax_id'         => '12-3456789',
	);

	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
	}

	public function tear_down(): void {
		delete_option( ShelterKit_Profile::OPTION );
		parent::tear_down();
	}

	// ─── The test ───────────────────────────────────────────────────────────

	public function test_site_health_lists_the_test_under_the_shared_id(): void {
		$tests = WP_Site_Health::get_tests();

		$this->assertArrayHasKey( 'shelterkit_profile_contact_details', $tests['direct'] );
		$this->assertSame( ShelterKit_Profile::SITE_HEALTH_TEST, 'shelterkit_profile_contact_details', 'Pets 3.2.0 to 3.4.0 use this ID: never rename it' );
		$this->assertSame( array( 'ShelterKit_Profile', 'site_health_contact_details' ), $tests['direct']['shelterkit_profile_contact_details']['test'] );
		$this->assertSame( 'Shelter contact details', $tests['direct']['shelterkit_profile_contact_details']['label'] );
	}

	/**
	 * An older Pets adds its own test under the same ID, at the default
	 * priority. Added earlier, the profile's is the one replaced, so the site
	 * shows one row, with Pets' wording, while that Pets is installed.
	 */
	public function test_an_older_pets_test_under_the_same_id_replaces_it(): void {
		$this->assertSame( 5, has_filter( 'site_status_tests', array( 'ShelterKit_Profile', 'add_site_health_tests' ) ) );

		$pets = static function ( $tests ) {
			$tests['direct']['shelterkit_profile_contact_details'] = array(
				'label' => 'Pets wording',
				'test'  => 'pets_callback',
			);
			return $tests;
		};
		add_filter( 'site_status_tests', $pets );
		$tests = WP_Site_Health::get_tests();
		remove_filter( 'site_status_tests', $pets );

		$this->assertSame( 'Pets wording', $tests['direct']['shelterkit_profile_contact_details']['label'] );
		$this->assertCount( 1, array_filter( array_keys( $tests['direct'] ), static fn( $id ) => str_contains( (string) $id, 'contact_details' ) ) );
	}

	public function test_it_keeps_the_other_tests_and_copes_with_a_broken_list(): void {
		$tests = ShelterKit_Profile::add_site_health_tests(
			array(
				'direct' => array( 'other' => array( 'label' => 'Other' ) ),
				'async'  => array( 'later' => array( 'label' => 'Later' ) ),
			)
		);
		$this->assertSame( array( 'other', 'shelterkit_profile_contact_details' ), array_keys( $tests['direct'] ) );
		$this->assertSame( array( 'later' ), array_keys( $tests['async'] ) );

		$this->assertArrayHasKey( 'shelterkit_profile_contact_details', ShelterKit_Profile::add_site_health_tests( null )['direct'] );
		$this->assertArrayHasKey( 'shelterkit_profile_contact_details', ShelterKit_Profile::add_site_health_tests( array( 'direct' => 'broken' ) )['direct'] );
	}

	/**
	 * @dataProvider provide_one_contact_detail
	 */
	public function test_any_one_contact_detail_is_good( string $field, string $value ): void {
		update_option( ShelterKit_Profile::OPTION, array( $field => $value ) );

		$result = ShelterKit_Profile::site_health_contact_details();

		$this->assertSame( 'good', $result['status'] );
		$this->assertSame( 'shelterkit_profile_contact_details', $result['test'] );
		$this->assertSame( 'Your shelter\'s contact details are filled in', $result['label'] );
		$this->assertSame( '', $result['actions'] );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function provide_one_contact_detail(): array {
		return array(
			'street address' => array( 'street_address', '417 Quillfeather Lane' ),
			'phone'          => array( 'phone', '555-0142' ),
			'email'          => array( 'email', 'hello@juniper-hollow.example' ),
		);
	}

	/**
	 * The name falls back to the site title, so it never counts. Nor does a
	 * town without a street, or a website.
	 */
	public function test_a_name_town_and_website_alone_are_recommended(): void {
		update_option(
			ShelterKit_Profile::OPTION,
			array(
				'name'     => 'Juniper Hollow Animal Haven',
				'locality' => 'Marrowby',
				'url'      => 'https://juniper-hollow.example/',
			)
		);

		$result = ShelterKit_Profile::site_health_contact_details();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertSame( 'Your shelter\'s contact details are missing', $result['label'] );
		$this->assertSame( array( 'label' => 'ShelterKit', 'color' => 'blue' ), $result['badge'] );
		$this->assertStringContainsString( 'anything your ShelterKit plugins print goes without them', $result['description'] );
	}

	/**
	 * Site Health's weekly check runs from cron, without the admin menu, so the
	 * link can't depend on menu_page_url().
	 */
	public function test_the_missing_result_links_to_the_screen(): void {
		$result = ShelterKit_Profile::site_health_contact_details();

		$this->assertSame( '', menu_page_url( ShelterKit_Profile::PAGE, false ), 'no admin menu here, as in cron' );
		$this->assertStringContainsString( 'href="' . esc_url( admin_url( 'options-general.php?page=shelterkit-profile' ) ) . '"', $result['actions'] );
		$this->assertStringContainsString( 'Enter your shelter&#039;s details', $result['actions'] );
	}

	public function test_the_wording_names_no_one_plugin(): void {
		$missing = ShelterKit_Profile::site_health_contact_details();
		update_option( ShelterKit_Profile::OPTION, array( 'phone' => '555-0142' ) );
		$good = ShelterKit_Profile::site_health_contact_details();

		foreach ( array( $missing, $good ) as $result ) {
			$text = $result['label'] . ' ' . $result['description'];
			$this->assertDoesNotMatchRegularExpression( '/kennel|pet\b|pets\b|donat|receipt|event/i', $text );
		}
	}

	// ─── The Info section ───────────────────────────────────────────────────

	public function test_the_info_section_says_which_copy_loaded(): void {
		$section = $this->section();

		$this->assertSame( 'ShelterKit Shelter Details', $section['label'] );
		$this->assertStringStartsWith( ShelterKit_Profile::VERSION . ', ', $section['fields']['version']['value'] );
		// The tests load src/ from the repository, outside the plugins folder.
		$this->assertSame( ShelterKit_Profile::VERSION . ', outside the plugins folder', $section['fields']['version']['debug'] );
		$this->assertStringContainsString( ShelterKit_Profile::VERSION . ', outside the plugins folder', $section['fields']['copies']['debug'] );
	}

	/**
	 * A copy in a plugin shows as that plugin's folder, never as a path.
	 * Versions far above any real copy, because the registry keeps one path
	 * per version for the rest of the run.
	 */
	public function test_copies_show_their_plugin_folder_newest_first_and_no_path(): void {
		ShelterKit_Profile_Versions::register( '90.40.0', WP_PLUGIN_DIR . '/example-carrier/includes/shelterkit/class-shelterkit-profile.php' );
		ShelterKit_Profile_Versions::register( '90.41.0', WPMU_PLUGIN_DIR . '/example-mu/includes/shelterkit/class-shelterkit-profile.php' );

		$section = $this->section();
		$copies  = $section['fields']['copies']['debug'];

		$this->assertStringContainsString( '90.41.0, from mu-plugins/example-mu; 90.40.0, from example-carrier', $copies );
		$this->assertLessThan( strpos( $copies, ShelterKit_Profile::VERSION . ',' ), strpos( $copies, '90.40.0' ), 'newest first' );

		$all = wp_json_encode( $section );
		foreach ( array( WP_PLUGIN_DIR, WPMU_PLUGIN_DIR, ABSPATH, dirname( __DIR__ ) ) as $path ) {
			$this->assertStringNotContainsString( trim( wp_normalize_path( $path ), '/' ), str_replace( '\\/', '/', (string) $all ) );
		}
	}

	public function test_each_field_is_filled_in_or_missing_and_never_its_value(): void {
		update_option( ShelterKit_Profile::OPTION, self::DETAILS );

		$section = $this->section();
		$fields  = $section['fields'];

		foreach ( self::DETAILS as $field => $value ) {
			$this->assertSame( ShelterKit_Profile::labels()[ $field ], $fields[ 'field_' . $field ]['label'] );
			$this->assertSame( 'Filled in', $fields[ 'field_' . $field ]['value'] );
			$this->assertSame( 'filled in', $fields[ 'field_' . $field ]['debug'] );
		}
		$this->assertSame( 'Missing', $fields['field_country']['value'] );
		$this->assertSame( 'missing', $fields['field_country']['debug'] );

		$all = (string) wp_json_encode( $section );
		foreach ( self::DETAILS as $field => $value ) {
			$this->assertStringNotContainsString( $value, $all, "the $field must never be listed" );
			$this->assertStringNotContainsString( (string) wp_json_encode( $value ), $all, "the $field must never be listed" );
		}
	}

	/**
	 * The Brand color has its own row, and the social profiles share one,
	 * which names the services filled in.
	 */
	public function test_every_field_but_the_brand_color_and_social_profiles_has_a_row(): void {
		$fields = $this->section()['fields'];

		foreach ( array_keys( ShelterKit_Profile::fields() ) as $field ) {
			if ( 'brand_color' === $field || str_starts_with( $field, 'social_' ) ) {
				$this->assertArrayNotHasKey( 'field_' . $field, $fields );
				continue;
			}
			$this->assertArrayHasKey( 'field_' . $field, $fields );
		}
		$this->assertArrayHasKey( 'brand_color', $fields );
		$this->assertArrayHasKey( 'social', $fields );
	}

	public function test_a_missing_name_says_the_site_title_is_used(): void {
		update_option( 'blogname', 'Site Title Here' );
		$fields = $this->section()['fields'];

		$this->assertSame( 'Missing, so the site title is used', $fields['field_name']['value'] );
		$this->assertSame( 'missing, site title used', $fields['field_name']['debug'] );
		$this->assertStringNotContainsString( 'Site Title Here', (string) wp_json_encode( $this->section() ) );
	}

	public function test_a_value_that_is_not_text_counts_as_missing(): void {
		update_option( ShelterKit_Profile::OPTION, array( 'phone' => array( '555-0142' ) ) );

		$this->assertSame( 'Missing', $this->section()['fields']['field_phone']['value'] );
	}

	public function test_the_brand_color_and_the_accent(): void {
		update_option( ShelterKit_Profile::OPTION, array( 'brand_color' => '#7b2cbf' ) );
		$fields = $this->section()['fields'];
		$accent = ShelterKit_Profile::accent_colors();

		$this->assertSame( 'Set', $fields['brand_color']['value'] );
		$this->assertSame(
			sprintf( 'From the Brand color: #7b2cbf, with %s text, %s on hover', $accent['on_accent'], $accent['accent_hover'] ),
			$fields['accent']['value']
		);
		$this->assertSame( sprintf( 'brand, %s on #7b2cbf, hover %s', $accent['on_accent'], $accent['accent_hover'] ), $fields['accent']['debug'] );
	}

	public function test_without_a_brand_color_the_accent_row_follows_accent_colors(): void {
		$fields = $this->section()['fields'];
		$accent = ShelterKit_Profile::accent_colors();

		$this->assertSame( 'Not set', $fields['brand_color']['value'] );
		if ( ! $accent ) {
			$this->assertSame( 'None, so each plugin uses its own colors', $fields['accent']['value'] );
			$this->assertSame( 'none', $fields['accent']['debug'] );
		} else {
			$this->assertSame( 'theme', $accent['source'] );
			$this->assertStringStartsWith( 'From the theme\'s button colors: ' . $accent['accent'], $fields['accent']['value'] );
			$this->assertStringStartsWith( 'theme, ', $fields['accent']['debug'] );
		}
	}

	public function test_the_section_keeps_the_others(): void {
		$info = apply_filters( 'debug_information', array( 'wp-core' => array( 'label' => 'WordPress' ) ) );

		$this->assertSame( array( 'wp-core', 'shelterkit-profile' ), array_keys( $info ) );
		$this->assertArrayHasKey( 'shelterkit-profile', ShelterKit_Profile::add_site_health_info( 'broken' ) );
	}

	// ─── Side effects ───────────────────────────────────────────────────────

	/**
	 * Site Health runs direct tests on every visit to its screen and weekly
	 * from cron, and builds the Info tab on demand.
	 */
	public function test_nothing_requests_anything_or_writes_an_option(): void {
		update_option( ShelterKit_Profile::OPTION, self::DETAILS + array( 'brand_color' => '#7b2cbf' ) );

		$requests = 0;
		$writes   = array();
		$http     = static function ( $pre ) use ( &$requests ) {
			++$requests;
			return new WP_Error( 'blocked', 'No requests in this test.' );
		};
		$write    = static function ( $option ) use ( &$writes ) {
			$writes[] = $option;
		};
		add_filter( 'pre_http_request', $http );
		add_action( 'add_option', $write );
		add_action( 'update_option', $write );

		$tests = WP_Site_Health::get_tests();
		call_user_func( $tests['direct']['shelterkit_profile_contact_details']['test'] );
		apply_filters( 'debug_information', array() );
		$filled_writes = $writes;

		delete_option( ShelterKit_Profile::OPTION );
		$writes = array();
		call_user_func( $tests['direct']['shelterkit_profile_contact_details']['test'] );
		apply_filters( 'debug_information', array() );

		remove_filter( 'pre_http_request', $http );
		remove_action( 'add_option', $write );
		remove_action( 'update_option', $write );

		$this->assertSame( 0, $requests );
		$this->assertSame( array(), $filled_writes, 'with the details filled in' );
		$this->assertSame( array(), $writes, 'with nothing saved' );
	}

	/**
	 * The profile's section, as Site Health's Info tab gets it.
	 *
	 * @return array<string, mixed>
	 */
	private function section(): array {
		$info = apply_filters( 'debug_information', array() );
		$this->assertArrayHasKey( 'shelterkit-profile', $info );
		return $info['shelterkit-profile'];
	}
}
