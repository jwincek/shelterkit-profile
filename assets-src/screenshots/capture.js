/**
 * Capture the WordPress.org screenshots for ShelterKit Shelter Details.
 *
 * On a fresh, throwaway site with Twenty Twenty-Five, ShelterKit Shelter
 * Details active, and the demo content from fixtures.php:
 *
 *   PLAYWRIGHT_PATH=/path/to/node_modules/playwright \
 *   WP_URL=http://example.local WP_USER=admin WP_PASS='<throwaway password>' \
 *   node assets-src/screenshots/capture.js screenshots-draft
 *
 * Screenshot 5 shows Site Health with two copies of Shelter Details, so
 * capture it separately with ShelterKit Pets active too: SHOTS=5.
 *
 * Then review screenshots-draft/ and copy the keepers into .wordpress-org/.
 * Their numbers must line up with readme.txt's == Screenshots == captions,
 * which bin/check-screenshots.sh checks.
 *
 * Conventions, from the ShelterKit plugins' own capture scripts:
 *   - channel 'chrome', because Playwright's cached Chromium can be older;
 *   - log in by posting wp-login.php through the context's request API;
 *   - only the site itself is reachable: every other host is aborted;
 *   - element screenshots, not viewport clips, so nothing is sliced;
 *   - the admin bar, notices and footer are hidden before capturing.
 */

const path = require( 'path' );
const fs = require( 'fs' );

let chromium;
try {
	( { chromium } = require( process.env.PLAYWRIGHT_PATH ? path.resolve( process.env.PLAYWRIGHT_PATH ) : 'playwright' ) );
} catch ( e ) {
	console.error( 'Could not load Playwright. Set PLAYWRIGHT_PATH to a node_modules/playwright directory.' );
	process.exit( 1 );
}

const SITE = ( process.env.WP_URL || '' ).replace( /\/$/, '' );
const USER = process.env.WP_USER || 'admin';
const PASS = process.env.WP_PASS || '';
const OUT = process.argv[ 2 ] || 'screenshots-draft';
const SHOTS = ( process.env.SHOTS || '1,2,3,4' ).split( ',' ).map( Number );
const PAGE_SLUG = 'shelterkit-details-demo';

const HIDE = `
  #wpadminbar, #wpfooter, .notice, .update-nag, #screen-meta, #screen-meta-links { display: none !important; }
  html.wp-toolbar { padding-top: 0 !important; }
  html { scroll-behavior: auto !important; }
`;

async function shot( page, target, file ) {
	await page.addStyleTag( { content: HIDE } ).catch( () => {} );
	const element = typeof target === 'string' ? page.locator( target ).first() : target;
	try {
		await element.screenshot( { path: path.join( OUT, file ), timeout: 20000 } );
	} catch ( e ) {
		console.warn( `  SKIP  ${ file }: ${ String( e.message || e ).split( '\n' )[ 0 ] }` );
		return false;
	}
	console.log( `  ok    ${ file }` );
	return true;
}

// 'load', not 'networkidle': the admin's Heartbeat polls forever.
async function go( page, url, settle ) {
	await page.goto( url, { waitUntil: 'load', timeout: 60000 } );
	if ( settle ) {
		await page.waitForSelector( settle, { timeout: 30000 } ).catch( () => {} );
	}
	await page.waitForTimeout( 800 );
}

( async () => {
	if ( ! SITE || ! PASS ) {
		console.error( 'Set WP_URL, and WP_PASS to the password of a throwaway admin user.' );
		process.exit( 1 );
	}
	fs.mkdirSync( OUT, { recursive: true } );

	const browser = await chromium.launch( { channel: 'chrome' } );
	const origin = new URL( SITE ).origin;
	const context = await browser.newContext( { viewport: { width: 1280, height: 1000 }, deviceScaleFactor: 2 } );
	await context.route( '**/*', ( route ) => ( route.request().url().startsWith( origin ) ? route.continue() : route.abort() ) );
	const page = await context.newPage();

	await context.request.get( `${ SITE }/wp-login.php` );
	await context.request.post( `${ SITE }/wp-login.php`, {
		form: { log: USER, pwd: PASS, 'wp-submit': 'Log In', redirect_to: `${ SITE }/wp-admin/`, testcookie: '1' },
		maxRedirects: 0,
	} );
	await go( page, `${ SITE }/wp-admin/`, '#wpadminbar' );
	if ( ! ( await page.$( '#wpadminbar' ) ) ) {
		console.error( 'Login failed: no admin bar on /wp-admin/.' );
		process.exit( 1 );
	}

	// 1 and 2. Settings → Shelter Details, filled in, split at the Social
	// media heading: whole, the screen is too tall to read on the listing.
	if ( SHOTS.includes( 1 ) || SHOTS.includes( 2 ) ) {
		await go( page, `${ SITE }/wp-admin/options-general.php?page=shelterkit-profile`, '#wpbody-content .wrap form' );
		await page.addStyleTag( { content: HIDE } );
		await page.waitForTimeout( 300 );
		const box = await page.evaluate( () => {
			const wrap = document.querySelector( '#wpbody-content .wrap' ).getBoundingClientRect();
			const social = [ ...document.querySelectorAll( '#wpbody-content .wrap h2' ) ].find( ( h ) => /Social media/i.test( h.textContent ) );
			const split = social ? social.getBoundingClientRect().top : wrap.bottom;
			return { x: wrap.left, top: wrap.top + window.scrollY, split: split + window.scrollY, bottom: wrap.bottom + window.scrollY, width: wrap.width };
		} );
		// A margin of the screen's own background around the form.
		const pad = 16;
		const clip = ( from, to ) => ( { x: Math.max( 0, box.x - pad ), y: Math.max( 0, from - pad ), width: box.width + 2 * pad, height: to - from + 2 * pad } );
		if ( SHOTS.includes( 1 ) ) {
			// End above the Social media heading, margin included.
			await page.screenshot( { path: path.join( OUT, 'screenshot-1.png' ), clip: clip( box.top, box.split - 2 * pad ), fullPage: true } );
			console.log( '  ok    screenshot-1.png' );
		}
		if ( SHOTS.includes( 2 ) ) {
			await page.screenshot( { path: path.join( OUT, 'screenshot-2.png' ), clip: clip( box.split, box.bottom ), fullPage: true } );
			console.log( '  ok    screenshot-2.png' );
		}
	}

	// 3. The demo page on the front end, as a visitor sees it: logged out, so
	// no admin bar, and narrow enough that the page isn't mostly margin.
	if ( SHOTS.includes( 3 ) ) {
		const visitor = await browser.newContext( { viewport: { width: 960, height: 900 }, deviceScaleFactor: 2 } );
		await visitor.route( '**/*', ( route ) => ( route.request().url().startsWith( origin ) ? route.continue() : route.abort() ) );
		const front = await visitor.newPage();
		await go( front, `${ SITE }/${ PAGE_SLUG }/`, 'main' );
		await shot( front, 'main', 'screenshot-3.png' );
		await visitor.close();
	}

	// 4. The block editor: the phone paragraph selected, and the menu of
	// Shelter Details fields open in its Attributes panel.
	if ( SHOTS.includes( 4 ) ) {
		const id = await page.evaluate( async ( [ site, slug ] ) => {
			const r = await fetch( `${ site }/wp-json/wp/v2/pages?slug=${ slug }&status=publish`, { credentials: 'include' } );
			const j = await r.json();
			return Array.isArray( j ) && j[ 0 ] ? j[ 0 ].id : null;
		}, [ SITE, PAGE_SLUG ] );
		if ( ! id ) {
			console.warn( '  SKIP  screenshot-4.png: no demo page; run fixtures.php setup' );
		} else {
			await page.setViewportSize( { width: 1280, height: 860 } );
			await go( page, `${ SITE }/wp-admin/post.php?post=${ id }&action=edit`, '.editor-header' );
			await page.waitForTimeout( 3000 );
			await page.click( '.components-modal__screen-overlay button[aria-label="Close"]' ).catch( () => {} );
			// The block toolbar in the header, not floating over the text.
			await page.evaluate( () => window.wp.data.dispatch( 'core/preferences' ).set( 'core', 'fixedToolbar', true ) );
			const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
			await canvas.locator( 'p', { hasText: '555-0142' } ).first().click();
			await page.waitForTimeout( 1200 );
			const attributes = page.locator( '.block-editor-bindings__panel, .components-tools-panel' ).filter( { hasText: /Attributes/ } ).last();
			await attributes.scrollIntoViewIfNeeded().catch( () => {} );
			await attributes.locator( 'button, [role="button"]' ).filter( { hasText: /content/i } ).first().click().catch( ( e ) => console.warn( `  note  no field menu: ${ String( e.message ).split( '\n' )[ 0 ] }` ) );
			await page.waitForTimeout( 800 );
			// The menu lists sources first; open Shelter Details' list of fields.
			await page.locator( 'div[role="menu"] [role="menuitem"][aria-haspopup="menu"]' ).filter( { hasText: 'Shelter Details' } ).first().click().catch( ( e ) => console.warn( `  note  no Shelter Details submenu: ${ String( e.message ).split( '\n' )[ 0 ] }` ) );
			await page.waitForTimeout( 800 );
			await page.addStyleTag( { content: HIDE } );
			await page.waitForTimeout( 300 );
			// The editor's own frame: the hidden admin bar leaves a gap above it.
			await shot( page, '.interface-interface-skeleton', 'screenshot-4.png' );
			await page.setViewportSize( { width: 1280, height: 1000 } );
		}
	}

	// 5. Site Health → Info, the Shelter Details section. Capture it with a
	// second ShelterKit plugin active, so it lists two copies.
	if ( SHOTS.includes( 5 ) ) {
		await go( page, `${ SITE }/wp-admin/site-health.php?tab=debug`, '.health-check-accordion' );
		await page.addStyleTag( { content: HIDE } );
		const heading = page.locator( '.health-check-accordion-heading' ).filter( { hasText: 'ShelterKit Shelter Details' } ).first();
		await heading.locator( 'button' ).click();
		// No focus outline from the click in the shot.
		await page.evaluate( () => document.activeElement && document.activeElement.blur() );
		await page.waitForTimeout( 600 );
		const box = await page.evaluate( () => {
			const h = [ ...document.querySelectorAll( '.health-check-accordion-heading' ) ].find( ( e ) => /ShelterKit Shelter Details/.test( e.textContent ) );
			const panel = h && h.nextElementSibling;
			if ( ! h || ! panel ) {
				return null;
			}
			const a = h.getBoundingClientRect();
			const b = panel.getBoundingClientRect();
			return { x: a.left, y: a.top + window.scrollY, width: a.width, height: b.bottom - a.top };
		} );
		if ( box ) {
			await page.screenshot( { path: path.join( OUT, 'screenshot-5.png' ), clip: box, fullPage: true } );
			console.log( '  ok    screenshot-5.png' );
		} else {
			console.warn( '  SKIP  screenshot-5.png: no Shelter Details section in Site Health' );
		}
	}

	await browser.close();
} )();
