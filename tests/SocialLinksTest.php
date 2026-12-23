<?php
/**
 * Social profiles in Shelter Details, and the Social Icons bound to them (#10).
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class SocialLinksTest extends WP_UnitTestCase {

	private const SOURCE = 'shelterkit/profile';

	private const SERVICES = array( 'facebook', 'instagram', 'tiktok', 'youtube', 'x', 'bluesky', 'threads', 'linkedin', 'mastodon' );

	/**
	 * Invented details, distinctive enough not to appear by chance.
	 *
	 * @var array<string, string>
	 */
	private const DETAILS = array(
		'name'            => 'Juniper Hollow Animal Haven',
		'phone'           => '555-0142',
		'social_facebook' => 'https://www.facebook.com/juniperhollowhaven',
		'social_bluesky'  => 'https://bsky.app/profile/juniperhollow.example',
	);

	public function set_up(): void {
		parent::set_up();
		delete_option( ShelterKit_Profile::OPTION );
	}

	public function tear_down(): void {
		if ( null === get_block_bindings_source( self::SOURCE ) ) {
			ShelterKit_Profile::register_block_bindings();
		}
		delete_option( ShelterKit_Profile::OPTION );
		delete_option( ShelterKit_Profile_Schema::OPTION );
		unset( $_POST['shelterkit_profile_submit'], $_POST['shelterkit_profile'], $_POST['_wpnonce'], $_REQUEST['_wpnonce'] );
		parent::tear_down();
	}

	// ─── The fields ─────────────────────────────────────────────────────────

	public function test_each_service_is_a_field_with_a_label(): void {
		$fields = ShelterKit_Profile::fields();
		$labels = ShelterKit_Profile::labels();

		foreach ( self::SERVICES as $service ) {
			$this->assertArrayHasKey( 'social_' . $service, $fields, $service );
			$this->assertSame( array( 'ShelterKit_Profile', 'sanitize_social_url' ), $fields[ 'social_' . $service ], $service );
			$this->assertNotSame( '', $labels[ 'social_' . $service ] ?? '', $service );
		}
		$this->assertSame( self::SERVICES, array_values( array_filter( array_map( static fn( $field ) => str_starts_with( $field, 'social_' ) ? substr( $field, 7 ) : null, array_keys( $fields ) ) ) ) );
	}

	public function test_the_services_are_in_order_with_their_labels(): void {
		$services = ShelterKit_Profile::social_services();

		$this->assertSame( self::SERVICES, array_keys( $services ) );
		$this->assertSame( 'Facebook', $services['facebook'] );
		$this->assertSame( 'Bluesky', $services['bluesky'] );
		$this->assertSame( 'Mastodon', $services['mastodon'] );
	}

	/**
	 * Every one is a name core's Social Icon block knows, or the icon would
	 * be a generic one.
	 */
	public function test_each_service_is_one_core_social_icons_knows(): void {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( 'core/social-link' );
		$this->assertNotNull( $block );

		ob_start();
		foreach ( self::SERVICES as $service ) {
			$this->assertNotSame( 'share', $service );
			$html = do_blocks( $this->icons( array( $service => 'https://example.org/' . $service ), false ) );
			$this->assertStringContainsString( 'wp-social-link-' . $service, $html, $service );
		}
		ob_end_clean();
	}

	public static function urls(): array {
		return array(
			'https is kept'                  => array( 'https://www.facebook.com/juniperhollowhaven', 'https://www.facebook.com/juniperhollowhaven' ),
			'spaces are trimmed'             => array( "  https://bsky.app/profile/juniperhollow.example \n", 'https://bsky.app/profile/juniperhollow.example' ),
			'a Mastodon handle path is kept' => array( 'https://mastodon.example/@juniperhollow', 'https://mastodon.example/@juniperhollow' ),
			'a query is kept'                => array( 'https://www.youtube.com/channel/UC123?view=0', 'https://www.youtube.com/channel/UC123?view=0' ),
			'http is moved to https'         => array( 'http://instagram.com/juniperhollow', 'https://instagram.com/juniperhollow' ),
			'HTTP in capitals too'           => array( 'HTTP://Instagram.com/juniperhollow', 'https://Instagram.com/juniperhollow' ),
			'a script is dropped'            => array( 'javascript:alert(1)', '' ),
			'a scheme-relative URL'          => array( '//instagram.com/juniperhollow', '' ),
			'no scheme'                      => array( 'facebook.com/juniperhollowhaven', '' ),
			'a bare handle'                  => array( '@juniperhollow', '' ),
			'a host with no dot'             => array( 'https://localhost/juniperhollow', '' ),
			'another scheme'                 => array( 'ftp://example.org/juniperhollow', '' ),
			'a space in the host'            => array( 'https://exa mple.org/juniperhollow', '' ),
			'a space in the path'            => array( 'https://example.org/juniper hollow', '' ),
			'an empty host label'            => array( 'https://example..org/', '' ),
			'blank'                          => array( '', '' ),
		);
	}

	/**
	 * @dataProvider urls
	 */
	public function test_a_social_url_is_https_or_nothing( string $value, string $expected ): void {
		$this->assertSame( $expected, ShelterKit_Profile::sanitize_social_url( $value ) );
	}

	public function test_a_quote_cannot_break_out_of_the_link(): void {
		$url = ShelterKit_Profile::sanitize_social_url( 'https://example.org/a"onmouseover="alert(1)' );
		$this->assertStringNotContainsString( '"', $url );
		$this->assertStringStartsWith( 'https://example.org/a', $url );
	}

	public function test_anything_but_text_is_dropped(): void {
		$this->assertSame( '', ShelterKit_Profile::sanitize_social_url( array( 'https://example.org/' ) ) );
		$this->assertSame( '', ShelterKit_Profile::sanitize_social_url( null ) );
		$this->assertSame( '', ShelterKit_Profile::sanitize_social_url( 42 ) );
	}

	public function test_saving_cleans_each_profile_and_leaves_the_others(): void {
		ShelterKit_Profile::save( self::DETAILS );
		ShelterKit_Profile::save(
			array(
				'social_instagram' => 'http://instagram.com/juniperhollow',
				'social_x'         => 'javascript:alert(1)',
			)
		);

		$stored = get_option( ShelterKit_Profile::OPTION );
		$this->assertSame( 'https://instagram.com/juniperhollow', $stored['social_instagram'] );
		$this->assertSame( '', $stored['social_x'] );
		$this->assertSame( self::DETAILS['social_facebook'], $stored['social_facebook'] );
		$this->assertSame( self::DETAILS['name'], $stored['name'] );
	}

	/**
	 * An older copy knows no social fields, so its save sends none, and the
	 * profiles stay (README, rule 3).
	 */
	public function test_a_save_without_the_social_fields_keeps_them(): void {
		ShelterKit_Profile::save( self::DETAILS );
		ShelterKit_Profile::save( array( 'name' => 'Renamed Haven' ) );

		$this->assertSame( self::DETAILS['social_bluesky'], ShelterKit_Profile::all()['social_bluesky'] );
	}

	public function test_the_profiles_are_the_filled_ones_in_order_and_cleaned_again(): void {
		// Written straight to the option, as an importer might.
		update_option(
			ShelterKit_Profile::OPTION,
			array(
				'social_x'         => 'javascript:alert(1)',
				'social_mastodon'  => 'https://mastodon.example/@juniperhollow',
				'social_instagram' => 'http://instagram.com/juniperhollow',
				'social_tiktok'    => array( 'https://www.tiktok.com/@juniperhollow' ),
				'social_facebook'  => self::DETAILS['social_facebook'],
			)
		);

		$this->assertSame(
			array(
				'facebook'  => self::DETAILS['social_facebook'],
				'instagram' => 'https://instagram.com/juniperhollow',
				'mastodon'  => 'https://mastodon.example/@juniperhollow',
			),
			ShelterKit_Profile::social_profiles()
		);
	}

	public function test_with_nothing_filled_in_there_are_no_profiles(): void {
		$this->assertSame( array(), ShelterKit_Profile::social_profiles() );
	}

	// ─── Social Icons can be bound ──────────────────────────────────────────

	public function test_the_copy_lets_a_social_icons_link_be_bound(): void {
		$this->assertSame( 10, has_filter( 'block_bindings_supported_attributes_core/social-link', array( 'ShelterKit_Profile', 'bindable_social_link_attributes' ) ) );
		$this->assertContains( 'url', get_block_bindings_supported_attributes( 'core/social-link' ) );
	}

	public function test_the_editor_is_told_the_link_can_be_bound(): void {
		$context  = new WP_Block_Editor_Context( array( 'name' => 'core/edit-post' ) );
		$settings = get_block_editor_settings( array(), $context );

		$this->assertContains( 'url', $settings['__experimentalBlockBindingsSupportedAttributes']['core/social-link'] ?? array() );
	}

	public function test_adding_the_link_keeps_what_others_added_and_never_repeats(): void {
		$this->assertSame( array( 'url' ), ShelterKit_Profile::bindable_social_link_attributes( array() ) );
		$this->assertSame( array( 'url' ), ShelterKit_Profile::bindable_social_link_attributes( array( 'url' ) ) );
		$this->assertSame( array( 'label', 'url' ), ShelterKit_Profile::bindable_social_link_attributes( array( 'label' ) ) );
		$this->assertSame( array( 'url' ), ShelterKit_Profile::bindable_social_link_attributes( null ) );
	}

	public function test_social_is_a_binding_field_with_no_text(): void {
		$this->assertArrayHasKey( 'social', ShelterKit_Profile::binding_fields() );
		ShelterKit_Profile::save( self::DETAILS );
		$this->assertSame( '', ShelterKit_Profile::binding_text( 'social' ) );
		$this->assertNull( ShelterKit_Profile::binding_link( 'social' ) );
	}

	// ─── Rendering ──────────────────────────────────────────────────────────

	public function test_an_icon_links_to_the_profile_for_its_service(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$html = do_blocks( $this->icons( array( 'facebook' => null, 'bluesky' => 'https://bsky.app/profile/someone-else.example' ) ) );

		$this->assertStringContainsString( 'href="https://www.facebook.com/juniperhollowhaven"', $html );
		$this->assertStringContainsString( 'href="https://bsky.app/profile/juniperhollow.example"', $html );
		$this->assertStringNotContainsString( 'someone-else', $html );
	}

	public function test_an_icon_for_a_blank_profile_prints_nothing(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$html = do_blocks( $this->icons( array( 'instagram' => 'https://instagram.com/an-old-account', 'facebook' => null ) ) );

		$this->assertStringNotContainsString( 'wp-social-link-instagram', $html );
		$this->assertStringNotContainsString( 'an-old-account', $html );
		$this->assertStringContainsString( 'wp-social-link-facebook', $html );
	}

	public function test_a_service_shelter_details_does_not_keep_shows_its_own_link(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$html = do_blocks( $this->icons( array( 'github' => 'https://github.com/juniperhollow' ) ) );

		$this->assertStringContainsString( 'href="https://github.com/juniperhollow"', $html );
	}

	public function test_with_every_shelterkit_plugin_off_an_icon_shows_its_saved_link(): void {
		ShelterKit_Profile::save( self::DETAILS );
		unregister_block_bindings_source( self::SOURCE );

		$html = do_blocks( $this->icons( array( 'facebook' => 'https://www.facebook.com/saved-with-the-page' ) ) );
		$this->assertStringContainsString( 'href="https://www.facebook.com/saved-with-the-page"', $html );
	}

	public function test_a_binding_to_another_location_keeps_the_saved_link(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$html = do_blocks( $this->icons( array( 'facebook' => 'https://www.facebook.com/the-other-branch' ), true, array( 'location' => 'north' ) ) );

		$this->assertStringContainsString( 'href="https://www.facebook.com/the-other-branch"', $html );
	}

	public function test_the_social_key_fills_only_a_social_icons_link(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$args = array( 'key' => 'social' );

		$this->assertSame( self::DETAILS['social_facebook'], ShelterKit_Profile::binding_value( $args, $this->block( 'core/social-link', array( 'service' => 'facebook' ) ), 'url' ) );
		$this->assertSame( '', ShelterKit_Profile::binding_value( $args, $this->block( 'core/social-link', array( 'service' => 'youtube' ) ), 'url' ) );
		$this->assertNull( ShelterKit_Profile::binding_value( $args, $this->block( 'core/social-link', array( 'service' => 'github' ) ), 'url' ) );
		$this->assertNull( ShelterKit_Profile::binding_value( $args, $this->block( 'core/social-link', array() ), 'url' ) );
		$this->assertNull( ShelterKit_Profile::binding_value( $args, $this->block( 'core/social-link', array( 'service' => array( 'facebook' ) ) ), 'url' ) );
		$this->assertNull( ShelterKit_Profile::binding_value( $args, $this->block( 'core/button', array() ), 'url' ) );
		$this->assertNull( ShelterKit_Profile::binding_value( $args, $this->block( 'core/navigation-link', array() ), 'url' ) );
		$this->assertSame( '', ShelterKit_Profile::binding_value( $args, $this->block( 'core/paragraph', array() ), 'content' ) );
		$this->assertNull( ShelterKit_Profile::binding_value( array( 'key' => 'phone' ), $this->block( 'core/social-link', array( 'service' => 'facebook' ) ), 'url' ) );
	}

	// ─── The pattern ────────────────────────────────────────────────────────

	public function test_the_pattern_is_registered_for_footers(): void {
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'shelterkit/social-links' );

		$this->assertNotNull( $pattern );
		$this->assertSame( array( 'shelterkit-profile' ), $pattern['categories'] );
		$this->assertSame( array( 'core/template-part/footer' ), $pattern['blockTypes'] );
	}

	/**
	 * Every service is in it, so a profile filled in later shows without the
	 * page being edited.
	 */
	public function test_the_pattern_binds_an_icon_for_every_service(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$blocks = parse_blocks( ShelterKit_Profile::patterns()['shelterkit/social-links']['content'] );

		$this->assertCount( 1, $blocks );
		$this->assertSame( 'core/social-links', $blocks[0]['blockName'] );

		$services = array();
		foreach ( $blocks[0]['innerBlocks'] as $icon ) {
			$this->assertSame( 'core/social-link', $icon['blockName'] );
			$this->assertSame(
				array(
					'url' => array(
						'source' => self::SOURCE,
						'args'   => array( 'key' => 'social' ),
					),
				),
				$icon['attrs']['metadata']['bindings']
			);
			$services[ $icon['attrs']['service'] ] = $icon['attrs']['url'] ?? null;
		}

		$this->assertSame( self::SERVICES, array_keys( $services ) );
		$this->assertSame( self::DETAILS['social_facebook'], $services['facebook'] );
		$this->assertSame( self::DETAILS['social_bluesky'], $services['bluesky'] );
		$this->assertNull( $services['instagram'] );
	}

	public function test_the_rendered_pattern_shows_only_the_filled_profiles(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$content = ShelterKit_Profile::patterns()['shelterkit/social-links']['content'];

		$html = do_blocks( $content );
		$this->assertSame( 2, substr_count( $html, '<li ' ) );
		$this->assertStringContainsString( 'wp-social-link-facebook', $html );
		$this->assertStringContainsString( 'wp-social-link-bluesky', $html );

		ShelterKit_Profile::save( array( 'social_youtube' => 'https://www.youtube.com/@juniperhollow' ) );
		$this->assertStringContainsString( 'href="https://www.youtube.com/@juniperhollow"', do_blocks( $content ) );
	}

	public function test_with_nothing_filled_in_the_pattern_prints_no_icons(): void {
		$html = do_blocks( ShelterKit_Profile::patterns()['shelterkit/social-links']['content'] );
		$this->assertSame( 0, substr_count( $html, '<li ' ) );
	}

	// ─── The editor, search engines and Site Health ─────────────────────────

	public function test_the_editor_script_is_given_the_profiles(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$data = ShelterKit_Profile::editor_data();

		$this->assertSame( 'social', $data['socialKey'] );
		$this->assertSame( 'core/social-link', $data['socialBlock'] );
		$this->assertSame( self::SERVICES, $data['socialServices'] );
		$this->assertEquals(
			(object) array(
				'facebook' => self::DETAILS['social_facebook'],
				'bluesky'  => self::DETAILS['social_bluesky'],
			),
			$data['social']
		);
		$this->assertContains(
			array(
				'key'   => 'social',
				'label' => 'Social profile, for the icon\'s service',
			),
			$data['fields']
		);
	}

	public function test_with_nothing_filled_in_the_editor_gets_an_empty_object(): void {
		$this->assertSame( '{}', wp_json_encode( ShelterKit_Profile::editor_data()['social'] ) );
	}

	public function test_search_engines_are_given_the_profiles(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertSame( array( self::DETAILS['social_facebook'], self::DETAILS['social_bluesky'] ), ShelterKit_Profile_Schema::data()['sameAs'] );
	}

	public function test_without_profiles_there_is_no_same_as(): void {
		ShelterKit_Profile::save( array( 'phone' => '555-0142' ) );
		$this->assertArrayNotHasKey( 'sameAs', ShelterKit_Profile_Schema::data() );
	}

	public function test_social_profiles_alone_are_not_enough_for_structured_data(): void {
		ShelterKit_Profile::save( array( 'social_facebook' => self::DETAILS['social_facebook'] ) );
		$this->assertNull( ShelterKit_Profile_Schema::data() );
	}

	public function test_site_health_names_the_services_and_never_the_addresses(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$row = $this->site_health_row();

		$this->assertSame( 'Facebook, Bluesky', $row['value'] );
		$this->assertSame( 'facebook, bluesky', $row['debug'] );
		$this->assertStringNotContainsString( 'juniperhollow', wp_json_encode( ShelterKit_Profile::add_site_health_info( array() ) ) );
	}

	public function test_site_health_says_when_none_is_filled_in(): void {
		$row = $this->site_health_row();

		$this->assertSame( 'None filled in', $row['value'] );
		$this->assertSame( 'none', $row['debug'] );
	}

	// ─── The screen ─────────────────────────────────────────────────────────

	public function test_the_screen_has_a_social_media_section(): void {
		$this->log_in_as( 'administrator' );
		ShelterKit_Profile::save( self::DETAILS );
		$html = $this->render_screen();

		$this->assertStringContainsString( '<h2>Social media</h2>', $html );
		foreach ( self::SERVICES as $service ) {
			$this->assertMatchesRegularExpression( '#<input[^>]+type="url"[^>]+name="shelterkit_profile\[social_' . $service . '\]"#', $html, $service );
			$this->assertSame( 1, substr_count( $html, 'name="shelterkit_profile[social_' . $service . ']"' ), $service );
		}
		$this->assertStringContainsString( 'value="https://www.facebook.com/juniperhollowhaven"', $html );
		$this->assertLessThan( strpos( $html, '<h2>Social media</h2>' ), strpos( $html, 'shelterkit_profile[name]' ) );
	}

	public function test_saving_the_screen_stores_the_profiles_cleaned(): void {
		$this->log_in_as( 'administrator' );
		$_POST['shelterkit_profile_submit'] = '1';
		$_POST['_wpnonce']                  = wp_create_nonce( 'shelterkit_profile_save' );
		$_REQUEST['_wpnonce']               = $_POST['_wpnonce'];
		$_POST['shelterkit_profile']        = array(
			'name'             => 'Juniper Hollow Animal Haven',
			'social_facebook'  => 'http://www.facebook.com/juniperhollowhaven',
			'social_instagram' => 'javascript:alert(1)',
			'social_bluesky'   => '',
		);

		$this->render_screen();

		$stored = get_option( ShelterKit_Profile::OPTION );
		$this->assertSame( 'https://www.facebook.com/juniperhollowhaven', $stored['social_facebook'] );
		$this->assertSame( '', $stored['social_instagram'] );
		$this->assertSame( '', $stored['social_bluesky'] );
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	/**
	 * A Social Icons block holding one icon per service.
	 *
	 * @param array<string, string|null> $icons Service => its saved link, or null for none.
	 * @param bool                       $bound Whether each icon's link is bound to Shelter Details.
	 * @param array<string, string>      $args  More args for each binding, such as a location.
	 */
	private function icons( array $icons, bool $bound = true, array $args = array() ): string {
		$inner = array();
		foreach ( $icons as $service => $url ) {
			$attrs = array( 'service' => $service );
			if ( null !== $url ) {
				$attrs['url'] = $url;
			}
			if ( $bound ) {
				$attrs['metadata']['bindings']['url'] = array(
					'source' => self::SOURCE,
					'args'   => array( 'key' => 'social' ) + $args,
				);
			}
			$inner[] = array(
				'blockName'    => 'core/social-link',
				'attrs'        => $attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			);
		}

		return serialize_block(
			array(
				'blockName'    => 'core/social-links',
				'attrs'        => array(),
				'innerBlocks'  => $inner,
				'innerHTML'    => '<ul class="wp-block-social-links"></ul>',
				'innerContent' => array_merge( array( '<ul class="wp-block-social-links">' ), array_fill( 0, count( $inner ), null ), array( '</ul>' ) ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $attributes The block's attributes.
	 */
	private function block( string $name, array $attributes ): WP_Block {
		return new WP_Block(
			array(
				'blockName'    => $name,
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function site_health_row(): array {
		$info = ShelterKit_Profile::add_site_health_info( array() );
		foreach ( $info as $section ) {
			if ( isset( $section['fields']['social'] ) ) {
				return $section['fields']['social'];
			}
		}
		$this->fail( 'There is no social row.' );
	}

	private function log_in_as( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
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
