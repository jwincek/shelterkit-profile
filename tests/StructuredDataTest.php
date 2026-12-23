<?php
/**
 * AnimalShelter structured data, and the duplicate it must never create (#13).
 *
 * Moved from ShelterKit Pets, with its tests. The ones that define an SEO
 * plugin's constant, or the class an older Pets carries, run in a process of
 * their own: a constant cannot be undefined, and it would change what every
 * later test sees.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class StructuredDataTest extends WP_UnitTestCase {

	/**
	 * Invented details, distinctive enough not to appear by chance.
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
	);

	public function tear_down(): void {
		delete_option( ShelterKit_Profile::OPTION );
		delete_option( ShelterKit_Profile_Schema::OPTION );
		unset( $_POST['shelterkit_profile_submit'], $_POST['shelterkit_profile'], $_POST['shelterkit_structured_data'], $_POST['shelterkit_structured_data_shown'], $_REQUEST['_wpnonce'], $_POST['_wpnonce'] );
		parent::tear_down();
	}

	private function fill_profile(): void {
		ShelterKit_Profile::save( self::DETAILS );
	}

	private function enable(): void {
		update_option( ShelterKit_Profile_Schema::OPTION, '1' );
	}

	private function head(): string {
		ob_start();
		do_action( 'wp_head' );
		return (string) ob_get_clean();
	}

	// ─── Loaded with the profile ────────────────────────────────────────────

	public function test_the_profile_loads_it_and_hooks_it_to_init(): void {
		$this->assertTrue( class_exists( 'ShelterKit_Profile_Schema', false ) );
		$this->assertSame( 10, has_action( 'init', array( 'ShelterKit_Profile_Schema', 'register' ) ) );
	}

	/**
	 * Pets carries its own setting over by writing this option once, and no
	 * plugin may delete it on uninstall: the name never changes.
	 */
	public function test_the_option_name_is_permanent(): void {
		$this->assertSame( 'shelterkit_structured_data', ShelterKit_Profile_Schema::OPTION );
	}

	// ─── Off by default ─────────────────────────────────────────────────────

	/**
	 * This changes what search engines are told about a site. A plugin does
	 * not get to do that unasked.
	 */
	public function test_it_is_off_until_switched_on(): void {
		$this->assertFalse( ShelterKit_Profile_Schema::is_enabled() );
		$this->assertSame( 'off', ShelterKit_Profile_Schema::mode() );
	}

	public function test_nothing_is_printed_when_it_is_off(): void {
		$this->fill_profile();

		ShelterKit_Profile_Schema::register();

		$this->assertFalse( has_action( 'wp_head', array( 'ShelterKit_Profile_Schema', 'print_own_node' ) ) );
		$this->assertStringNotContainsString( 'AnimalShelter', $this->head() );
	}

	public function test_switched_on_with_no_seo_plugin_it_prints_its_own_node(): void {
		$this->fill_profile();
		$this->enable();

		ShelterKit_Profile_Schema::register();

		$this->assertSame( 'own', ShelterKit_Profile_Schema::mode() );
		$this->assertSame( 20, has_action( 'wp_head', array( 'ShelterKit_Profile_Schema', 'print_own_node' ) ) );
		$head = $this->head();
		$this->assertSame( 1, substr_count( $head, 'application/ld+json' ) );
		$this->assertStringContainsString( '"@type":"AnimalShelter"', $head );
		$this->assertStringContainsString( '"streetAddress":"417 Quillfeather Lane"', $head );
	}

	// ─── Never a half-populated entity ──────────────────────────────────────

	/**
	 * Claiming to be a local business while withholding how to reach it is
	 * worse than saying nothing. The name does not count: it falls back to
	 * the site title, so it is never empty.
	 */
	public function test_an_empty_profile_produces_no_node(): void {
		$this->assertNull( ShelterKit_Profile_Schema::data() );
	}

	public function test_a_name_alone_produces_no_node(): void {
		ShelterKit_Profile::save( array( 'name' => 'Somewhere' ) );

		$this->assertNull( ShelterKit_Profile_Schema::data() );
	}

	public function test_a_town_alone_produces_no_node(): void {
		ShelterKit_Profile::save( array( 'locality' => 'Marrowby' ) );

		$this->assertNull( ShelterKit_Profile_Schema::data() );
	}

	public function test_nothing_is_printed_without_contact_details_even_when_on(): void {
		$this->enable();

		ob_start();
		ShelterKit_Profile_Schema::print_own_node();
		$this->assertSame( '', (string) ob_get_clean() );
	}

	public function test_a_filled_profile_produces_a_valid_node(): void {
		$this->fill_profile();

		$data = ShelterKit_Profile_Schema::data();

		$this->assertSame( 'https://schema.org', $data['@context'] );
		$this->assertSame( 'AnimalShelter', $data['@type'] );
		$this->assertSame( 'Juniper Hollow Animal Haven', $data['name'] );
		$this->assertSame( 'PostalAddress', $data['address']['@type'] );
		$this->assertSame( '417 Quillfeather Lane', $data['address']['streetAddress'] );
		$this->assertSame( 'Marrowby', $data['address']['addressLocality'] );
		$this->assertSame( 'Westmarch', $data['address']['addressRegion'] );
		$this->assertSame( '90417', $data['address']['postalCode'] );
		$this->assertArrayNotHasKey( 'addressCountry', $data['address'], 'an unset part must be omitted, not emitted empty' );
		$this->assertSame( '555-0142', $data['telephone'] );
		$this->assertArrayNotHasKey( 'email', $data, 'an unset field must be omitted, not emitted empty' );
		$this->assertArrayNotHasKey( 'taxID', $data, 'an unset Tax ID must be omitted, not emitted empty' );
	}

	public function test_the_url_falls_back_to_the_home_page(): void {
		$this->fill_profile();

		$this->assertSame( home_url( '/' ), ShelterKit_Profile_Schema::data()['url'] );

		ShelterKit_Profile::save( array( 'url' => 'https://juniper-hollow.example/' ) );
		$this->assertSame( 'https://juniper-hollow.example/', ShelterKit_Profile_Schema::data()['url'] );
	}

	/**
	 * The Tax ID identifies the organization, so it goes out as schema.org's
	 * Organization.taxID.
	 */
	public function test_the_tax_id_is_emitted_as_tax_id(): void {
		$this->fill_profile();
		ShelterKit_Profile::save( array( 'tax_id' => '12-3456789' ) );

		$this->assertSame( '12-3456789', ShelterKit_Profile_Schema::data()['taxID'] ?? null );
	}

	/**
	 * A shelter with only an email gets a node, as it is enough to reach
	 * them, but no address object holding nothing but its own @type.
	 */
	public function test_an_email_alone_is_enough_and_an_empty_address_is_omitted(): void {
		ShelterKit_Profile::save( array( 'email' => 'hello@juniper-hollow.example' ) );

		$data = (array) ShelterKit_Profile_Schema::data();

		$this->assertSame( 'hello@juniper-hollow.example', $data['email'] ?? null );
		$this->assertArrayNotHasKey( 'address', $data );
	}

	// ─── Encoding ───────────────────────────────────────────────────────────

	/**
	 * JSON-LD is a script context. A shelter's name holding markup must not
	 * be able to close the block. Written straight to the option, because
	 * save() strips tags and would hide the case.
	 */
	public function test_the_node_is_encoded_not_concatenated(): void {
		update_option(
			ShelterKit_Profile::OPTION,
			array(
				'name'  => 'Shelter</script><script>alert(1)</script>',
				'phone' => '555-0142',
			)
		);
		$this->enable();

		ob_start();
		ShelterKit_Profile_Schema::print_own_node();
		$html = (string) ob_get_clean();

		$this->assertStringNotContainsString( '</script><script>', $html, 'the name must not be able to break out' );
		$this->assertSame( 1, substr_count( $html, '</script>' ) );
		$this->assertStringContainsString( 'application/ld+json', $html );
		$this->assertStringContainsString( '\u003C/script\u003E', $html );
	}

	// ─── The duplicate this exists to avoid ─────────────────────────────────

	/**
	 * Each adapter names a filter read from the installed plugin's source. A
	 * typo fails silently: the filter never fires and the type is never
	 * refined. So the names are pinned.
	 */
	public function test_the_adapters_and_their_hooks_are_pinned(): void {
		$this->assertSame(
			array(
				'seopress'      => array( 'SEOPRESS_VERSION', 'seopress_get_tag_schema_knowledge_type', 'type' ),
				'slim-seo'      => array( 'SLIM_SEO_VER', 'slim_seo_schema_graph', 'graph' ),
				'seo-framework' => array( 'THE_SEO_FRAMEWORK_VERSION', 'the_seo_framework_schema_graph_data', 'graph' ),
			),
			array_map(
				static fn( array $a ): array => array( $a['constant'], $a['hook'], $a['shape'] ),
				ShelterKit_Profile_Schema::adapters()
			)
		);
	}

	public function test_with_no_seo_plugin_there_is_no_adapter_and_nothing_unknown(): void {
		$this->assertNull( ShelterKit_Profile_Schema::active_adapter() );
		$this->assertFalse( ShelterKit_Profile_Schema::unknown_seo_plugin_active() );
	}

	/**
	 * SEOPress hands over the @type string itself.
	 */
	public function test_the_type_shape_refines_only_the_default(): void {
		$this->assertSame( 'AnimalShelter', ShelterKit_Profile_Schema::refine_type( 'Organization' ) );
		$this->assertSame( 'Person', ShelterKit_Profile_Schema::refine_type( 'Person' ), 'a deliberate choice must be left alone' );
		$this->assertNull( ShelterKit_Profile_Schema::refine_type( null ) );
	}

	/**
	 * Slim SEO and The SEO Framework hand over a list of nodes.
	 */
	public function test_the_graph_shape_specialises_the_organization_node(): void {
		$graph = array(
			array( '@type' => 'WebSite' ),
			'not a node',
			array( 'name' => 'no type' ),
			array(
				'@type' => 'Organization',
				'name'  => 'JHAH',
			),
			array( '@type' => 'Organization' ),
		);

		$after = ShelterKit_Profile_Schema::refine_graph( $graph );

		$this->assertSame( 'AnimalShelter', $after[3]['@type'] );
		$this->assertSame( 'JHAH', $after[3]['name'], 'the rest of the node must survive' );
		$this->assertSame( 'Organization', $after[4]['@type'], 'only the first Organization is the site\'s own' );
		$this->assertSame( array( '@type' => 'WebSite' ), $after[0] );
		$this->assertSame( 'not a node', $after[1] );
	}

	public function test_the_graph_shape_handles_a_type_list(): void {
		$after = ShelterKit_Profile_Schema::refine_graph( array( array( '@type' => array( 'Organization', 'LocalBusiness' ) ) ) );
		$this->assertSame( array( 'AnimalShelter', 'LocalBusiness' ), $after[0]['@type'] );

		$after = ShelterKit_Profile_Schema::refine_graph( array( array( '@type' => array( 'AnimalShelter', 'Organization' ) ) ) );
		$this->assertSame( array( 'AnimalShelter' ), $after[0]['@type'], 'no type twice' );
	}

	public function test_a_graph_with_no_organization_is_returned_untouched(): void {
		$graph = array( array( '@type' => 'WebSite' ), array( '@type' => array( 'WebPage' ) ) );

		$this->assertSame( $graph, ShelterKit_Profile_Schema::refine_graph( $graph ) );
	}

	public function test_a_non_array_graph_is_returned_untouched(): void {
		$this->assertSame( 'nonsense', ShelterKit_Profile_Schema::refine_graph( 'nonsense' ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_with_seopress_it_refines_the_type_and_prints_nothing_of_its_own(): void {
		define( 'SEOPRESS_VERSION', '99.0' );
		$this->fill_profile();
		$this->enable();

		ShelterKit_Profile_Schema::register();

		$this->assertSame( 'refine', ShelterKit_Profile_Schema::mode() );
		$this->assertSame( 20, has_filter( 'seopress_get_tag_schema_knowledge_type', array( 'ShelterKit_Profile_Schema', 'refine_type' ) ) );
		$this->assertFalse( has_action( 'wp_head', array( 'ShelterKit_Profile_Schema', 'print_own_node' ) ) );
		$this->assertSame( 'AnimalShelter', apply_filters( 'seopress_get_tag_schema_knowledge_type', 'Organization' ) );
		$this->assertStringNotContainsString( 'AnimalShelter', $this->head() );
		$this->assertStringContainsString( 'SEOPress is active, so this refines the organisation it already describes.', $this->setting() );
	}

	/**
	 * An adapter wins over an unknown plugin beside it: the node is the
	 * known plugin's, and refining it adds nothing.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_with_a_graph_plugin_it_refines_the_graph(): void {
		define( 'THE_SEO_FRAMEWORK_VERSION', '99.0' );
		define( 'WPSEO_VERSION', '99.0' );
		$this->fill_profile();
		$this->enable();

		ShelterKit_Profile_Schema::register();

		$this->assertFalse( ShelterKit_Profile_Schema::unknown_seo_plugin_active() );
		$this->assertSame( 20, has_filter( 'the_seo_framework_schema_graph_data', array( 'ShelterKit_Profile_Schema', 'refine_graph' ) ) );
		$this->assertFalse( has_filter( 'slim_seo_schema_graph', array( 'ShelterKit_Profile_Schema', 'refine_graph' ) ) );
		$this->assertFalse( has_action( 'wp_head', array( 'ShelterKit_Profile_Schema', 'print_own_node' ) ) );
		$this->assertSame( 'The SEO Framework', ShelterKit_Profile_Schema::active_adapter()['label'] ?? null );
	}

	/**
	 * The case the whole three-way branch exists for: an SEO plugin we
	 * cannot work with means emitting nothing, because a second Organization
	 * is worse than no refinement at all.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_an_unrecognised_seo_plugin_suppresses_our_own_node(): void {
		define( 'RANK_MATH_VERSION', '99.0' );
		$this->fill_profile();
		$this->enable();

		ShelterKit_Profile_Schema::register();

		$this->assertTrue( ShelterKit_Profile_Schema::unknown_seo_plugin_active() );
		$this->assertSame( 'silent', ShelterKit_Profile_Schema::mode() );
		$this->assertFalse( has_action( 'wp_head', array( 'ShelterKit_Profile_Schema', 'print_own_node' ) ) );
		$this->assertStringNotContainsString( 'AnimalShelter', $this->head(), 'a duplicate Organization is worse than no refinement' );
		$this->assertStringContainsString( 'An SEO plugin is active that this cannot work with, so nothing will be added', $this->setting() );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function unknown_seo_plugins(): array {
		return array(
			'Yoast SEO'           => array( 'WPSEO_VERSION' ),
			'Rank Math'           => array( 'RANK_MATH_VERSION' ),
			'All in One SEO'      => array( 'AIOSEO_VERSION' ),
			'SEOPress without it' => array( 'SEOPRESS_PRO_VERSION' ),
		);
	}

	/**
	 * SEOPress Pro defines its own constant; with free SEOPress missing,
	 * there is no adapter to use.
	 *
	 * @dataProvider unknown_seo_plugins
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_each_unknown_seo_plugin_is_recognised( string $constant ): void {
		$this->assertFalse( ShelterKit_Profile_Schema::unknown_seo_plugin_active() );

		define( $constant, '99.0' );

		$this->assertTrue( ShelterKit_Profile_Schema::unknown_seo_plugin_active(), $constant );
	}

	// ─── An older ShelterKit Pets ───────────────────────────────────────────

	/**
	 * Pets 1.3.0 to 3.4.0 print their own node and draw their own checkbox.
	 * While one is active this does nothing, so a page never gets two nodes
	 * and the screen never shows two checkboxes.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_it_steps_aside_for_an_older_pets(): void {
		// phpcs:ignore Squiz.PHP.Eval.Discouraged -- a stand-in for the class an older Pets carries.
		eval( 'namespace Petsync\Schema; final class Animal_Shelter {}' );
		remove_all_actions( 'shelterkit_profile_settings' );
		remove_all_actions( 'shelterkit_profile_saved' );
		$this->fill_profile();
		$this->enable();

		ShelterKit_Profile_Schema::register();

		$this->assertTrue( ShelterKit_Profile_Schema::older_copy_active() );
		$this->assertSame( 'older', ShelterKit_Profile_Schema::mode() );
		$this->assertFalse( has_action( 'wp_head', array( 'ShelterKit_Profile_Schema', 'print_own_node' ) ) );
		$this->assertFalse( has_action( 'shelterkit_profile_settings', array( 'ShelterKit_Profile_Schema', 'render_setting' ) ) );
		$this->assertFalse( has_action( 'shelterkit_profile_saved', array( 'ShelterKit_Profile_Schema', 'save_setting' ) ) );
		$this->assertStringNotContainsString( 'AnimalShelter', $this->head() );
		$this->assertSame( 'older copy in ShelterKit Pets', ShelterKit_Profile_Schema::site_health_row()['debug'] );
	}

	public function test_no_older_pets_means_no_stepping_aside(): void {
		$this->assertFalse( ShelterKit_Profile_Schema::older_copy_active() );
	}

	// ─── The setting, on Shelter Details ────────────────────────────────────

	public function test_the_screen_shows_the_checkbox(): void {
		$this->log_in_as( 'administrator' );

		$html = $this->render_screen();

		$this->assertStringContainsString( 'Search engines', $html );
		$this->assertStringContainsString( 'Describe this site as an animal shelter in its structured data', $html );
		$this->assertMatchesRegularExpression( '/<input type="hidden" name="shelterkit_structured_data_shown" value="1">/', $html );
		$this->assertMatchesRegularExpression( '/<input type="checkbox" name="shelterkit_structured_data" value="1"\s*>/', $html, 'unticked while it is off' );
		$this->assertStringContainsString( 'described on every page', $html, 'not "on pet pages": every page, whichever plugins are active' );
		$this->assertMatchesRegularExpression( '/<form method="post"[^>]*>.*name="shelterkit_structured_data".*<\/form>/s', $html, 'inside the form, so it is posted' );
	}

	public function test_the_checkbox_is_ticked_while_it_is_on(): void {
		$this->log_in_as( 'administrator' );
		$this->enable();

		$this->assertMatchesRegularExpression( "/name=\"shelterkit_structured_data\" value=\"1\"\\s+checked='checked'/", $this->render_screen() );
	}

	public function test_ticking_it_on_the_screen_switches_it_on(): void {
		$this->log_in_as( 'administrator' );
		$this->post( array( 'shelterkit_structured_data' => '1' ) );

		$this->render_screen();

		$this->assertSame( '1', get_option( ShelterKit_Profile_Schema::OPTION ) );
		$this->assertTrue( ShelterKit_Profile_Schema::is_enabled() );
	}

	/**
	 * An unticked checkbox is not posted at all, which is why the hidden
	 * field says the form had it.
	 */
	public function test_unticking_it_on_the_screen_switches_it_off(): void {
		$this->log_in_as( 'administrator' );
		$this->enable();
		$this->post( array() );

		$this->render_screen();

		$this->assertSame( '', get_option( ShelterKit_Profile_Schema::OPTION ) );
		$this->assertFalse( ShelterKit_Profile_Schema::is_enabled() );
	}

	/**
	 * A save from a form without the checkbox, such as an older plugin's,
	 * leaves it as it was.
	 */
	public function test_a_save_without_the_checkbox_on_the_form_leaves_it_alone(): void {
		$this->log_in_as( 'administrator' );
		$this->enable();
		$this->post( array(), false );

		$this->render_screen();

		$this->assertSame( '1', get_option( ShelterKit_Profile_Schema::OPTION ) );
	}

	public function test_a_post_with_a_bad_nonce_saves_nothing(): void {
		$this->log_in_as( 'administrator' );
		$this->post( array( 'shelterkit_structured_data' => '1' ) );
		$_REQUEST['_wpnonce'] = 'nope';
		$_POST['_wpnonce']    = 'nope';

		try {
			$this->render_screen();
			$this->fail( 'a bad nonce must stop the save' );
		} catch ( WPDieException $e ) {
			unset( $e );
		}

		$this->assertFalse( get_option( ShelterKit_Profile_Schema::OPTION ) );
	}

	public function test_saving_the_details_leaves_the_other_fields_and_the_setting_apart(): void {
		$this->log_in_as( 'administrator' );
		$this->post( array( 'shelterkit_structured_data' => '1' ) );
		$_POST['shelterkit_profile'] = array( 'phone' => '555-0199' );

		$this->render_screen();

		$this->assertSame( '555-0199', ShelterKit_Profile::get( 'phone' ) );
		$this->assertArrayNotHasKey( 'structured_data', (array) get_option( ShelterKit_Profile::OPTION ), 'a setting, not a detail of the shelter' );
		$this->assertSame( '1', get_option( ShelterKit_Profile_Schema::OPTION ) );
	}

	/**
	 * Read on every page, so it loads with the options WordPress reads at
	 * once.
	 */
	public function test_it_is_stored_autoloaded(): void {
		$this->log_in_as( 'administrator' );
		$this->post( array( 'shelterkit_structured_data' => '1' ) );

		$this->render_screen();

		$autoload = wp_load_alloptions();
		$this->assertSame( '1', $autoload[ ShelterKit_Profile_Schema::OPTION ] ?? null );
	}

	// ─── Site Health ────────────────────────────────────────────────────────

	public function test_site_health_says_whether_it_is_on_and_what_it_does(): void {
		$row = ShelterKit_Profile_Schema::site_health_row();
		$this->assertSame( 'Structured data', $row['label'] );
		$this->assertSame( 'off', $row['debug'] );

		$this->enable();
		$this->assertSame( 'own node, no contact details', ShelterKit_Profile_Schema::site_health_row()['debug'] );

		$this->fill_profile();
		$this->assertSame( 'own node', ShelterKit_Profile_Schema::site_health_row()['debug'] );
		$this->assertSame( 'On: printed on every page', ShelterKit_Profile_Schema::site_health_row()['value'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_site_health_names_the_seo_plugin_it_refines(): void {
		define( 'SLIM_SEO_VER', '99.0' );
		$this->enable();

		$row = ShelterKit_Profile_Schema::site_health_row();

		$this->assertSame( 'refines Slim SEO', $row['debug'] );
		$this->assertSame( 'On: refines what Slim SEO already describes', $row['value'] );

		define( 'AIOSEO_VERSION', '99.0' );
		$this->assertSame( 'refines Slim SEO', ShelterKit_Profile_Schema::site_health_row()['debug'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_site_health_says_when_it_stays_silent(): void {
		define( 'AIOSEO_VERSION', '99.0' );
		$this->enable();

		$this->assertSame( 'silent, SEO plugin without an adapter', ShelterKit_Profile_Schema::site_health_row()['debug'] );
	}

	public function test_the_row_is_in_the_profiles_info_section_and_holds_no_details(): void {
		$this->fill_profile();
		$this->enable();

		$info = ShelterKit_Profile::add_site_health_info( array() );
		$row  = $info[ ShelterKit_Profile::SITE_HEALTH_SECTION ]['fields']['structured_data'] ?? null;

		$this->assertSame( ShelterKit_Profile_Schema::site_health_row(), $row );
		foreach ( self::DETAILS as $value ) {
			$this->assertStringNotContainsString( $value, (string) wp_json_encode( $row ) );
		}
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	private function log_in_as( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * A post from the Shelter Details form, with a good nonce.
	 *
	 * @param array<string, string> $fields Extra fields.
	 * @param bool                  $shown  Whether the form had the checkbox.
	 */
	private function post( array $fields, bool $shown = true ): void {
		$nonce                                 = wp_create_nonce( 'shelterkit_profile_save' );
		$_POST['shelterkit_profile_submit']    = '1';
		$_POST['shelterkit_profile']           = array();
		$_POST['_wpnonce']                     = $nonce;
		$_REQUEST['_wpnonce']                  = $nonce;
		if ( $shown ) {
			$_POST['shelterkit_structured_data_shown'] = '1';
		}
		foreach ( $fields as $name => $value ) {
			$_POST[ $name ] = $value;
		}
	}

	private function setting(): string {
		ob_start();
		ShelterKit_Profile_Schema::render_setting();
		return (string) ob_get_clean();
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
