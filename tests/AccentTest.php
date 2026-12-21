<?php
/**
 * The accent: the Brand color, or the theme's button colors, with a text
 * color that reads on it and a hover shade (#12).
 *
 * Theme cases switch to tests/data/themes/shelterkit-accent-test, which has a
 * theme.json whose button colors are palette references, and change it or the
 * Site Editor's styles with WordPress's own theme.json filters.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class AccentTest extends WP_UnitTestCase {

	private const THEME = 'shelterkit-accent-test';

	/**
	 * The theme directories before the test added its own.
	 *
	 * @var array<int, string>
	 */
	private array $theme_directories = array();

	/**
	 * Filters a test added, by hook.
	 *
	 * @var array<int, array{0: string, 1: callable}>
	 */
	private array $filters = array();

	public function set_up(): void {
		parent::set_up();
		$this->theme_directories = $GLOBALS['wp_theme_directories'];
		register_theme_directory( __DIR__ . '/data/themes' );
		search_theme_directories( true );
		$GLOBALS['wp_styles'] = null;
	}

	public function tear_down(): void {
		foreach ( $this->filters as $filter ) {
			remove_filter( $filter[0], $filter[1] );
		}
		delete_option( ShelterKit_Profile::OPTION );
		switch_theme( WP_DEFAULT_THEME );
		$GLOBALS['wp_theme_directories'] = $this->theme_directories;
		search_theme_directories( true );
		$this->forget_theme_json();
		$GLOBALS['wp_styles'] = null;
		parent::tear_down();
	}

	// ─── The Brand color ────────────────────────────────────────────────────

	public function test_the_brand_color_is_read_through_the_sanitiser(): void {
		update_option( ShelterKit_Profile::OPTION, array( 'brand_color' => '#7B2CBF' ) );
		$this->assertSame( '#7b2cbf', ShelterKit_Profile::brand_color() );

		update_option( ShelterKit_Profile::OPTION, array( 'brand_color' => 'red;background:url(x)' ) );
		$this->assertSame( '', ShelterKit_Profile::brand_color(), 'a value written around the sanitiser' );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public static function brand_colors(): array {
		return array(
			'dark purple: white text, a lighter hover' => array( '#7b2cbf', '#ffffff', '#8f4cc9' ),
			'blue: white, but a lighter hover would fail it' => array( '#3355ff', '#ffffff', '#2b48d9' ),
			'green: white fails, black passes'         => array( '#2e9e5b', '#000000', '#27864d' ),
			'pale yellow: black text, a darker hover'  => array( '#ffee58', '#000000', '#d9ca4b' ),
			'mid grey: a darker hover would fail black' => array( '#7a7a7a', '#000000', '#8e8e8e' ),
			'three digits'                             => array( '#abc', '#000000', '#919fad' ),
		);
	}

	/**
	 * @dataProvider brand_colors
	 */
	public function test_the_brand_color_gets_a_text_color_and_a_hover_shade( string $brand, string $text, string $hover ): void {
		ShelterKit_Profile::save( array( 'brand_color' => $brand ) );

		$colors = ShelterKit_Profile::accent_colors();
		$this->assertSame( $this->long_hex( $brand ), $colors['accent'] );
		$this->assertSame( $text, $colors['on_accent'] );
		$this->assertSame( $hover, $colors['accent_hover'] );
		$this->assertSame( 'brand', $colors['source'] );
	}

	/**
	 * Every color in a grid across the whole range, 16 steps per channel.
	 */
	public function test_the_text_reads_on_the_accent_and_on_its_hover_for_any_color(): void {
		$brand  = '';
		$filter = static function () use ( &$brand ): array {
			return array( 'brand_color' => $brand );
		};
		$this->add_filter( 'pre_option_' . ShelterKit_Profile::OPTION, $filter );

		$steps = range( 0, 255, 17 );
		foreach ( $steps as $red ) {
			foreach ( $steps as $green ) {
				foreach ( $steps as $blue ) {
					$brand  = sprintf( '#%02x%02x%02x', $red, $green, $blue );
					$colors = ShelterKit_Profile::accent_colors();
					$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $colors['on_accent'], $colors['accent'] ), $brand );
					$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $colors['on_accent'], $colors['accent_hover'] ), $brand . ' hover' );
					$this->assertNotSame( $colors['accent'], $colors['accent_hover'], $brand . ' hover is visible' );
				}
			}
		}
	}

	// ─── The theme's button colors ──────────────────────────────────────────

	public function test_without_a_brand_color_the_accent_is_the_themes_button_colors(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();

		$this->assertSame(
			array(
				'accent'       => '#111111',
				'on_accent'    => '#ffffff',
				'accent_hover' => '#353535',
				'source'       => 'theme',
			),
			ShelterKit_Profile::accent_colors()
		);
	}

	public function test_the_brand_color_wins_over_the_theme(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );

		$colors = ShelterKit_Profile::accent_colors();
		$this->assertSame( '#7b2cbf', $colors['accent'] );
		$this->assertSame( 'brand', $colors['source'] );
	}

	public function test_a_theme_text_color_that_reads_is_kept_even_if_not_white(): void {
		$this->theme_button( array( 'background' => '#111111', 'text' => '#f9f9f9' ) );
		$this->assertSame( '#f9f9f9', ShelterKit_Profile::accent_colors()['on_accent'] );

		$this->theme_button( array( 'background' => '#9dff20', 'text' => '#000000' ) );
		$this->assertSame( '#000000', ShelterKit_Profile::accent_colors()['on_accent'] );
	}

	/**
	 * Changes made in the Site Editor's Styles count, and text that falls
	 * below 4.5:1 is replaced.
	 */
	public function test_site_editor_button_colors_count_and_unreadable_text_is_replaced(): void {
		switch_theme( self::THEME );
		$this->filter_theme_json(
			'wp_theme_json_data_user',
			array( 'elements' => array( 'button' => array( 'color' => array( 'background' => '#2e9e5b', 'text' => '#ffffff' ) ) ) )
		);

		$colors = ShelterKit_Profile::accent_colors();
		$this->assertSame( '#2e9e5b', $colors['accent'] );
		$this->assertSame( '#000000', $colors['on_accent'], 'white is 3.4:1 on it' );
		$this->assertSame( '#27864d', $colors['accent_hover'] );
	}

	public function test_a_translucent_background_is_flattened_onto_the_page(): void {
		switch_theme( self::THEME );
		$this->filter_theme_json(
			'wp_theme_json_data_theme',
			array(
				'color'    => array( 'background' => '#fcfcfc' ),
				'elements' => array( 'button' => array( 'color' => array( 'background' => '#000000bf', 'text' => '#fcfcfc' ) ) ),
			)
		);

		$colors = ShelterKit_Profile::accent_colors();
		$this->assertSame( '#3f3f3f', $colors['accent'] );
		$this->assertSame( '#fcfcfc', $colors['on_accent'] );
		$this->assertSame( '#5b5b5b', $colors['accent_hover'] );
	}

	public function test_translucent_text_is_flattened_onto_the_background(): void {
		$this->theme_button( array( 'background' => '#111111', 'text' => '#ffffff80' ) );

		$colors = ShelterKit_Profile::accent_colors();
		$this->assertSame( '#888888', $colors['on_accent'] );
		$this->assertSame( '#0e0e0e', $colors['accent_hover'], 'a lighter hover would take it below 4.5:1' );
	}

	/**
	 * @return array<string, array{0: array<string, string>}>
	 */
	public static function unusable_backgrounds(): array {
		return array(
			'transparent'                  => array( array( 'button' => 'transparent' ) ),
			'fully transparent hex'        => array( array( 'button' => '#00000000' ) ),
			'currentColor'                 => array( array( 'button' => 'currentColor' ) ),
			'not hex'                      => array( array( 'button' => 'rgb(17, 17, 17)' ) ),
			'translucent, on a non-hex page' => array(
				array(
					'button' => '#000000bf',
					'page'   => 'rgb(252, 252, 252)',
				),
			),
		);
	}

	/**
	 * Each plugin then keeps its own colors.
	 *
	 * @dataProvider unusable_backgrounds
	 *
	 * @param array<string, string> $values The button's background, and the page's.
	 */
	public function test_a_background_that_is_not_a_usable_color_gives_no_accent( array $values ): void {
		switch_theme( self::THEME );
		$styles = array( 'elements' => array( 'button' => array( 'color' => array( 'background' => $values['button'] ) ) ) );
		if ( isset( $values['page'] ) ) {
			$styles['color'] = array( 'background' => $values['page'] );
		}
		$this->filter_theme_json( 'wp_theme_json_data_theme', $styles );

		$this->assertSame( array(), ShelterKit_Profile::accent_colors() );
	}

	/**
	 * Global styles would give WordPress's default button color, not the
	 * classic theme's own.
	 */
	public function test_a_theme_without_a_theme_json_gives_no_accent(): void {
		$this->assertFalse( wp_theme_has_theme_json(), 'the test library\'s default theme is classic' );
		$this->assertSame( array(), ShelterKit_Profile::accent_colors() );
	}

	// ─── The stylesheet ─────────────────────────────────────────────────────

	public function test_the_stylesheet_is_hooked_for_the_front_end_and_the_editor_canvas(): void {
		$this->assertSame( 10, has_action( 'enqueue_block_assets', array( ShelterKit_Profile::class, 'enqueue_accent_style' ) ) );
	}

	/**
	 * The names are permanent: plugins' stylesheets read them.
	 */
	public function test_the_stylesheet_prints_the_three_custom_properties(): void {
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );
		ShelterKit_Profile::enqueue_accent_style();

		$this->assertTrue( wp_style_is( ShelterKit_Profile::ACCENT_STYLE ) );
		$this->assertSame(
			array( ':root{--shelterkit-accent:#7b2cbf;--shelterkit-on-accent:#ffffff;--shelterkit-accent-hover:#8f4cc9;}' ),
			wp_styles()->get_data( ShelterKit_Profile::ACCENT_STYLE, 'after' )
		);
		$this->assertStringContainsString( '--shelterkit-accent:#7b2cbf;', get_echo( array( wp_styles(), 'do_items' ), array( array( ShelterKit_Profile::ACCENT_STYLE ) ) ) );
	}

	public function test_nothing_is_printed_without_an_accent(): void {
		ShelterKit_Profile::enqueue_accent_style();
		$this->assertFalse( wp_style_is( ShelterKit_Profile::ACCENT_STYLE, 'registered' ) );

		update_option( ShelterKit_Profile::OPTION, array( 'brand_color' => '#fff;}body{display:none' ) );
		ShelterKit_Profile::enqueue_accent_style();
		$this->assertFalse( wp_style_is( ShelterKit_Profile::ACCENT_STYLE, 'registered' ), 'a stored value that is not a hex color' );
	}

	// ─── A block's own Accent ───────────────────────────────────────────────

	public function test_a_palette_slug_becomes_its_custom_property(): void {
		$this->assertSame( 'var(--wp--preset--color--vivid-red)', ShelterKit_Profile::block_color( 'vivid-red', null ) );
		$this->assertSame( 'var(--wp--preset--color--accent-1)', ShelterKit_Profile::block_color( 'accent1', null ), 'as withColors() stores it' );
		$this->assertSame( 'var(--wp--preset--color--vivid-red)', ShelterKit_Profile::block_color( 'vividRed', '#000000' ), 'the slug wins' );
	}

	/**
	 * Kebab-casing drops punctuation, so nothing that could end the value
	 * survives; what is left that is not a plain slug is refused.
	 */
	public function test_a_slug_cannot_break_out_of_the_value(): void {
		$this->assertSame( 'var(--wp--preset--color--red-background-url-x)', ShelterKit_Profile::block_color( 'red);background:url(x', null ) );
		$this->assertSame( '', ShelterKit_Profile::block_color( 'café', null ) );
		$this->assertSame( '#abc', ShelterKit_Profile::block_color( 'café', '#abc' ), 'the custom color stands in' );
	}

	public function test_a_custom_color_must_be_a_hex_color(): void {
		foreach ( array( '#abc', '#abcd', '#aabbcc', '#aabbcc80', '#AABBCC' ) as $color ) {
			$this->assertSame( $color, ShelterKit_Profile::block_color( null, $color ) );
		}
		foreach ( array( '#abcde', 'red', '#fff;background:url(x)', '', array( '#abc' ), 7 ) as $color ) {
			$this->assertSame( '', ShelterKit_Profile::block_color( '', $color ), wp_json_encode( $color ) );
		}
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	/**
	 * Switch to the test theme with these button colors.
	 *
	 * @param array<string, string> $color The button's background and text.
	 */
	private function theme_button( array $color ): void {
		switch_theme( self::THEME );
		foreach ( $this->filters as $filter ) {
			remove_filter( $filter[0], $filter[1] );
		}
		$this->filter_theme_json( 'wp_theme_json_data_theme', array( 'elements' => array( 'button' => array( 'color' => $color ) ) ) );
	}

	/**
	 * Merge styles into the theme's or the user's theme.json data.
	 *
	 * @param string               $hook   wp_theme_json_data_theme or _user.
	 * @param array<string, mixed> $styles The styles to merge.
	 */
	private function filter_theme_json( string $hook, array $styles ): void {
		$this->add_filter(
			$hook,
			static function ( $data ) use ( $styles ) {
				return $data->update_with(
					array(
						'version' => 3,
						'styles'  => $styles,
					)
				);
			}
		);
		$this->forget_theme_json();
	}

	/**
	 * Add a filter that tear_down() removes.
	 *
	 * @param string   $hook     Hook.
	 * @param callable $callback Callback.
	 */
	private function add_filter( string $hook, callable $callback ): void {
		add_filter( $hook, $callback );
		$this->filters[] = array( $hook, $callback );
	}

	private function forget_theme_json(): void {
		WP_Theme_JSON_Resolver::clean_cached_data();
		wp_clean_theme_json_cache();
	}

	private function long_hex( string $hex ): string {
		$hex = strtolower( ltrim( $hex, '#' ) );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return '#' . $hex;
	}

	/**
	 * The WCAG contrast of two six-digit hex colors, worked out here rather
	 * than by the class under test.
	 */
	private function contrast( string $first, string $second ): float {
		$luminance = static function ( string $hex ): float {
			$total = 0.0;
			foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
				$c      = hexdec( substr( $hex, 1 + $i * 2, 2 ) ) / 255;
				$total += $weight * ( $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
			}
			return $total;
		};
		$a = $luminance( $first );
		$b = $luminance( $second );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}
}
