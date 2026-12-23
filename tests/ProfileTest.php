<?php
/**
 * What the profile does: reading, saving, the Brand color and the screen.
 *
 * Ported from ShelterKit Pets' ShelterProfileTest when the profile moved to
 * its own repository. Each plugin keeps the tests about how it carries its
 * copy (that it registers one, that uninstall leaves the shared option).
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class ProfileTest extends WP_UnitTestCase {

	public function tear_down(): void {
		delete_option( ShelterKit_Profile::OPTION );
		parent::tear_down();
	}

	// ─── The registry ───────────────────────────────────────────────────────

	public function test_the_source_is_the_copy_that_loaded(): void {
		$this->assertTrue( class_exists( 'ShelterKit_Profile' ) );
		$this->assertSame( shelterkit_profile_tests_source_version(), ShelterKit_Profile_Versions::active_version() );
	}

	public function test_the_highest_registered_version_wins(): void {
		// Far above any real copy. The registry keeps one path per version,
		// so a fake that reused a real version would replace that copy's
		// registration for the rest of the run.
		ShelterKit_Profile_Versions::register( '90.0.0', '/a/one.php' );
		ShelterKit_Profile_Versions::register( '90.10.0', '/a/ten.php' );
		ShelterKit_Profile_Versions::register( '90.2.0', '/a/two.php' );

		$this->assertSame(
			'/a/ten.php',
			ShelterKit_Profile_Versions::winner(),
			'90.10.0 beats 90.2.0 — a string sort would get this backwards'
		);
	}

	// ─── Reading ────────────────────────────────────────────────────────────

	/**
	 * A consumer reading ['phone'] on an unfilled profile must get '' rather
	 * than a notice — the kennel card renders for every pet, filled in or not.
	 */
	public function test_every_field_is_present_even_when_nothing_is_saved(): void {
		$all = ShelterKit_Profile::all();

		foreach ( array_keys( ShelterKit_Profile::fields() ) as $field ) {
			$this->assertArrayHasKey( $field, $all );
			$this->assertIsString( $all[ $field ] );
		}
	}

	/**
	 * Only save() writes the option, and it keeps strings, but other code can
	 * write anything there. A field that isn't text reads as blank, without the
	 * "Array to string conversion" warning every block would otherwise raise.
	 */
	public function test_a_stored_value_that_is_not_text_reads_as_blank(): void {
		update_option(
			ShelterKit_Profile::OPTION,
			array(
				'phone'          => array( '555-0142' ),
				'email'          => (object) array( 'a' => 'b' ),
				'street_address' => 417,
				'tax_id'         => null,
			)
		);

		$all = ShelterKit_Profile::all();

		$this->assertSame( '', $all['phone'] );
		$this->assertSame( '', $all['email'] );
		$this->assertSame( '417', $all['street_address'], 'a number is still text' );
		$this->assertSame( '', $all['tax_id'] );
	}

	public function test_every_field_has_a_label(): void {
		$this->assertSame( array_keys( ShelterKit_Profile::fields() ), array_keys( ShelterKit_Profile::labels() ) );
	}

	public function test_the_name_falls_back_to_the_site_title(): void {
		$this->assertSame( get_bloginfo( 'name' ), ShelterKit_Profile::get( 'name' ) );
	}

	public function test_an_explicit_name_wins_over_the_site_title(): void {
		ShelterKit_Profile::save( array( 'name' => 'Example County Humane Society' ) );

		$this->assertSame( 'Example County Humane Society', ShelterKit_Profile::get( 'name' ) );
	}

	/**
	 * The name falls back and so is never empty. Counting it would make this
	 * always true, and the kennel card would print an empty contact block
	 * believing it had something to show.
	 */
	public function test_has_contact_details_ignores_the_name(): void {
		$this->assertFalse( ShelterKit_Profile::has_contact_details() );

		ShelterKit_Profile::save( array( 'name' => 'Somewhere' ) );
		$this->assertFalse( ShelterKit_Profile::has_contact_details(), 'a name alone is not contact details' );

		ShelterKit_Profile::save( array( 'phone' => '555-0100' ) );
		$this->assertTrue( ShelterKit_Profile::has_contact_details() );
	}

	/**
	 * A shelter that fills in only some of the address must not get stray
	 * commas on a printed card.
	 */
	public function test_the_address_line_skips_what_is_missing(): void {
		ShelterKit_Profile::save(
			array(
				'street_address' => '12 Main Street',
				'locality'       => 'Springfield',
				'region'         => 'PA',
				'postal_code'    => '16000',
			)
		);
		$this->assertSame( '12 Main Street, Springfield, PA 16000', ShelterKit_Profile::address_line() );

		// A save keeps whatever it was not given (since 1.3.0), so start over.
		delete_option( ShelterKit_Profile::OPTION );
		ShelterKit_Profile::save( array( 'locality' => 'Springfield' ) );
		$this->assertSame( 'Springfield', ShelterKit_Profile::address_line() );

		delete_option( ShelterKit_Profile::OPTION );
		$this->assertSame( '', ShelterKit_Profile::address_line() );
	}

	// ─── Writing ────────────────────────────────────────────────────────────

	public function test_unknown_keys_are_dropped_rather_than_stored(): void {
		ShelterKit_Profile::save(
			array(
				'phone' => '555-0100',
				'evil'  => 'anything',
			)
		);

		$this->assertArrayNotHasKey( 'evil', (array) get_option( ShelterKit_Profile::OPTION ) );
	}

	/**
	 * A copy saves only the fields it declares, and keeps the rest. Otherwise
	 * an older copy, left running when the plugin with the newer one is
	 * deactivated, would erase what the newer copy stored (the Tax ID, the
	 * Brand color) the first time anyone saved Shelter Details.
	 */
	public function test_saving_keeps_fields_this_copy_does_not_declare(): void {
		update_option(
			ShelterKit_Profile::OPTION,
			array(
				'phone'        => '555-0100',
				'future_field' => 'kept',
			)
		);

		ShelterKit_Profile::save( array( 'phone' => '555-0199' ) );

		$stored = (array) get_option( ShelterKit_Profile::OPTION );
		$this->assertSame( '555-0199', $stored['phone'] );
		$this->assertSame( 'kept', $stored['future_field'] ?? null, 'a field from a newer copy must survive a save' );
	}

	/**
	 * Clearing a field on the screen posts it empty, so it is cleared rather
	 * than kept by the merge.
	 */
	public function test_a_field_posted_empty_is_cleared(): void {
		ShelterKit_Profile::save( array( 'phone' => '555-0100' ) );
		ShelterKit_Profile::save( array( 'phone' => '' ) );

		$this->assertSame( '', ShelterKit_Profile::get( 'phone' ) );
	}

	public function test_each_field_is_sanitised_by_its_own_rule(): void {
		ShelterKit_Profile::save(
			array(
				'name'  => '<script>alert(1)</script>Shelter',
				'email' => 'not an email',
				'url'   => 'javascript:alert(1)',
			)
		);

		$this->assertStringNotContainsString( '<script>', ShelterKit_Profile::get( 'name' ) );
		$this->assertSame( '', ShelterKit_Profile::get( 'email' ), 'sanitize_email rejects a non-address' );
		$this->assertStringNotContainsString( 'javascript:', ShelterKit_Profile::get( 'url' ) );
	}

	// ─── The Brand color (1.4.0) ────────────────────────────────────────────

	/**
	 * It is printed into stylesheets, so nothing but a hex color is kept.
	 */
	public function test_the_brand_color_keeps_only_a_hex_color(): void {
		$cases = array(
			'#7B2CBF'                 => '#7b2cbf',
			' #abc '                  => '#abc',
			''                        => '',
			'purple'                  => '',
			'#7b2cbf;}body{color:red' => '',
			'#7b2cbf80'               => '',
		);
		foreach ( $cases as $input => $expected ) {
			ShelterKit_Profile::save( array( 'brand_color' => $input ) );
			$this->assertSame( $expected, ShelterKit_Profile::get( 'brand_color' ), 'input: ' . $input );
		}

		ShelterKit_Profile::save( array( 'brand_color' => array( '#7b2cbf' ) ) );
		$this->assertSame( '', ShelterKit_Profile::get( 'brand_color' ), 'an array is not "Array"' );
	}

	public function test_white_text_contrast_follows_the_wcag_formula(): void {
		$this->assertEqualsWithDelta( 21.0, ShelterKit_Profile::white_text_contrast( '#000' ), 0.01 );
		$this->assertEqualsWithDelta( 1.0, ShelterKit_Profile::white_text_contrast( '#ffffff' ), 0.01 );
		$this->assertEqualsWithDelta( 5.17, ShelterKit_Profile::white_text_contrast( '#2271b1' ), 0.01 );
	}

	// ─── The screen ─────────────────────────────────────────────────────────

	public function test_the_screen_offers_the_color_and_says_when_text_on_it_is_black(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		ShelterKit_Profile::save( array( 'brand_color' => '#135e96' ) );
		$dark = $this->render_screen();
		$this->assertStringContainsString( 'id="shelterkit_brand_color"', $dark );
		$this->assertStringContainsString( 'shelterkit-color-field', $dark );
		$this->assertStringContainsString( 'value="#135e96"', $dark );
		$this->assertStringContainsString( 'the theme&#039;s button colors', $dark, 'what leaving it blank does' );
		$this->assertStringNotContainsString( '4.5:1 guideline', $dark );

		ShelterKit_Profile::save( array( 'brand_color' => '#ffcc00' ) );
		$light = $this->render_screen();
		$this->assertStringContainsString( '4.5:1 guideline', $light, 'yellow under white text' );
		$this->assertStringContainsString( 'put black text on it', $light );
	}

	public function test_the_screen_refuses_a_user_who_cannot_manage_options(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->expectException( WPDieException::class );
		$this->render_screen();
	}

	public function test_the_screen_loads_the_color_picker(): void {
		if ( ! function_exists( 'set_current_screen' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
			require_once ABSPATH . 'wp-admin/includes/screen.php';
		}
		$saved = array(
			'current_screen' => $GLOBALS['current_screen'] ?? null,
			'wp_scripts'     => $GLOBALS['wp_scripts'] ?? null,
			'wp_styles'      => $GLOBALS['wp_styles'] ?? null,
		);
		set_current_screen( 'settings_page_shelterkit-profile' );

		// Core registers its admin scripts, the color picker among them, only
		// when the script list is built in wp-admin.
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;

		ShelterKit_Profile::load_page();
		do_action( 'admin_enqueue_scripts', 'settings_page_shelterkit-profile' );

		$script = wp_script_is( 'wp-color-picker', 'enqueued' );
		$style  = wp_style_is( 'wp-color-picker', 'enqueued' );
		$after  = implode( '', (array) wp_scripts()->get_data( 'wp-color-picker', 'after' ) );

		foreach ( $saved as $global => $value ) {
			$GLOBALS[ $global ] = $value;
		}

		$this->assertTrue( $script );
		$this->assertTrue( $style );
		$this->assertStringContainsString( 'wpColorPicker', $after );
	}

	public function test_the_screen_introduction_names_no_one_plugins_feature(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$screen = $this->render_screen();

		$this->assertStringContainsString( 'Entered once and used everywhere the shelter identifies itself', $screen );
		$this->assertStringNotContainsString( 'kennel', strtolower( $screen ), 'ShelterKit Shelter Details runs without ShelterKit Pets, so the screen speaks of no Pets feature' );
	}

	private function render_screen(): string {
		ob_start();
		try {
			ShelterKit_Profile::render_page();
		} finally {
			$out = (string) ob_get_clean();
		}
		return $out;
	}
}
