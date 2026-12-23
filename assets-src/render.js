/**
 * Render the WordPress.org icon and banner PNGs from their SVG sources.
 *
 *   PLAYWRIGHT_PATH=/path/to/node_modules/playwright node assets-src/render.js
 *
 * Writes the four PNGs into .wordpress-org/ and copies icon.svg beside them.
 *
 * Chrome renders them, not rsvg-convert, because the banner's text was spaced
 * against Chrome's Helvetica Neue: the title's width and the pills' padding
 * are tuned to it, and another renderer's font metrics would shift them.
 * Nothing outside the SVG is fetched, so a render can't depend on the network.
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

const SRC = __dirname;
const OUT = path.join( __dirname, '..', '.wordpress-org' );

const RENDERS = [
	[ 'icon.svg', 'icon-256x256.png', 256, 256 ],
	[ 'icon.svg', 'icon-128x128.png', 128, 128 ],
	[ 'banner.svg', 'banner-772x250.png', 772, 250 ],
	[ 'banner.svg', 'banner-1544x500.png', 1544, 500 ],
];

( async () => {
	fs.mkdirSync( OUT, { recursive: true } );
	const browser = await chromium.launch( { channel: 'chrome' } );
	try {
		for ( const [ source, target, width, height ] of RENDERS ) {
			// The artwork keeps its viewBox; only the drawn size changes.
			const svg = fs
				.readFileSync( path.join( SRC, source ), 'utf8' )
				.replace( /\swidth="\d+"\s+height="\d+"/, ` width="${ width }" height="${ height }"` );
			const page = await browser.newPage( { viewport: { width, height }, deviceScaleFactor: 1 } );
			await page.route( '**/*', ( route ) => route.abort() );
			await page.setContent(
				`<!doctype html><html><head><style>html,body{margin:0;padding:0;background:transparent}svg{display:block}</style></head><body>${ svg }</body></html>`,
				{ waitUntil: 'load' }
			);
			await page.locator( 'svg' ).screenshot( { path: path.join( OUT, target ), omitBackground: true } );
			await page.close();
			console.log( `  ok    ${ target }` );
		}
	} finally {
		await browser.close();
	}
	fs.copyFileSync( path.join( SRC, 'icon.svg' ), path.join( OUT, 'icon.svg' ) );
	console.log( '  ok    icon.svg' );
} )().catch( ( e ) => {
	console.error( e );
	process.exit( 1 );
} );
