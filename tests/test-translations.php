<?php
/**
 * The plugin has no screens of its own: the only texts an administrator sees
 * are its name and description in the plugin list. They are written in
 * English in the plugin header and shipped with a Finnish translation, which
 * WordPress applies for a user whose language is Finnish.
 */

const TEXT_DOMAIN = 'circleone-login-logo';

function plugin_header( string $field ): string {
	preg_match( '/^ \* ' . preg_quote( $field, '/' ) . ':\s+(.+)$/m', file_get_contents( dirname( __DIR__ ) . '/' . TEXT_DOMAIN . '.php' ), $found );
	return trim( $found[1] ?? '' );
}

/**
 * The msgid => msgstr pairs of a .po file, for single-line entries.
 */
function po_entries( string $file ): array {
	$entries = array();
	preg_match_all( '/^msgid "(.+)"\nmsgstr "(.*)"$/m', file_get_contents( $file ), $matches, PREG_SET_ORDER );
	foreach ( $matches as $match ) {
		$entries[ stripcslashes( $match[1] ) ] = stripcslashes( $match[2] );
	}
	return $entries;
}

/**
 * The msgid => msgstr pairs of a compiled .mo file.
 */
function mo_entries( string $file ): array {
	$data   = file_get_contents( $file );
	$header = unpack( 'Vmagic/Vrevision/Vcount/Voriginals/Vtranslations', $data );
	$read   = static function ( int $table, int $index ) use ( $data ): string {
		$entry = unpack( 'Vlength/Voffset', $data, $table + 8 * $index );
		return substr( $data, $entry['offset'], $entry['length'] );
	};

	$entries = array();
	for ( $i = 0; $i < $header['count']; $i++ ) {
		$entries[ $read( $header['originals'], $i ) ] = $read( $header['translations'], $i );
	}
	unset( $entries[''] );
	return $entries;
}

test(
	'translations: the header tells WordPress where the translations are',
	function (): void {
		assert_same( TEXT_DOMAIN, plugin_header( 'Text Domain' ) );
		assert_same( '/languages', plugin_header( 'Domain Path' ) );
	}
);

test(
	'translations: a Finnish administrator sees the name and the description in Finnish',
	function (): void {
		$finnish = mo_entries( dirname( __DIR__ ) . '/languages/' . TEXT_DOMAIN . '-fi.mo' );

		assert_same( 'CircleOne Login Logo', plugin_header( 'Plugin Name' ) );
		assert_same( 'CircleOne Kirjautumislogo', $finnish[ plugin_header( 'Plugin Name' ) ] ?? '' );
		assert_contains( 'Tekee kirjautumissivusta tunnistettavan', $finnish[ plugin_header( 'Description' ) ] ?? '' );
	}
);

test(
	'translations: the compiled file and the template are in step with the .po file',
	function (): void {
		$po = po_entries( dirname( __DIR__ ) . '/languages/' . TEXT_DOMAIN . '-fi.po' );
		$mo = mo_entries( dirname( __DIR__ ) . '/languages/' . TEXT_DOMAIN . '-fi.mo' );
		ksort( $po );
		ksort( $mo );
		assert_same( $po, $mo );

		$template = file_get_contents( dirname( __DIR__ ) . '/languages/' . TEXT_DOMAIN . '.pot' );
		foreach ( array_keys( $po ) as $text ) {
			assert_contains( 'msgid "' . addcslashes( $text, '"\\' ) . '"', $template );
		}
	}
);

test(
	'translations: the plugin zip includes the translations',
	function (): void {
		assert_same( false, str_contains( file_get_contents( dirname( __DIR__ ) . '/.gitattributes' ), 'languages' ), 'languages/ is not left out of the zip:' );
		assert_same( true, is_file( dirname( __DIR__ ) . '/languages/' . TEXT_DOMAIN . '-fi.mo' ) );
	}
);
