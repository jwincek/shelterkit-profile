<?php
/**
 * What the source must hold to so that plugins can carry it safely.
 *
 * Every plugin's copy is made by bin/sync-shelter-profile.sh, which rewrites
 * the quoted 'shelterkit' to the host plugin's slug. That is only safe while
 * the quoted string means a text domain and nothing else, and every
 * translated string carries it. The registry's methods are frozen, because
 * whichever plugin loads first defines the class for all of them.
 *
 * @package ShelterKit
 */

declare( strict_types = 1 );

final class SourceContractTest extends WP_UnitTestCase {

	private const FILES = array( 'class-shelterkit-profile.php', 'class-shelterkit-profile-versions.php', 'class-shelterkit-profile-schema.php' );

	/**
	 * The one place a plugin's own name may appear: the structured data steps
	 * aside while a ShelterKit Pets from before 1.7.0 prints its own, and
	 * only that class says so. Exactly this literal, in exactly this file.
	 */
	private const OLDER_COPY_LITERAL = "'Petsync\\\\Schema\\\\Animal_Shelter'";

	private const GETTEXT = array(
		'__',
		'_e',
		'_x',
		'_ex',
		'_n',
		'_nx',
		'esc_html__',
		'esc_html_e',
		'esc_html_x',
		'esc_attr__',
		'esc_attr_e',
		'esc_attr_x',
	);

	/**
	 * The sync rewrites every quoted 'shelterkit'. If one were an option name,
	 * a hook or a menu slug, each plugin's copy would rename it to the
	 * plugin's own slug, and the copies would disagree about stored data.
	 */
	public function test_the_placeholder_domain_is_only_ever_a_text_domain(): void {
		foreach ( self::FILES as $file ) {
			foreach ( $this->string_tokens( $file ) as $token ) {
				if ( "'shelterkit'" !== $token['text'] ) {
					continue;
				}
				$this->assertContains(
					$token['call'],
					self::GETTEXT,
					"{$file}:{$token['line']} uses 'shelterkit' outside a translation call"
				);
				$this->assertTrue( $token['last'], "{$file}:{$token['line']} uses 'shelterkit' other than as the domain argument" );
			}
		}
	}

	/**
	 * A string with any other domain would keep it in every copy: Plugin
	 * Check reports the mismatch as an error, and make-pot leaves the string
	 * out of the host plugin's POT.
	 */
	public function test_every_translation_call_uses_the_placeholder_domain(): void {
		$calls = 0;
		foreach ( self::FILES as $file ) {
			foreach ( $this->translation_calls( $file ) as $call ) {
				++$calls;
				$this->assertSame( "'shelterkit'", $call['domain'], "{$file}:{$call['line']} {$call['name']}() must end with the domain 'shelterkit'" );
			}
		}
		$this->assertGreaterThan( 0, $calls, 'the tokenizer found no translation calls at all' );
	}

	/**
	 * Plugins compare the copy's version with the release tag, and a plugin's
	 * check script compares it with the @version tag in the docblock.
	 */
	public function test_the_version_constant_and_the_version_tag_agree(): void {
		$src = $this->source( 'class-shelterkit-profile.php' );
		$this->assertMatchesRegularExpression( "/public const VERSION = '[0-9]+\.[0-9]+\.[0-9]+';/", $src );
		$this->assertMatchesRegularExpression( '/^ \* @version ' . preg_quote( ShelterKit_Profile::VERSION, '/' ) . '$/m', $src );
	}

	/**
	 * A namespace would make each copy a different class, and the
	 * class_exists() guard the mechanism rests on would never fire. Naming
	 * from any one plugin would ship in all of them.
	 */
	public function test_the_files_carry_no_namespace_and_no_plugins_naming(): void {
		foreach ( self::FILES as $file ) {
			$src = $this->source( $file );

			if ( 'class-shelterkit-profile-schema.php' === $file ) {
				$this->assertSame( 1, substr_count( $src, self::OLDER_COPY_LITERAL ), 'the older copy is named once, in OLDER_COPIES' );
				$this->assertMatchesRegularExpression( '/private const OLDER_COPIES = array\( ' . preg_quote( self::OLDER_COPY_LITERAL, '/' ) . ' \);/', $src );
				$src = str_replace( self::OLDER_COPY_LITERAL, '', $src );
			}

			$this->assertDoesNotMatchRegularExpression( '/^\s*namespace\s+/m', $src, "$file must not be namespaced" );
			$this->assertMatchesRegularExpression( '/if\s*\(\s*!\s*class_exists\(/', $src, "$file must guard its own definition" );
			foreach ( array( 'Petsync', 'petsync', 'Starter_Shelter', 'starter_shelter', 'skdon', 'shelterkit-pets', 'shelterkit-donations', 'shelterkit-events' ) as $name ) {
				$this->assertStringNotContainsString( $name, $src, "$file must not carry a plugin's own naming ($name)" );
			}
		}
	}

	/**
	 * Whichever plugin loads first defines the registry, so a newer plugin may
	 * be talking to an older copy of it. Adding, removing or changing a public
	 * method breaks that. If this fails, the change needs a new class, not an
	 * edit to this one.
	 */
	public function test_the_registry_interface_is_frozen(): void {
		$methods = array();
		foreach ( ( new ReflectionClass( 'ShelterKit_Profile_Versions' ) )->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
			$params = array();
			foreach ( $method->getParameters() as $param ) {
				$params[] = ( $param->getType() ? $param->getType() . ' ' : '' ) . '$' . $param->getName();
			}
			$methods[ $method->getName() ] = '(' . implode( ', ', $params ) . '): ' . $method->getReturnType();
		}
		ksort( $methods );

		$this->assertSame(
			array(
				'active_version' => '(): string',
				'load'           => '(): void',
				'register'       => '(string $version, string $file): void',
				'registered'     => '(): array',
				'winner'         => '(): ?string',
			),
			$methods
		);
	}

	/**
	 * Each bound block saves its key in post content, so a released key is
	 * never renamed or removed (README, rule 8). Add a key here when it is
	 * released; never take one out.
	 */
	public function test_released_binding_keys_are_never_removed(): void {
		$released = array(
			// 1.5.0.
			'name',
			'address',
			'street_address',
			'locality',
			'region',
			'postal_code',
			'country',
			'phone',
			'email',
			'url',
			'tax_id',
			'tax_id_line',
			'copyright',
			// 1.7.0.
			'address_phone',
			'social',
		);

		$this->assertSame( array(), array_values( array_diff( $released, array_keys( ShelterKit_Profile::binding_fields() ) ) ) );
	}

	/**
	 * A plugin with an older bindings source of its own, such as ShelterKit
	 * Pets' petsync/shelter, hands its bindings to binding_value(). A copy of
	 * any later version may be the one answering, so the signature is fixed.
	 */
	public function test_binding_value_keeps_its_signature(): void {
		$method = new ReflectionMethod( 'ShelterKit_Profile', 'binding_value' );
		$params = array();
		foreach ( $method->getParameters() as $param ) {
			$params[] = ( $param->getType() ? $param->getType() . ' ' : '' ) . '$' . $param->getName() . ( $param->isOptional() ? ' = …' : '' );
		}

		$this->assertTrue( $method->isPublic() && $method->isStatic() );
		$this->assertSame( '(array $source_args, $block_instance, string $attribute_name): ?string', '(' . implode( ', ', $params ) . '): ' . $method->getReturnType() );
	}

	/**
	 * The editor script takes every string from PHP, so it has nothing to
	 * translate and nothing for the sync to rewrite: every plugin's copy is
	 * the source byte for byte.
	 */
	public function test_the_editor_script_carries_no_text_domain(): void {
		$js = (string) file_get_contents( dirname( __DIR__ ) . '/src/shelterkit-profile-bindings.js' );
		$this->assertStringNotContainsString( "'shelterkit'", $js );
		$this->assertDoesNotMatchRegularExpression( '/\bwp\.i18n\b|\b__\(/', $js );
	}

	/**
	 * The sync copies everything in src/ into every plugin, so a file there
	 * ships to every site. Adding one should be a decision, made here.
	 */
	public function test_src_holds_only_the_profile(): void {
		$files = array_map( 'basename', (array) glob( dirname( __DIR__ ) . '/src/*' ) );
		sort( $files );
		$this->assertSame(
			array( 'class-shelterkit-profile-schema.php', 'class-shelterkit-profile-versions.php', 'class-shelterkit-profile.php', 'shelterkit-profile-bindings.js' ),
			$files
		);
	}

	private function source( string $file ): string {
		return (string) file_get_contents( dirname( __DIR__ ) . '/src/' . $file );
	}

	/**
	 * Every string literal, with the function call it is an argument of and
	 * whether it is that call's last argument.
	 *
	 * @return list<array{text: string, line: int, call: string, last: bool}>
	 */
	private function string_tokens( string $file ): array {
		$out = array();
		foreach ( $this->walk( $file ) as $item ) {
			if ( T_CONSTANT_ENCAPSED_STRING === $item['id'] ) {
				$out[] = array(
					'text' => $item['text'],
					'line' => $item['line'],
					'call' => $item['call'],
					'last' => $item['last'],
				);
			}
		}
		return $out;
	}

	/**
	 * Every translation call, with the literal it ends on.
	 *
	 * @return list<array{name: string, line: int, domain: string}>
	 */
	private function translation_calls( string $file ): array {
		$calls = array();
		foreach ( $this->walk( $file ) as $item ) {
			if ( T_CONSTANT_ENCAPSED_STRING === $item['id'] && $item['last'] && in_array( $item['call'], self::GETTEXT, true ) ) {
				$calls[] = array(
					'name'   => $item['call'],
					'line'   => $item['line'],
					'domain' => $item['text'],
				);
			}
		}
		// A call whose last argument is not a literal would be missing here, so
		// count the calls separately and require one domain for each.
		$names = 0;
		$tokens = token_get_all( $this->source( $file ) );
		foreach ( $tokens as $i => $token ) {
			if ( is_array( $token ) && T_STRING === $token[0] && in_array( $token[1], self::GETTEXT, true ) && '(' === $this->next_significant( $tokens, $i ) ) {
				++$names;
			}
		}
		$this->assertSame( $names, count( $calls ), "every translation call in $file must end with a literal domain" );
		return $calls;
	}

	/**
	 * Tokens annotated with the innermost call they sit in, at its top level,
	 * and whether they are the last thing before its closing parenthesis.
	 *
	 * @return list<array{id: int, text: string, line: int, call: string, last: bool}>
	 */
	private function walk( string $file ): array {
		$tokens = token_get_all( $this->source( $file ) );
		$stack  = array(); // One entry per open parenthesis: the call's name, or '' for grouping.
		$out    = array();
		$line   = 1;

		foreach ( $tokens as $i => $token ) {
			if ( is_array( $token ) ) {
				$line = $token[2];
				if ( in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					continue;
				}
				$out[] = array(
					'id'    => $token[0],
					'text'  => $token[1],
					'line'  => $line,
					'call'  => end( $stack ) ?: '',
					'depth' => count( $stack ),
					'last'  => false,
					'index' => $i,
				);
				continue;
			}

			if ( '(' === $token ) {
				$name = '';
				for ( $j = $i - 1; $j >= 0; $j-- ) {
					if ( is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_WHITESPACE, T_COMMENT ), true ) ) {
						continue;
					}
					$name = is_array( $tokens[ $j ] ) && T_STRING === $tokens[ $j ][0] ? $tokens[ $j ][1] : '';
					break;
				}
				$stack[] = $name;
			} elseif ( ')' === $token ) {
				// The last significant token inside this call is its last argument.
				$depth = count( $stack );
				for ( $k = count( $out ) - 1; $k >= 0; $k-- ) {
					if ( $out[ $k ]['depth'] === $depth ) {
						$out[ $k ]['last'] = true;
						break;
					}
					if ( $out[ $k ]['depth'] < $depth ) {
						break;
					}
				}
				array_pop( $stack );
			}
			$out[] = array(
				'id'    => 0,
				'text'  => $token,
				'line'  => $line,
				'call'  => end( $stack ) ?: '',
				'depth' => count( $stack ),
				'last'  => false,
				'index' => $i,
			);
		}

		return $out;
	}

	/**
	 * @param array<int, mixed> $tokens Tokens.
	 */
	private function next_significant( array $tokens, int $i ): string {
		for ( $j = $i + 1, $n = count( $tokens ); $j < $n; $j++ ) {
			if ( is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_WHITESPACE, T_COMMENT ), true ) ) {
				continue;
			}
			return is_array( $tokens[ $j ] ) ? $tokens[ $j ][1] : $tokens[ $j ];
		}
		return '';
	}
}
