<?php
/**
 * Where the Shelter Details screen lives: Settings, whichever plugin carries
 * the copy that loads.
 *
 * Until 1.5.0 the host plugin chose the menu, so the screen moved between
 * Pets and Donations whenever the other one carried the newer copy.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class SettingsPageTest extends WP_UnitTestCase {

	private const MENU_GLOBALS = array(
		'submenu',
		'_registered_pages',
		'_parent_pages',
		'_wp_submenu_nopriv',
		'admin_page_hooks',
		'plugin_page',
		'pagenow',
	);

	/**
	 * @var array<string, mixed>
	 */
	private array $saved = array();

	/**
	 * @var list<string>
	 */
	private array $redirects = array();

	public function set_up(): void {
		parent::set_up();

		if ( ! function_exists( 'add_submenu_page' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( self::MENU_GLOBALS as $global ) {
			$this->saved[ $global ] = $GLOBALS[ $global ] ?? null;
			$GLOBALS[ $global ]     = null;
		}

		// What wp-admin/includes/menu.php sets for core's menus before
		// admin_menu fires. Without it, every page is named admin_page_*.
		$GLOBALS['admin_page_hooks'] = array(
			'options-general.php'         => 'settings',
			'edit.php?post_type=vcps_pet' => 'vcps_pet',
		);

		remove_all_actions( 'load-settings_page_shelterkit-profile' );
	}

	public function tear_down(): void {
		foreach ( $this->saved as $global => $value ) {
			$GLOBALS[ $global ] = $value;
		}
		remove_all_actions( 'load-settings_page_shelterkit-profile' );
		parent::tear_down();
	}

	public function test_the_copy_registers_the_screen_and_the_redirect_itself(): void {
		$this->assertSame( 10, has_action( 'admin_menu', array( ShelterKit_Profile::class, 'register_settings_page' ) ) );
		$this->assertSame( 10, has_action( 'wp_admin_page_not_found', array( ShelterKit_Profile::class, 'redirect_moved_page' ) ) );
		$this->assertSame( 10, has_action( 'admin_page_access_denied', array( ShelterKit_Profile::class, 'redirect_moved_page' ) ) );
	}

	public function test_the_screen_is_under_settings(): void {
		$this->log_in_as( 'administrator' );

		ShelterKit_Profile::register_settings_page();

		$this->assertSame( 1, $this->entries( 'options-general.php' ) );
		$this->assertSame( admin_url( 'options-general.php?page=shelterkit-profile' ), menu_page_url( ShelterKit_Profile::PAGE, false ) );
		$this->assertSame(
			10,
			has_action( 'load-settings_page_shelterkit-profile', array( ShelterKit_Profile::class, 'load_page' ) ),
			'the color picker loads on the screen, whose ID is settings_page_shelterkit-profile'
		);
	}

	/**
	 * Pets and Donations, written for 1.4.0, still call add_settings_page()
	 * with their own menu when their copy won. With 1.5.0 loaded that must
	 * neither move the screen nor list it twice.
	 */
	public function test_calls_from_older_plugins_neither_move_nor_repeat_the_screen(): void {
		$this->log_in_as( 'administrator' );

		ShelterKit_Profile::register_settings_page();
		ShelterKit_Profile::add_settings_page( 'edit.php?post_type=vcps_pet' );
		ShelterKit_Profile::add_settings_page( 'shelterkit-donations' );
		ShelterKit_Profile::add_settings_page();

		$this->assertSame( 1, $this->entries( 'options-general.php' ) );
		$this->assertSame( 0, $this->entries( 'edit.php?post_type=vcps_pet' ) );
		$this->assertSame( 0, $this->entries( 'shelterkit-donations' ) );
	}

	public function test_an_older_plugins_call_alone_still_puts_the_screen_under_settings(): void {
		$this->log_in_as( 'administrator' );

		ShelterKit_Profile::add_settings_page( 'edit.php?post_type=vcps_pet' );

		$this->assertSame( 1, $this->entries( 'options-general.php' ) );
		$this->assertSame( 0, $this->entries( 'edit.php?post_type=vcps_pet' ) );
	}

	public function test_a_user_who_cannot_manage_options_gets_no_menu_entry(): void {
		$this->log_in_as( 'editor' );

		ShelterKit_Profile::register_settings_page();

		$this->assertSame( 0, $this->entries( 'options-general.php' ) );
		$this->assertSame( '', menu_page_url( ShelterKit_Profile::PAGE, false ), 'plugins show "Shelter Details" without a link' );
		$this->assertTrue(
			isset( $GLOBALS['_wp_submenu_nopriv']['options-general.php']['shelterkit-profile'] ),
			'WordPress records the screen as one this user may not open, so it refuses them rather than calling it missing'
		);
	}

	/**
	 * @return array<string, array{string, string, bool}>
	 */
	public static function addresses(): array {
		return array(
			'the Pets menu, before 1.5.0'    => array( 'edit.php', 'shelterkit-profile', true ),
			'admin.php, as Donations linked' => array( 'admin.php', 'shelterkit-profile', true ),
			'the screen itself'              => array( 'options-general.php', 'shelterkit-profile', false ),
			'another plugin screen'          => array( 'edit.php', 'petsync-kennel-cards', false ),
		);
	}

	/**
	 * @dataProvider addresses
	 *
	 * @param string $pagenow     The admin file requested.
	 * @param string $plugin_page The page= argument.
	 * @param bool   $moves       Whether the request is sent to Settings.
	 */
	public function test_a_refused_old_address_is_sent_to_settings( string $pagenow, string $plugin_page, bool $moves ): void {
		$GLOBALS['pagenow']     = $pagenow;
		$GLOBALS['plugin_page'] = $plugin_page;
		add_filter( 'wp_redirect', array( $this, 'capture_redirect' ) );

		// Each is how WordPress refuses a page: 7.2 first asks whether it
		// exists under the requested menu, then whether the user may open it.
		do_action( 'wp_admin_page_not_found' );
		do_action( 'admin_page_access_denied' );

		$expected = $moves ? array_fill( 0, 2, admin_url( 'options-general.php?page=shelterkit-profile' ) ) : array();
		$this->assertSame( $expected, $this->redirects );
	}

	public function test_no_page_requested_means_no_redirect(): void {
		$GLOBALS['pagenow'] = 'edit.php';

		$this->assertNull( ShelterKit_Profile::moved_page_url() );
	}

	/**
	 * Records the redirect and stops it, so the handler does not exit.
	 *
	 * @param string $location Where WordPress was about to send the browser.
	 * @return false
	 */
	public function capture_redirect( $location ): bool {
		$this->redirects[] = $location;
		return false;
	}

	private function log_in_as( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/**
	 * How many times the screen is listed under a menu.
	 *
	 * @param string $parent The parent menu's slug.
	 */
	private function entries( string $parent ): int {
		$items = $GLOBALS['submenu'][ $parent ] ?? array();

		return count( array_filter( $items, static fn( array $item ): bool => 'shelterkit-profile' === $item[2] ) );
	}
}
