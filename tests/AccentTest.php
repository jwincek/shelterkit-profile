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
		// remove_theme_support() reads a global that only the admin sets up.
		unset( $GLOBALS['_wp_theme_features']['custom-background'] );
		remove_theme_mod( 'background_color' );
		remove_theme_mod( 'background_image' );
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
				'accent_text'  => '#111111',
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


	// ─── The accent as text (#21) ───────────────────────────────────────────

	/**
	 * The test theme: a white page with #111111 text. The purple reads on it
	 * as it is, so it keeps the most it may, 70%.
	 */
	public function test_an_accent_that_reads_keeps_seventy_percent_mixed_with_the_text(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );

		$this->assertSame( '#5b248b', ShelterKit_Profile::accent_colors()['accent_text'], '70% of #7b2cbf, 30% of #111111' );
		$this->assertSame( 'color-mix(in srgb, #7b2cbf 70%, currentcolor)', ShelterKit_Profile::accent_text( '#7b2cbf' ) );
	}

	/**
	 * A pale accent keeps less, and exactly as much as reads: one percent
	 * more would not.
	 */
	public function test_a_pale_accent_keeps_the_most_that_reads(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();

		$css = ShelterKit_Profile::accent_text( '#f8bbd0' );
		$this->assertMatchesRegularExpression( '/^color-mix\(in srgb, #f8bbd0 (\d+)%, currentcolor\)$/', $css );
		preg_match( '/(\d+)%/', $css, $match );
		$share = (int) $match[1];

		$this->assertLessThan( 70, $share );
		$this->assertTrue( $this->reads( '#f8bbd0', '#111111', $share, '#ffffff', '#111111' ) );
		$this->assertFalse( $this->reads( '#f8bbd0', '#111111', $share + 1, '#ffffff', '#111111' ) );
	}

	public function test_on_a_dark_page_the_text_is_mixed_toward_the_light_text(): void {
		$this->dark_page( '#111111', '#f9f9f9' );
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );

		$colors = ShelterKit_Profile::accent_colors();
		$this->assertGreaterThan( $this->luminance( '#7b2cbf' ), $this->luminance( $colors['accent_text'] ), 'lighter than the accent' );
		$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $colors['accent_text'], '#111111' ) );
	}

	/**
	 * Every color in a grid, on a light page and a dark one: the text always
	 * reads, on the page, on a 4% panel of the text color and on a 10% tint
	 * of the accent, both as color-mix() works it out and as printed.
	 */
	public function test_the_accent_text_reads_for_any_color_on_light_and_dark_pages(): void {
		$brand  = '';
		$filter = static function () use ( &$brand ): array {
			return array( 'brand_color' => $brand );
		};
		$this->add_filter( 'pre_option_' . ShelterKit_Profile::OPTION, $filter );

		foreach ( array( array( '#ffffff', '#111111' ), array( '#111111', '#f9f9f9' ) ) as $page ) {
			$this->dark_page( $page[0], $page[1] );
			$this->add_filter( 'pre_option_' . ShelterKit_Profile::OPTION, $filter );
			foreach ( range( 0, 255, 51 ) as $red ) {
				foreach ( range( 0, 255, 51 ) as $green ) {
					foreach ( range( 0, 255, 51 ) as $blue ) {
						$brand = sprintf( '#%02x%02x%02x', $red, $green, $blue );
						$css   = ShelterKit_Profile::accent_text( $brand );
						$this->assertMatchesRegularExpression( '/^color-mix\(in srgb, ' . $brand . ' (\d+)%, currentcolor\)$/', $css, $brand . ' on ' . $page[0] );
						preg_match( '/(\d+)%, currentcolor/', $css, $match );
						$this->assertLessThanOrEqual( 70, (int) $match[1] );
						$this->assertTrue( $this->reads( $brand, $page[1], (int) $match[1], $page[0], $page[1] ), $brand . ' on ' . $page[0] );
					}
				}
			}
		}
	}

	/**
	 * When the page's own text falls short of 4.5:1, mixing with it can't
	 * help, so the accent moves toward black or white and is printed as a
	 * fixed color.
	 */
	public function test_when_the_page_text_falls_short_it_is_a_fixed_color_toward_black_or_white(): void {
		$this->dark_page( '#8a8a8a', '#ffffff' );
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );

		$css = ShelterKit_Profile::accent_text( '#7b2cbf' );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $css );
		$this->assertSame( $css, ShelterKit_Profile::accent_colors()['accent_text'] );
		$this->assertLessThan( $this->luminance( '#7b2cbf' ), $this->luminance( $css ), 'toward black, the farther from the page' );
		foreach ( array( '#8a8a8a', $this->mix_hex( '#8a8a8a', '#ffffff', 0.04 ), $this->mix_hex( '#8a8a8a', '#7b2cbf', 0.10 ) ) as $ground ) {
			$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $css, $ground ), $ground );
		}
	}

	public function test_a_translucent_page_background_gives_no_accent_text(): void {
		$this->dark_page( '#ffffff80', '#111111' );
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );

		$this->assertArrayNotHasKey( 'accent_text', ShelterKit_Profile::accent_colors() );
		$this->assertSame( '', ShelterKit_Profile::accent_text( '#7b2cbf' ) );
	}

	/**
	 * Half-black text on white is #7f7f7f, 4.0:1: mixing a pale accent with
	 * it can never reach 4.5:1, so that one is a fixed color.
	 */
	public function test_translucent_page_text_is_flattened_onto_the_background(): void {
		$this->dark_page( '#ffffff', '#00000080' );

		$this->assertSame( 'color-mix(in srgb, #7b2cbf 70%, currentcolor)', ShelterKit_Profile::accent_text( '#7b2cbf' ) );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', ShelterKit_Profile::accent_text( '#f8bbd0' ) );
	}

	// ─── Classic themes ─────────────────────────────────────────────────────

	/**
	 * A classic theme's text can't be read, so it is a fixed color, moved
	 * toward black or white from the Customizer's background color.
	 */
	public function test_a_classic_theme_with_a_background_color_gets_a_fixed_color(): void {
		add_theme_support( 'custom-background', array( 'default-color' => 'd1e4dd' ) );
		ShelterKit_Profile::save( array( 'brand_color' => '#f1c40f' ) );

		$text = ShelterKit_Profile::accent_text( '#f1c40f' );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $text );
		$this->assertLessThan( $this->luminance( '#f1c40f' ), $this->luminance( $text ), 'toward black on the mint page' );
		foreach ( array( '#d1e4dd', $this->mix_hex( '#d1e4dd', '#000000', 0.04 ), $this->mix_hex( '#d1e4dd', '#f1c40f', 0.10 ) ) as $ground ) {
			$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $text, $ground ), $ground );
		}

		$this->assertSame( $text, ShelterKit_Profile::accent_colors()['accent_text'] );
		ShelterKit_Profile::enqueue_accent_style();
		$this->assertStringContainsString( '--shelterkit-accent-text:' . $text . ';', implode( '', wp_styles()->get_data( ShelterKit_Profile::ACCENT_STYLE, 'after' ) ) );
	}

	public function test_an_accent_that_reads_on_a_classic_background_is_kept_whole(): void {
		add_theme_support( 'custom-background', array( 'default-color' => 'ffffff' ) );
		$this->assertSame( '#7b2cbf', ShelterKit_Profile::accent_text( '#7b2cbf' ) );
	}

	public function test_a_dark_classic_background_moves_the_text_toward_white(): void {
		add_theme_support( 'custom-background', array( 'default-color' => 'ffffff' ) );
		set_theme_mod( 'background_color', '1e1e1e' );

		$text = ShelterKit_Profile::accent_text( '#7b2cbf' );
		$this->assertGreaterThan( $this->luminance( '#7b2cbf' ), $this->luminance( $text ) );
		$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $text, '#1e1e1e' ) );
	}

	public function test_a_classic_theme_without_a_known_background_gets_no_accent_text(): void {
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );
		$this->assertSame( '', ShelterKit_Profile::accent_text( '#7b2cbf' ), 'no custom-background support' );
		$this->assertArrayNotHasKey( 'accent_text', ShelterKit_Profile::accent_colors() );

		add_theme_support( 'custom-background', array( 'default-color' => 'ffffff' ) );
		set_theme_mod( 'background_image', 'https://example.org/paws.jpg' );
		$this->assertSame( '', ShelterKit_Profile::accent_text( '#7b2cbf' ), 'a background image' );
	}

	// ─── The stylesheet, and a block's own accent ───────────────────────────

	public function test_the_stylesheet_prints_the_accent_text_after_the_other_three(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );
		ShelterKit_Profile::enqueue_accent_style();

		$this->assertSame(
			array( ':root{--shelterkit-accent:#7b2cbf;--shelterkit-on-accent:#ffffff;--shelterkit-accent-hover:#8f4cc9;--shelterkit-accent-text:color-mix(in srgb, var(--shelterkit-accent) 70%, currentcolor);}' ),
			wp_styles()->get_data( ShelterKit_Profile::ACCENT_STYLE, 'after' )
		);
	}

	public function test_a_palette_accent_stays_its_custom_property(): void {
		switch_theme( self::THEME );
		$this->add_theme_palette_color( 'primary', '#7b2cbf' );
		$this->forget_theme_json();

		$this->assertSame( 'color-mix(in srgb, var(--wp--preset--color--primary) 70%, currentcolor)', ShelterKit_Profile::accent_text( 'var(--wp--preset--color--primary)' ) );
		$this->assertMatchesRegularExpression( '/^color-mix\(in srgb, var\(--wp--preset--color--base\) (\d+)%, currentcolor\)$/', ShelterKit_Profile::accent_text( 'var(--wp--preset--color--base)' ) );
		preg_match( '/(\d+)%/', ShelterKit_Profile::accent_text( 'var(--wp--preset--color--base)' ), $match );
		$this->assertLessThan( 70, (int) $match[1], 'white on a white page keeps less' );
	}

	public function test_a_palette_color_from_the_site_editor_wins_over_the_themes(): void {
		switch_theme( self::THEME );
		$this->add_theme_palette_color( 'primary', '#7b2cbf' );
		$this->add_filter(
			'wp_theme_json_data_user',
			static function ( $data ) {
				return $data->update_with(
					array(
						'version'  => 3,
						'settings' => array( 'color' => array( 'palette' => array( array( 'slug' => 'primary', 'name' => 'Primary', 'color' => '#f8bbd0' ) ) ) ),
					)
				);
			}
		);
		$this->forget_theme_json();

		$text = ShelterKit_Profile::accent_text( 'var(--wp--preset--color--primary)' );
		$this->assertSame( str_replace( '#f8bbd0', 'var(--wp--preset--color--primary)', ShelterKit_Profile::accent_text( '#f8bbd0' ) ), $text );
		$this->assertStringNotContainsString( ' 70%', $text, "the Site Editor's pale pink, not the theme's purple" );
	}

	public function test_an_accent_that_is_the_page_text_is_plain_currentcolor(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();

		// No Brand color: the accent is the theme's button background, #111111, which is also its text.
		$this->assertSame( '#111111', ShelterKit_Profile::accent_colors()['accent_text'] );
		ShelterKit_Profile::enqueue_accent_style();
		$this->assertStringEndsWith( '--shelterkit-accent-text:currentcolor;}', wp_styles()->get_data( ShelterKit_Profile::ACCENT_STYLE, 'after' )[0] );

		$this->assertSame( 'currentcolor', ShelterKit_Profile::accent_text( '#111111' ) );
		$this->assertSame( 'currentcolor', ShelterKit_Profile::accent_text( '#111' ) );
		$this->assertSame( 'currentcolor', ShelterKit_Profile::accent_text( 'var(--wp--preset--color--contrast)' ) );
		$this->assertSame( 'color-mix(in srgb, #121212 70%, currentcolor)', ShelterKit_Profile::accent_text( '#121212' ), 'only the same color' );

		$row = ShelterKit_Profile::add_site_health_info( array() )[ ShelterKit_Profile::SITE_HEALTH_SECTION ]['fields']['accent_text'];
		$this->assertSame( '#111111 on the page: the text color around it', $row['value'] );
		$this->assertSame( 'text color, #111111 on the page', $row['debug'] );
	}

	public function test_an_accent_that_is_the_page_text_still_needs_the_text_to_read(): void {
		$this->dark_page( '#8a8a8a', '#ffffff' );
		$text = ShelterKit_Profile::accent_text( '#ffffff' );

		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $text, 'white text on grey falls short, so a fixed color' );
		$this->assertGreaterThanOrEqual( 4.5, $this->contrast( $text, '#8a8a8a' ) );
	}

	public function test_a_translucent_block_accent_is_flattened_onto_the_page(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();

		$this->assertStringStartsWith( 'color-mix(in srgb, #bd95df ', ShelterKit_Profile::accent_text( '#7b2cbf80' ) );
		$this->assertSame( '', ShelterKit_Profile::accent_text( '#7b2cbf00' ), 'fully transparent' );
	}

	public function test_an_accent_that_is_not_a_known_color_gives_nothing(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();

		foreach ( array( 'var(--wp--preset--color--no-such-slug)', 'red', '#abcde', '#fff;}body{display:none', 'var(--wp--preset--color--base);color:red', 'var(--my-accent)', '', array( '#7b2cbf' ), null ) as $accent ) {
			$this->assertSame( '', ShelterKit_Profile::accent_text( $accent ), wp_json_encode( $accent ) );
		}
	}

	// ─── Site Health ────────────────────────────────────────────────────────

	public function test_site_health_says_how_the_accent_text_is_made(): void {
		switch_theme( self::THEME );
		$this->forget_theme_json();
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );
		$row = ShelterKit_Profile::add_site_health_info( array() )[ ShelterKit_Profile::SITE_HEALTH_SECTION ]['fields']['accent_text'];
		$this->assertSame( '#5b248b on the page: 70% of the accent, mixed with the text color around it', $row['value'] );
		$this->assertSame( 'mix 70%, #5b248b on the page', $row['debug'] );

		$this->dark_page( '#8a8a8a', '#ffffff' );
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );
		$row  = ShelterKit_Profile::add_site_health_info( array() )[ ShelterKit_Profile::SITE_HEALTH_SECTION ]['fields']['accent_text'];
		$text = ShelterKit_Profile::accent_colors()['accent_text'];
		$this->assertSame( $text . ', a fixed color', $row['value'] );
		$this->assertSame( 'fixed ' . $text, $row['debug'] );
	}

	public function test_site_health_says_when_the_accent_text_is_not_known(): void {
		ShelterKit_Profile::save( array( 'brand_color' => '#7b2cbf' ) );
		$row = ShelterKit_Profile::add_site_health_info( array() )[ ShelterKit_Profile::SITE_HEALTH_SECTION ]['fields']['accent_text'];

		$this->assertSame( 'none', $row['debug'] );
	}

	public function test_without_an_accent_there_is_no_accent_text_row(): void {
		$this->assertArrayNotHasKey( 'accent_text', ShelterKit_Profile::add_site_health_info( array() )[ ShelterKit_Profile::SITE_HEALTH_SECTION ]['fields'] );
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	/**
	 * Switch to the test theme with this page background and text.
	 */
	private function dark_page( string $background, string $text ): void {
		switch_theme( self::THEME );
		foreach ( $this->filters as $filter ) {
			remove_filter( $filter[0], $filter[1] );
		}
		$this->filters = array();
		$this->filter_theme_json( 'wp_theme_json_data_theme', array( 'color' => array( 'background' => $background, 'text' => $text ) ) );
	}

	/**
	 * Whether the accent, at this share mixed with the text, reads on the
	 * page, on a 4% panel of the text and on a 10% tint of the accent:
	 * exactly, and rounded to hex. Worked out here, not by the class.
	 */
	private function reads( string $accent, string $text, int $percent, string $page, string $page_text ): bool {
		$grounds = array( $page, $this->mix_hex( $page, $page_text, 0.04 ), $this->mix_hex( $page, $accent, 0.10 ) );
		$a       = $this->channels( $accent );
		$t       = $this->channels( $text );
		$exact   = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$exact[] = $t[ $i ] * ( 1 - $percent / 100 ) + $a[ $i ] * $percent / 100;
		}
		foreach ( $grounds as $ground ) {
			if ( $this->contrast_channels( $exact, $this->channels( $ground ) ) < 4.5 || $this->contrast( $this->mix_hex( $text, $accent, $percent / 100 ), $ground ) < 4.5 ) {
				return false;
			}
		}
		return true;
	}

	private function mix_hex( string $base, string $other, float $share ): string {
		$a = $this->channels( $base );
		$b = $this->channels( $other );
		return sprintf( '#%02x%02x%02x', (int) round( $a[0] * ( 1 - $share ) + $b[0] * $share ), (int) round( $a[1] * ( 1 - $share ) + $b[1] * $share ), (int) round( $a[2] * ( 1 - $share ) + $b[2] * $share ) );
	}

	/**
	 * @return array<int, int>
	 */
	private function channels( string $hex ): array {
		$hex = ltrim( $this->long_hex( $hex ), '#' );
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	private function luminance( string $hex ): float {
		return $this->luminance_channels( $this->channels( $hex ) );
	}

	/**
	 * @param array<int, float|int> $channels Red, green and blue, 0–255.
	 */
	private function luminance_channels( array $channels ): float {
		$total = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c      = $channels[ $i ] / 255;
			$total += $weight * ( $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
		}
		return $total;
	}

	/**
	 * @param array<int, float|int> $first  A color's channels.
	 * @param array<int, float|int> $second Another's.
	 */
	private function contrast_channels( array $first, array $second ): float {
		$a = $this->luminance_channels( $first );
		$b = $this->luminance_channels( $second );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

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

	private function add_theme_palette_color( string $slug, string $color ): void {
		$this->add_filter(
			'wp_theme_json_data_theme',
			static function ( $data ) use ( $slug, $color ) {
				// The theme's data keeps its palette under its origin.
				$palette   = $data->get_data()['settings']['color']['palette']['theme'] ?? array();
				$palette[] = array(
					'slug'  => $slug,
					'name'  => ucfirst( $slug ),
					'color' => $color,
				);
				return $data->update_with(
					array(
						'version'  => 3,
						'settings' => array( 'color' => array( 'palette' => $palette ) ),
					)
				);
			}
		);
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
