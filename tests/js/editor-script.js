/**
 * The editor script against a stub of wp.blocks, with nothing to install.
 *
 * Run with: composer test:js (or node tests/js/editor-script.js).
 *
 * @package ShelterKit
 */
'use strict';

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );

const file = path.join( __dirname, '..', '..', 'src', 'shelterkit-profile-bindings.js' );

function load( data ) {
	let source = null;
	vm.runInNewContext( fs.readFileSync( file, 'utf8' ), {
		window: {
			wp: { blocks: { registerBlockBindingsSource: ( s ) => { source = s; } } },
			shelterkitProfile: data,
		},
	} );
	return source;
}

const DATA = {
	source: 'shelterkit/profile',
	label: 'Shelter Details',
	linkBlocks: [ 'core/button', 'core/navigation-link', 'core/navigation-submenu' ],
	fields: [ { key: 'name', label: 'Shelter name' }, { key: 'phone', label: 'Phone' }, { key: 'social', label: 'Social profile' } ],
	text: { name: 'Paws & Claws <Rescue>', phone: '+1 (814) 555-0100', social: '' },
	links: { phone: 'tel:+18145550100' },
	socialKey: 'social',
	socialBlock: 'core/social-link',
	socialServices: [ 'facebook', 'instagram', 'bluesky' ],
	social: { facebook: 'https://www.facebook.com/pawsandclaws', bluesky: 'https://bsky.app/profile/pawsandclaws.example' },
};

// Objects made inside the vm context have that context's prototypes, which
// strict deep equality rejects, so results are compared as plain data.
const plain = ( value ) => JSON.parse( JSON.stringify( value ) );

const source = load( DATA );
const values = ( blockName, bindings, attributes = {} ) => plain( source.getValues( {
	select: () => ( { getBlockName: () => blockName, getBlockAttributes: () => attributes } ),
	clientId: 'client-1',
	bindings,
} ) );
const social = { url: { args: { key: 'social' } } };

const tests = {
	'it registers the source with the label from PHP'() {
		assert.equal( source.name, 'shelterkit/profile' );
		assert.equal( source.label, 'Shelter Details' );
	},
	'the fields list offers every field but the social profile as a string'() {
		const expected = [
			{ label: 'Shelter name', type: 'string', args: { key: 'name' } },
			{ label: 'Phone', type: 'string', args: { key: 'phone' } },
		];
		assert.deepEqual( plain( source.getFieldsList() ), expected );
		assert.deepEqual( plain( source.getFieldsList( { context: {} } ) ), expected );
		assert.deepEqual( plain( source.getFieldsList( { context: { showLabels: undefined } } ) ), expected );
	},
	'inside Social Icons, the fields list offers only the social profile'() {
		const only = [ { label: 'Social profile', type: 'string', args: { key: 'social' } } ];
		assert.deepEqual( plain( source.getFieldsList( { context: { showLabels: false } } ) ), only );
		assert.deepEqual( plain( source.getFieldsList( { context: { showLabels: true } } ) ), only );
	},
	'it asks for the context Social Icons passes its icons'() {
		assert.deepEqual( plain( source.usesContext ), [ 'showLabels' ] );
	},
	'a Social Icon links to the profile for its own service'() {
		assert.deepEqual( values( 'core/social-link', social, { service: 'facebook' } ), { url: 'https://www.facebook.com/pawsandclaws' } );
		assert.deepEqual( values( 'core/social-link', social, { service: 'bluesky' } ), { url: 'https://bsky.app/profile/pawsandclaws.example' } );
	},
	'a service kept but not filled in gets no link, and another keeps its own'() {
		assert.deepEqual( values( 'core/social-link', social, { service: 'instagram' } ), { url: '' } );
		// Not even as undefined, which the editor would take as the link.
		const raw = ( attributes ) => Object.keys( source.getValues( {
			select: () => ( { getBlockName: () => 'core/social-link', getBlockAttributes: () => attributes } ),
			clientId: 'client-1',
			bindings: social,
		} ) );
		assert.deepEqual( raw( { service: 'github' } ), [] );
		assert.deepEqual( raw( {} ), [] );
	},
	'the social profile fills only a Social Icon\'s link'() {
		assert.deepEqual( values( 'core/button', social, { service: 'facebook' } ), {} );
		assert.deepEqual( values( 'core/navigation-link', social, { service: 'facebook' } ), {} );
		assert.deepEqual( values( 'core/paragraph', { content: { args: { key: 'social' } } } ), { content: '' } );
		assert.deepEqual( values( 'core/social-link', { url: { args: { key: 'phone' } } }, { service: 'facebook' } ), {} );
	},
	'rich text is escaped, an attribute is not'() {
		assert.deepEqual( values( 'core/paragraph', { content: { args: { key: 'name' } } } ), { content: 'Paws &amp; Claws &lt;Rescue&gt;' } );
		assert.deepEqual( values( 'core/image', { alt: { args: { key: 'name' } } } ), { alt: 'Paws & Claws <Rescue>' } );
	},
	'a link fills a link block, and nothing else'() {
		assert.deepEqual( values( 'core/button', { url: { args: { key: 'phone' } } } ), { url: 'tel:+18145550100' } );
		assert.deepEqual( values( 'core/image', { url: { args: { key: 'phone' } } } ), {} );
		assert.deepEqual( values( 'core/button', { url: { args: { key: 'name' } } } ), {} );
	},
	'an unknown key or attribute is left alone'() {
		assert.deepEqual( values( 'core/paragraph', { content: { args: { key: 'nonsense' } } } ), {} );
		assert.deepEqual( values( 'core/button', { rel: { args: { key: 'name' } } } ), {} );
	},
	'the main location can be named'() {
		assert.deepEqual( values( 'core/paragraph', { content: { args: { key: 'phone', location: 'main' } } } ), { content: '+1 (814) 555-0100' } );
	},
	'a binding to another location keeps its saved text'() {
		assert.deepEqual( values( 'core/button', {
			text: { args: { key: 'phone', location: 'loc_7f3a' } },
			url: { args: { key: 'phone', location: 'loc_7f3a' } },
		} ), {} );
	},
	'without its data it registers nothing'() {
		assert.equal( load( undefined ), null );
	},
};

let failed = 0;
for ( const [ name, test ] of Object.entries( tests ) ) {
	try {
		test();
		console.log( `ok - ${ name }` );
	} catch ( error ) {
		failed++;
		console.log( `FAIL - ${ name }\n${ error.message }` );
	}
}
console.log( failed ? `${ failed } failed.` : `All ${ Object.keys( tests ).length } editor script checks passed.` );
process.exit( failed ? 1 : 0 );
