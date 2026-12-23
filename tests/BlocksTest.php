<?php
/**
 * Shelter Details in blocks: the bindings source, the patterns built from it,
 * and what the editor script is given.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class BlocksTest extends WP_UnitTestCase {

	private const SOURCE = 'shelterkit/profile';

	private const DETAILS = array(
		'name'           => 'Paws & Claws Rescue',
		'street_address' => '12 Main Street',
		'locality'       => 'Franklin',
		'region'         => 'PA',
		'postal_code'    => '16323',
		'phone'          => '+1 (814) 555-0100 ext. 2',
		'email'          => 'hello@example.org',
		'url'            => 'https://example.org/',
		'tax_id'         => '12-3456789',
	);

	public function set_up(): void {
		parent::set_up();
		delete_option( ShelterKit_Profile::OPTION );
	}

	public function tear_down(): void {
		if ( null === get_block_bindings_source( self::SOURCE ) ) {
			ShelterKit_Profile::register_block_bindings();
		}
		remove_all_filters( 'shelterkit_profile_directions_url' );
		wp_deregister_script( ShelterKit_Profile::EDITOR_SCRIPT );
		parent::tear_down();
	}

	/**
	 * Render one block whose attribute is bound to a field.
	 *
	 * @param string               $name      Block name.
	 * @param string               $html      The block's saved HTML.
	 * @param array<string,string> $bindings  Attribute => field key.
	 * @param array<string,mixed>  $attrs     Other attributes.
	 * @param array<string,mixed>  $args      More args for every binding, such as a location.
	 */
	private function render( string $name, string $html, array $bindings, array $attrs = array(), array $args = array() ): string {
		foreach ( $bindings as $attribute => $key ) {
			$attrs['metadata']['bindings'][ $attribute ] = array(
				'source' => self::SOURCE,
				'args'   => array( 'key' => $key ) + $args,
			);
		}

		return do_blocks(
			serialize_block(
				array(
					'blockName'    => $name,
					'attrs'        => $attrs,
					'innerBlocks'  => array(),
					'innerHTML'    => $html,
					'innerContent' => array( $html ),
				)
			)
		);
	}

	private function paragraph( string $key, string $saved = 'Saved text', array $args = array() ): string {
		return $this->render( 'core/paragraph', '<p>' . $saved . '</p>', array( 'content' => $key ), array(), $args );
	}

	/**
	 * Assert a paragraph with this text. WordPress 7.2 adds
	 * class="wp-block-paragraph" when it renders one; earlier versions do not.
	 */
	private function assertParagraph( string $text, string $html ): void {
		$this->assertMatchesRegularExpression( '#<p(?: class="wp-block-paragraph")?>' . preg_quote( $text, '#' ) . '</p>#', $html );
	}

	private function button_href( string $key, array $args = array() ): ?string {
		$html = $this->render(
			'core/button',
			'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://saved.example/">Contact</a></div>',
			array( 'url' => $key ),
			array(),
			$args
		);
		$tags = new WP_HTML_Tag_Processor( $html );
		return $tags->next_tag( 'a' ) ? $tags->get_attribute( 'href' ) : null;
	}

	// ─── The source ─────────────────────────────────────────────────────────

	public function test_the_profile_hooks_itself_in_when_it_loads(): void {
		$this->assertSame( 10, has_action( 'init', array( ShelterKit_Profile::class, 'register_block_bindings' ) ) );
		$this->assertSame( 10, has_action( 'init', array( ShelterKit_Profile::class, 'register_patterns' ) ) );
		$this->assertSame( 10, has_action( 'enqueue_block_editor_assets', array( ShelterKit_Profile::class, 'enqueue_editor_script' ) ) );
		$this->assertSame( 10, has_filter( 'render_block', array( ShelterKit_Profile::class, 'hide_blocks_bound_to_blank_fields' ) ) );
	}

	public function test_the_source_is_registered(): void {
		$source = get_block_bindings_source( self::SOURCE );
		$this->assertNotNull( $source );
		$this->assertSame( 'Shelter Details', $source->label );
	}

	public function test_a_paragraph_shows_a_field(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$html = $this->paragraph( 'name' );
		$this->assertParagraph( 'Paws &amp; Claws Rescue', $html );
		$this->assertStringNotContainsString( 'Saved text', $html );

		$this->assertParagraph( '12 Main Street, Franklin, PA 16323', $this->paragraph( 'address' ) );
		$this->assertParagraph( 'Tax ID: 12-3456789', $this->paragraph( 'tax_id_line' ) );
	}

	public function test_text_is_escaped_for_rich_text(): void {
		// Stored past the sanitiser, as an import or another plugin could.
		update_option( ShelterKit_Profile::OPTION, array( 'name' => '<img src=x onerror=alert(1)>Shelter' ) );

		$html = $this->paragraph( 'name' );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringContainsString( '&lt;img', $html );
	}

	public function test_an_image_attribute_gets_the_text_unescaped_for_wordpress_to_escape(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$html = $this->render( 'core/image', '<figure class="wp-block-image"><img src="https://saved.example/a.jpg" alt=""/></figure>', array( 'alt' => 'name' ) );
		$tags = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $tags->next_tag( 'img' ) );
		$this->assertSame( 'Paws & Claws Rescue', $tags->get_attribute( 'alt' ), 'Escaped once, by WordPress: not &amp;amp;.' );
	}

	public function test_a_button_link_calls_writes_opens_and_searches(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertSame( 'tel:+18145550100', $this->button_href( 'phone' ), 'Digits only, and not the extension.' );
		$this->assertSame( 'mailto:hello@example.org', $this->button_href( 'email' ) );
		$this->assertSame( 'https://example.org/', $this->button_href( 'url' ) );
		$this->assertSame(
			'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( '12 Main Street, Franklin, PA 16323' ),
			$this->button_href( 'address' )
		);
	}

	public function test_the_directions_link_is_filterable(): void {
		ShelterKit_Profile::save( self::DETAILS );
		add_filter(
			'shelterkit_profile_directions_url',
			static fn( string $url, string $address ): string => 'https://www.openstreetmap.org/search?query=' . rawurlencode( $address ),
			10,
			2
		);

		$this->assertStringStartsWith( 'https://www.openstreetmap.org/search?query=12%20Main', (string) $this->button_href( 'address' ) );
	}

	public function test_a_filtered_link_with_another_protocol_is_dropped(): void {
		ShelterKit_Profile::save( self::DETAILS );
		add_filter( 'shelterkit_profile_directions_url', static fn(): string => 'javascript:alert(1)' );

		$this->assertStringNotContainsString( 'javascript', (string) $this->button_href( 'address' ) );
	}

	public function test_a_field_that_is_not_a_link_leaves_the_link_alone(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertSame( 'https://saved.example/', $this->button_href( 'name' ) );

		// An image is not a link block, so a link field does not become its src.
		$html = $this->render( 'core/image', '<figure class="wp-block-image"><img src="https://saved.example/a.jpg" alt=""/></figure>', array( 'url' => 'phone' ) );
		$this->assertStringContainsString( 'src="https://saved.example/a.jpg"', $html );
	}

	public function test_an_unknown_key_keeps_the_saved_text(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertParagraph( 'Saved text', $this->paragraph( 'brand_color' ) );
		$this->assertParagraph( 'Saved text', $this->paragraph( 'nonsense' ) );
	}

	public function test_a_block_bound_to_a_blank_field_is_not_printed(): void {
		ShelterKit_Profile::save( array( 'name' => 'Paws & Claws Rescue' ) );

		$this->assertSame( '', trim( $this->paragraph( 'phone' ) ) );
		$this->assertSame( '', trim( $this->paragraph( 'tax_id_line' ) ) );
		$this->assertNull( $this->button_href( 'email' ), 'The button is left out, not printed without a link.' );
		$this->assertStringContainsString( 'Paws &amp; Claws Rescue', $this->paragraph( 'name' ) );
	}

	public function test_the_main_location_can_be_named(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertParagraph( '+1 (814) 555-0100 ext. 2', $this->paragraph( 'phone', 'Saved text', array( 'location' => 'main' ) ) );
		$this->assertSame( 'tel:+18145550100', $this->button_href( 'phone', array( 'location' => 'main' ) ) );
	}

	/**
	 * Other locations come in a later version. Where this one loads, a block
	 * bound to one of them must not show the main location's details as if
	 * they were its own.
	 */
	public function test_a_binding_to_another_location_keeps_its_saved_text(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$thrift_store = array( 'location' => 'loc_7f3a' );

		$this->assertParagraph( '814-555-0199', $this->paragraph( 'phone', '814-555-0199', $thrift_store ) );
		$this->assertSame( 'https://saved.example/', $this->button_href( 'phone', $thrift_store ) );
		$this->assertParagraph( 'Saved text', $this->paragraph( 'phone', 'Saved text', array( 'location' => '' ) ) );
	}

	public function test_a_binding_to_another_location_is_not_hidden_for_a_blank_main_field(): void {
		ShelterKit_Profile::save( array( 'name' => 'Paws & Claws Rescue' ) );

		$this->assertParagraph( '814-555-0199', $this->paragraph( 'phone', '814-555-0199', array( 'location' => 'loc_7f3a' ) ) );
		$this->assertSame( '', trim( $this->paragraph( 'phone', 'Saved text', array( 'location' => 'main' ) ) ), 'The main location is still judged.' );
	}

	public function test_the_copyright_line_has_the_year_and_the_name(): void {
		$this->assertStringContainsString( '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ), $this->paragraph( 'copyright' ), 'The name falls back to the site title.' );

		ShelterKit_Profile::save( self::DETAILS );
		$this->assertStringContainsString( '© ' . wp_date( 'Y' ) . ' Paws &amp; Claws Rescue', $this->paragraph( 'copyright' ) );
	}

	// ─── The address and phone on one line (#14) ────────────────────────────

	public function test_the_address_and_phone_line_joins_both(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertParagraph( '12 Main Street, Franklin, PA 16323 · +1 (814) 555-0100 ext. 2', $this->paragraph( 'address_phone' ) );
	}

	/**
	 * @dataProvider provide_part_of_the_address_and_phone_line
	 *
	 * @param array<string, string> $details What the shelter filled in.
	 */
	public function test_the_address_and_phone_line_shows_whichever_is_filled_in( array $details, string $line ): void {
		ShelterKit_Profile::save( $details );

		$this->assertParagraph( $line, $this->paragraph( 'address_phone' ) );
	}

	/**
	 * @return array<string, array{array<string, string>, string}>
	 */
	public static function provide_part_of_the_address_and_phone_line(): array {
		return array(
			'only the phone'          => array( array( 'phone' => '814-555-0100' ), '814-555-0100' ),
			'only the street address' => array( array( 'street_address' => '12 Main Street' ), '12 Main Street' ),
			'only the town, as the address key shows it' => array( array( 'locality' => 'Franklin' ), 'Franklin' ),
			'a town and the phone'    => array(
				array(
					'locality' => 'Franklin',
					'phone'    => '814-555-0100',
				),
				'Franklin · 814-555-0100',
			),
		);
	}

	/**
	 * The name falls back to the site title, and the email isn't part of the
	 * line, so neither alone gives it anything to show.
	 */
	public function test_the_address_and_phone_line_is_left_out_with_only_a_name_or_an_email(): void {
		ShelterKit_Profile::save( array( 'name' => 'Paws & Claws Rescue' ) );
		$this->assertSame( '', trim( $this->paragraph( 'address_phone' ) ) );

		ShelterKit_Profile::save( array( 'email' => 'hello@example.org' ) );
		$this->assertSame( '', ShelterKit_Profile::binding_text( 'address_phone' ) );
		$this->assertSame( '', trim( $this->paragraph( 'address_phone' ) ) );
	}

	/**
	 * save() strips tags, but other code can write the option, so the line is
	 * escaped as any field is.
	 */
	public function test_the_address_and_phone_line_is_escaped_for_rich_text(): void {
		update_option(
			ShelterKit_Profile::OPTION,
			array(
				'street_address' => '12 Main & <b>Elm</b>',
				'phone'          => '814-555-0100',
			)
		);

		$html = $this->paragraph( 'address_phone' );
		$this->assertStringContainsString( '12 Main &amp; &lt;b&gt;Elm&lt;/b&gt; · 814-555-0100', $html );
		$this->assertStringNotContainsString( '<b>', $html );
	}

	public function test_the_address_and_phone_separator_is_translatable(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$translate = static fn( $translation, $text ) => '%1$s · %2$s' === $text ? '%2$s — %1$s' : $translation;
		add_filter( 'gettext', $translate, 10, 2 );
		$text = ShelterKit_Profile::binding_text( 'address_phone' );
		remove_filter( 'gettext', $translate, 10 );

		$this->assertSame( '+1 (814) 555-0100 ext. 2 — 12 Main Street, Franklin, PA 16323', $text );
	}

	/**
	 * Two things in one line have no one link, so a button keeps its own.
	 */
	public function test_the_address_and_phone_line_is_not_a_link(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertNull( ShelterKit_Profile::binding_link( 'address_phone' ) );
		$this->assertSame( 'https://saved.example/', $this->button_href( 'address_phone' ) );
	}

	public function test_the_address_and_phone_line_keeps_its_saved_text_for_another_location(): void {
		ShelterKit_Profile::save( self::DETAILS );

		$this->assertParagraph( 'Saved text', $this->paragraph( 'address_phone', 'Saved text', array( 'location' => 'loc_7f3a' ) ) );
	}

	public function test_the_editor_is_given_the_address_and_phone_line(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$data = ShelterKit_Profile::editor_data();

		$this->assertContains(
			array(
				'key'   => 'address_phone',
				'label' => 'Address and phone, on one line',
			),
			$data['fields']
		);
		$this->assertSame( '12 Main Street, Franklin, PA 16323 · +1 (814) 555-0100 ext. 2', $data['text']->address_phone );
		$this->assertObjectNotHasProperty( 'address_phone', $data['links'] );
	}

	public function test_without_the_source_the_saved_text_shows(): void {
		ShelterKit_Profile::save( self::DETAILS );
		unregister_block_bindings_source( self::SOURCE );

		$this->assertParagraph( 'Saved text', $this->paragraph( 'name' ) );
	}

	public function test_every_field_has_a_label_and_the_brand_color_is_not_one(): void {
		$fields = ShelterKit_Profile::binding_fields();
		$this->assertArrayNotHasKey( 'brand_color', $fields );
		foreach ( $fields as $key => $label ) {
			$this->assertNotSame( '', $label, $key );
			$this->assertNotNull( ShelterKit_Profile::binding_text( $key ), $key );
		}
	}

	// ─── Patterns ───────────────────────────────────────────────────────────

	public function test_the_patterns_and_their_category_are_registered(): void {
		$this->assertTrue( WP_Block_Pattern_Categories_Registry::get_instance()->is_registered( 'shelterkit-profile' ) );
		foreach ( array( 'shelterkit/contact-details', 'shelterkit/contact-buttons', 'shelterkit/legal-line' ) as $name ) {
			$this->assertTrue( WP_Block_Patterns_Registry::get_instance()->is_registered( $name ), $name );
		}
	}

	public function test_a_pattern_saves_the_details_it_was_inserted_with(): void {
		ShelterKit_Profile::save( self::DETAILS );
		$content = ShelterKit_Profile::patterns()['shelterkit/contact-details']['content'];

		$this->assertStringContainsString( '<h3 class="wp-block-heading">Paws &amp; Claws Rescue</h3>', $content );
		$this->assertStringContainsString( '<p>12 Main Street, Franklin, PA 16323</p>', $content );
		$this->assertStringContainsString( 'href="https://www.google.com/maps/search/?api=1&#038;query=12%20Main', $content );

		// What WordPress prints with every ShelterKit plugin turned off.
		unregister_block_bindings_source( self::SOURCE );
		$this->assertStringContainsString( 'Paws &amp; Claws Rescue', do_blocks( $content ) );
	}

	public function test_every_block_a_pattern_binds_uses_this_source_and_a_known_field(): void {
		ShelterKit_Profile::save( self::DETAILS );

		foreach ( ShelterKit_Profile::patterns() as $name => $pattern ) {
			$bound = 0;
			$walk  = function ( array $blocks ) use ( &$walk, &$bound, $name ): void {
				foreach ( $blocks as $block ) {
					foreach ( $block['attrs']['metadata']['bindings'] ?? array() as $binding ) {
						++$bound;
						$this->assertSame( self::SOURCE, $binding['source'], $name );
						$this->assertArrayHasKey( $binding['args']['key'], ShelterKit_Profile::binding_fields(), $name );
					}
					$walk( $block['innerBlocks'] );
				}
			};
			$walk( parse_blocks( $pattern['content'] ) );

			$this->assertGreaterThan( 0, $bound, "{$name} binds nothing" );
			$this->assertSame( $pattern['content'], serialize_blocks( parse_blocks( $pattern['content'] ) ), "{$name} does not survive a parse" );
		}
	}

	public function test_a_rendered_pattern_leaves_out_what_is_blank(): void {
		$details = self::DETAILS;
		unset( $details['phone'] );
		ShelterKit_Profile::save( $details );

		$html = do_blocks( ShelterKit_Profile::patterns()['shelterkit/contact-buttons']['content'] );
		$this->assertStringNotContainsString( 'Call us', $html );
		$this->assertStringContainsString( 'mailto:hello@example.org', $html );
		$this->assertStringContainsString( 'Get directions', $html );
	}

	// ─── The editor ─────────────────────────────────────────────────────────

	public function test_the_editor_script_is_given_the_values(): void {
		ShelterKit_Profile::save( self::DETAILS );
		ShelterKit_Profile::enqueue_editor_script();

		$this->assertTrue( wp_script_is( ShelterKit_Profile::EDITOR_SCRIPT, 'enqueued' ) );
		$script = wp_scripts()->registered[ ShelterKit_Profile::EDITOR_SCRIPT ];
		$this->assertStringEndsWith( '/shelterkit-profile-bindings.js', $script->src );
		$this->assertSame( array( 'wp-blocks' ), $script->deps );

		$inline = implode( '', (array) wp_scripts()->get_data( ShelterKit_Profile::EDITOR_SCRIPT, 'before' ) );
		$this->assertStringStartsWith( 'var shelterkitProfile = ', $inline );
		$data = json_decode( substr( rtrim( $inline, ';' ), strlen( 'var shelterkitProfile = ' ) ), true );

		$this->assertSame( self::SOURCE, $data['source'] );
		$this->assertSame( array_keys( ShelterKit_Profile::binding_fields() ), array_column( $data['fields'], 'key' ) );
		$this->assertSame( 'Paws & Claws Rescue', $data['text']['name'], 'Raw text: the script escapes rich text itself.' );
		$this->assertSame( array( 'address', 'phone', 'email', 'url' ), array_keys( $data['links'] ) );
		$this->assertSame( 'tel:+18145550100', $data['links']['phone'] );
	}

	public function test_the_editor_script_sits_beside_the_class(): void {
		$class_file = ( new ReflectionClass( ShelterKit_Profile::class ) )->getFileName();
		$this->assertFileExists( dirname( (string) $class_file ) . '/shelterkit-profile-bindings.js' );
	}

	public function test_the_inline_data_cannot_close_its_script_tag(): void {
		update_option( ShelterKit_Profile::OPTION, array( 'name' => '</script><script>alert(1)</script>' ) );
		ShelterKit_Profile::enqueue_editor_script();

		$inline = implode( '', (array) wp_scripts()->get_data( ShelterKit_Profile::EDITOR_SCRIPT, 'before' ) );
		$this->assertStringNotContainsString( '</script>', $inline );
	}
}
