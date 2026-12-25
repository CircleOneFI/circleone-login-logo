<?php

use CircleOne\LoginLogo\GitHub_Updater;

const TEST_REPO        = 'CircleOneFI/circleone-login-logo';
const TEST_PLUGIN_BASE = 'circleone-login-logo/circleone-login-logo.php';
const TEST_PACKAGE     = 'https://github.com/CircleOneFI/circleone-login-logo/releases/download/v2.1.0/circleone-login-logo.zip';

/** A file of tests/fixtures/signature: bytes signed with ssh-keygen -Y sign and a throwaway key. */
function signature_fixture( string $name ): string {
	return (string) file_get_contents( __DIR__ . '/fixtures/signature/' . $name );
}

/** An updater that trusts the throwaway key of the fixtures instead of the maintainer's. */
function updater(): GitHub_Updater {
	return new GitHub_Updater( TEST_PLUGIN_FILE, TEST_REPO, array( signature_fixture( 'release.pub' ) ) );
}

/**
 * A response like the one GitHub gives for releases/latest.
 */
function release_response( array $release = array(), int $code = 200 ): array {
	$tag      = $release['tag_name'] ?? 'v2.1.0';
	$release += array(
		'tag_name'     => $tag,
		'body'         => 'Korjattu <logo>.',
		'published_at' => '2026-12-18T10:00:00Z',
		'assets'       => array(
			array(
				'name'                 => 'circleone-login-logo.zip',
				'browser_download_url' => 'https://github.com/' . TEST_REPO . '/releases/download/' . $tag . '/circleone-login-logo.zip',
			),
			array(
				'name'                 => 'circleone-login-logo.zip.sig',
				'browser_download_url' => 'https://github.com/' . TEST_REPO . '/releases/download/' . $tag . '/circleone-login-logo.zip.sig',
			),
		),
	);
	return array(
		'response' => array( 'code' => $code ),
		'body'     => json_encode( $release ),
	);
}

test(
	'updater: offers the latest release with the zip the release workflow built',
	function (): void {
		WP_Stub::$http = array( release_response() );

		$update = updater()->check( false, array(), TEST_PLUGIN_BASE );

		assert_same( '2.1.0', $update['version'] );
		assert_same( 'circleone-signed:' . TEST_PACKAGE, $update['package'], 'only this plugin\'s download filter can fetch it' );
		assert_same( 'circleone-login-logo', $update['slug'] );
		assert_same( 'https://github.com/CircleOneFI/circleone-login-logo', $update['url'] );
		assert_same( array( 'https://api.github.com/repos/CircleOneFI/circleone-login-logo/releases/latest' ), WP_Stub::$requests );
	}
);

/**
 * The plugin as it is installed on a site: its main file's path, with the
 * readme.txt of the zip beside it.
 */
function an_installed_plugin( string $readme ): string {
	$folder = sys_get_temp_dir() . '/circleone-login-logo-test-' . getmypid() . '/circleone-login-logo';
	if ( ! is_dir( $folder ) ) {
		mkdir( $folder, 0700, true );
		register_shutdown_function(
			static function () use ( $folder ): void {
				unlink( $folder . '/readme.txt' );
				rmdir( $folder );
				rmdir( dirname( $folder ) );
			}
		);
	}
	file_put_contents( $folder . '/readme.txt', $readme );
	return $folder . '/circleone-login-logo.php';
}

/** The headers WordPress has read from the main file and hands to the update check. */
const INSTALLED_HEADERS = array(
	'RequiresWP'  => '7.2',
	'RequiresPHP' => '8.4',
);

test(
	'updater: the offer says which WordPress and PHP the plugin needs and which WordPress it is tested with',
	function (): void {
		WP_Stub::$http = array( release_response() );
		$updater       = new GitHub_Updater( an_installed_plugin( "=== Plugin ===\nRequires at least: 7.2\nTested up to: 7.2\nStable tag: 1.0.0\n" ), TEST_REPO );

		$update = $updater->check( false, INSTALLED_HEADERS, TEST_PLUGIN_BASE );

		assert_same( '7.2', $update['requires'] );
		assert_same( '8.4', $update['requires_php'] );
		assert_same( '7.2', $update['tested'] );
	}
);

test(
	'updater: "Tested up to 7.2" covers the patch releases of 7.2 and nothing newer',
	function (): void {
		$plugin = an_installed_plugin( "=== Plugin ===\nTested up to: 7.2\n" );
		$tested = static function ( string $running ) use ( $plugin ): string {
			WP_Stub::$transients = array();
			WP_Stub::$http       = array( release_response() );
			WP_Stub::$wp_version = $running;
			return ( new GitHub_Updater( $plugin, TEST_REPO ) )->check( false, INSTALLED_HEADERS, TEST_PLUGIN_BASE )['tested'];
		};

		// WordPress compares the two numbers as they are, so 7.2 alone would count as untested on 7.2.1.
		assert_same( '7.2.1', $tested( '7.2.1' ) );
		assert_same( '7.2.1', $tested( '7.2.1-RC1' ) );
		assert_same( '7.2', $tested( '7.2' ) );
		assert_same( '7.2', $tested( '7.3' ) );
		assert_same( '7.2', $tested( '7.20' ) );
	}
);

test(
	'updater: an installed plugin without a readme.txt or version headers gets an offer without them',
	function (): void {
		WP_Stub::$http = array( release_response() );

		$update = updater()->check( false, array(), TEST_PLUGIN_BASE );

		assert_same( array( 'slug', 'version', 'url', 'package' ), array_keys( $update ) );
	}
);

test(
	'updater: the "View details" window says which WordPress the plugin is tested with',
	function (): void {
		WP_Stub::$http = array( release_response() );
		$updater       = new GitHub_Updater( an_installed_plugin( "=== Plugin ===\nTested up to: 7.2\n" ), TEST_REPO );

		$info = $updater->details( false, 'plugin_information', (object) array( 'slug' => 'circleone-login-logo' ) );

		assert_same( '7.2', $info->tested );
		assert_same( '7.2', $info->requires );
		assert_same( '8.4', $info->requires_php );
	}
);

test(
	'updater: leaves other plugins hosted on GitHub alone',
	function (): void {
		WP_Stub::$http = array( release_response() );

		assert_same( false, updater()->check( false, array(), 'other-plugin/other-plugin.php' ) );
		assert_same( array(), WP_Stub::$requests );
	}
);

test(
	'updater: asks GitHub once and then answers from the cache',
	function (): void {
		WP_Stub::$http = array( release_response() );

		updater()->check( false, array(), TEST_PLUGIN_BASE );
		$second = updater()->check( false, array(), TEST_PLUGIN_BASE );

		assert_same( '2.1.0', $second['version'] );
		assert_same( 1, count( WP_Stub::$requests ) );
	}
);

test(
	'updater: a failed request gives no update and is not repeated on the next check',
	function (): void {
		WP_Stub::$http = array( release_response( array(), 403 ), release_response() );

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
		assert_same( 1, count( WP_Stub::$requests ) );
	}
);

test(
	'updater: "Check again" asks GitHub again',
	function (): void {
		WP_Stub::$http = array( release_response(), release_response( array( 'tag_name' => 'v2.2.0' ) ) );

		updater()->check( false, array(), TEST_PLUGIN_BASE );
		updater()->forget();
		$update = updater()->check( false, array(), TEST_PLUGIN_BASE );

		assert_same( '2.2.0', $update['version'] );
	}
);

test(
	'updater: a connection error gives no update',
	function (): void {
		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'updater: a release without the plugin zip is ignored',
	function (): void {
		WP_Stub::$http = array(
			release_response(
				array(
					'assets' => array(
						array(
							'name'                 => 'notes.txt',
							'browser_download_url' => 'https://github.com/CircleOneFI/circleone-login-logo/releases/download/v2.1.0/notes.txt',
						),
					),
				)
			),
		);

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'updater: a zip that is not served from github.com is ignored',
	function (): void {
		WP_Stub::$http = array(
			release_response(
				array(
					'assets' => array(
						array(
							'name'                 => 'circleone-login-logo.zip',
							'browser_download_url' => 'https://example.test/circleone-login-logo.zip',
						),
					),
				)
			),
		);

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'updater: a zip from another repository on github.com is ignored',
	function (): void {
		WP_Stub::$http = array(
			release_response(
				array(
					'assets' => array(
						array(
							'name'                 => 'circleone-login-logo.zip',
							'browser_download_url' => 'https://github.com/someone-else/circleone-login-logo/releases/download/v2.1.0/circleone-login-logo.zip',
						),
					),
				)
			),
		);

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'updater: a zip from another release than the latest is ignored',
	function (): void {
		WP_Stub::$http = array(
			release_response(
				array(
					'tag_name' => 'v2.2.0',
					'assets'   => array(
						array(
							'name'                 => 'circleone-login-logo.zip',
							'browser_download_url' => TEST_PACKAGE,
						),
					),
				)
			),
		);

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'updater: the owner and repository names are compared without regard to case',
	function (): void {
		$package       = 'https://github.com/circleonefi/circleone-login-logo/releases/download/v2.1.0/circleone-login-logo.zip';
		WP_Stub::$http = array(
			release_response(
				array(
					'assets' => array(
						array(
							'name'                 => 'circleone-login-logo.zip',
							'browser_download_url' => $package,
						),
						array(
							'name'                 => 'circleone-login-logo.zip.sig',
							'browser_download_url' => $package . '.sig',
						),
					),
				)
			),
		);

		assert_same( 'circleone-signed:' . $package, updater()->check( false, array(), TEST_PLUGIN_BASE )['package'] );
	}
);

test(
	'updater: a release without the maintainer\'s signature, or with one from another release, is not offered',
	function (): void {
		$zip = array(
			'name'                 => 'circleone-login-logo.zip',
			'browser_download_url' => TEST_PACKAGE,
		);
		foreach ( array(
			'no signature'                    => array( $zip ),
			'signature of another release'    => array(
				$zip,
				array(
					'name'                 => 'circleone-login-logo.zip.sig',
					'browser_download_url' => 'https://github.com/CircleOneFI/circleone-login-logo/releases/download/v2.0.0/circleone-login-logo.zip.sig',
				),
			),
			'signature of another repository' => array(
				$zip,
				array(
					'name'                 => 'circleone-login-logo.zip.sig',
					'browser_download_url' => 'https://github.com/someone-else/circleone-login-logo/releases/download/v2.1.0/circleone-login-logo.zip.sig',
				),
			),
		) as $what => $assets ) {
			WP_Stub::$transients = array();
			WP_Stub::$http       = array( release_response( array( 'assets' => $assets ) ) );
			assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ), $what );
		}
	}
);

test(
	'updater: a tag that is not a version number is ignored',
	function (): void {
		WP_Stub::$http = array( release_response( array( 'tag_name' => 'nightly' ) ) );

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'updater: a body that is not JSON is ignored',
	function (): void {
		WP_Stub::$http = array(
			array(
				'response' => array( 'code' => 200 ),
				'body'     => '<html>',
			),
		);

		assert_same( false, updater()->check( false, array(), TEST_PLUGIN_BASE ) );
	}
);

test(
	'details: the "View details" window gets the release and its notes as escaped text',
	function (): void {
		WP_Stub::$http = array( release_response() );

		$info = updater()->details( false, 'plugin_information', (object) array( 'slug' => 'circleone-login-logo' ) );

		assert_same( 'CircleOne Login Logo', $info->name );
		assert_same( '2.1.0', $info->version );
		assert_same( 'circleone-signed:' . TEST_PACKAGE, $info->download_link );
		assert_same( '8.4', $info->requires_php );
		assert_same( '<p>Korjattu &lt;logo&gt;.</p>', $info->sections['changelog'] );
		assert_same( '<p>Logo &lt;kirjautumissivulle&gt;.</p>', $info->sections['description'] );
	}
);

test(
	'details: other plugins and other questions are passed through',
	function (): void {
		WP_Stub::$http = array( release_response() );

		assert_same( false, updater()->details( false, 'plugin_information', (object) array( 'slug' => 'akismet' ) ) );
		assert_same( false, updater()->details( false, 'query_plugins', (object) array( 'slug' => 'circleone-login-logo' ) ) );
		assert_same( array(), WP_Stub::$requests );
	}
);

test(
	'updater: registers for update checks, the details window and "Check again"',
	function (): void {
		$hooks = array_keys( WP_Stub::$hooks );
		assert_same( true, in_array( 'update_plugins_github.com', $hooks, true ) );
		assert_same( true, in_array( 'plugins_api', $hooks, true ) );
		assert_same( true, in_array( 'delete_site_transient_update_plugins', $hooks, true ) );
		assert_same( true, in_array( 'upgrader_pre_download', $hooks, true ) );
	}
);

test(
	'signature: one ssh-keygen made with the release key over these bytes for this release is valid',
	function (): void {
		$file = __DIR__ . '/fixtures/signature/payload.bin';
		$keys = array( signature_fixture( 'release.pub' ) );

		assert_same( true, GitHub_Updater::verify_signature( $file, signature_fixture( 'release.sig' ), $keys, 'v2.1.0' ) );
		assert_same( false, GitHub_Updater::verify_signature( $file, signature_fixture( 'release.sig' ), $keys, 'v2.2.0' ), 'the zip of v2.1.0 attached to another release' );
		assert_same( false, GitHub_Updater::verify_signature( $file, signature_fixture( 'other-release.sig' ), $keys, 'v2.1.0' ), 'signed for another release' );
		assert_same( false, GitHub_Updater::verify_signature( $file, signature_fixture( 'other-plugin.sig' ), $keys, 'v2.1.0' ), 'signed for another plugin with the same key' );
		assert_same( false, GitHub_Updater::verify_signature( $file, signature_fixture( 'other-key.sig' ), $keys, 'v2.1.0' ), 'another key' );
		assert_same( false, GitHub_Updater::verify_signature( $file, signature_fixture( 'wrong-namespace.sig' ), $keys, 'v2.1.0' ), 'signed for another purpose' );
		assert_same( false, GitHub_Updater::verify_signature( $file, '', $keys, 'v2.1.0' ), 'no signature' );
		assert_same( false, GitHub_Updater::verify_signature( $file, "-----BEGIN SSH SIGNATURE-----\nU1NIU0lH\n-----END SSH SIGNATURE-----", $keys, 'v2.1.0' ), 'a broken signature' );
		assert_same( false, GitHub_Updater::verify_signature( $file, signature_fixture( 'release.sig' ), array(), 'v2.1.0' ), 'no trusted key' );

		$changed = tempnam( sys_get_temp_dir(), 'circleone' );
		file_put_contents( $changed, file_get_contents( $file ) . 'x' );
		assert_same( false, GitHub_Updater::verify_signature( $changed, signature_fixture( 'release.sig' ), $keys, 'v2.1.0' ), 'changed bytes' );
		unlink( $changed );
	}
);

/** The armored signature of a fixture with its decoded bytes changed by $change. */
function changed_signature( string $name, callable $change ): string {
	$blob = base64_decode( (string) preg_replace( '/-----(BEGIN|END) SSH SIGNATURE-----|\s+/', '', signature_fixture( $name ) ), true );
	return "-----BEGIN SSH SIGNATURE-----\n" . chunk_split( base64_encode( $change( $blob ) ), 70, "\n" ) . "-----END SSH SIGNATURE-----\n";
}

test(
	'signature: a signature with extra bytes or an unknown hash algorithm is refused',
	function (): void {
		$file = __DIR__ . '/fixtures/signature/payload.bin';
		$keys = array( signature_fixture( 'release.pub' ) );

		assert_same( true, GitHub_Updater::verify_signature( $file, changed_signature( 'release.sig', static fn( string $blob ): string => $blob ), $keys, 'v2.1.0' ), 'unchanged' );
		assert_same( false, GitHub_Updater::verify_signature( $file, changed_signature( 'release.sig', static fn( string $blob ): string => $blob . "\0\0\0\0" ), $keys, 'v2.1.0' ), 'extra bytes' );
		assert_same( false, GitHub_Updater::verify_signature( $file, changed_signature( 'release.sig', static fn( string $blob ): string => str_replace( "\0\0\0\x06sha512", "\0\0\0\x06nohash", $blob ) ), $keys, 'v2.1.0' ), 'unknown algorithm' );
	}
);

test(
	'signature: without sodium nothing is accepted',
	function (): void {
		$check = 'define( "ABSPATH", "/" ); require $argv[1]; exit( CircleOne\LoginLogo\GitHub_Updater::verify_signature( $argv[2], (string) file_get_contents( $argv[3] ), array( (string) file_get_contents( $argv[4] ) ), "v2.1.0" ) ? 0 : 1 );';
		$run   = static function ( string $ini ) use ( $check ): int {
			$command = escapeshellarg( PHP_BINARY ) . ' ' . $ini . ' -r ' . escapeshellarg( $check );
			foreach ( array( dirname( __DIR__ ) . '/includes/class-github-updater.php', __DIR__ . '/fixtures/signature/payload.bin', __DIR__ . '/fixtures/signature/release.sig', __DIR__ . '/fixtures/signature/release.pub' ) as $arg ) {
				$command .= ' ' . escapeshellarg( $arg );
			}
			exec( $command, $output, $code );
			return $code;
		};

		assert_same( 0, $run( '' ), 'with sodium' );
		assert_same( 1, $run( '-d disable_functions=sodium_crypto_sign_verify_detached' ), 'without sodium' );
	}
);

test(
	'signature: the plugin trusts at least one Ed25519 release key',
	function (): void {
		assert_same( true, count( GitHub_Updater::RELEASE_KEYS ) > 0 );
		foreach ( GitHub_Updater::RELEASE_KEYS as $key ) {
			$blob = base64_decode( explode( ' ', $key )[1] ?? '', true );
			assert_same( true, str_starts_with( $key, 'ssh-ed25519 ' ) && is_string( $blob ) && 51 === strlen( $blob ) && str_starts_with( $blob, "\0\0\0\x0bssh-ed25519\0\0\0\x20" ), $key );
		}
	}
);

/**
 * WordPress downloads the package of an update through upgrader_pre_download
 * first. The package's address serves the fixture bytes, and <package>.sig
 * the given signature (or a 404 when it is null).
 */
function update_download( string $package, ?string $signature = null, array $hook_extra = array() ): mixed {
	WP_Stub::$downloads = array( (string) preg_replace( '#^circleone-signed:#', '', $package ) => signature_fixture( 'payload.bin' ) );
	WP_Stub::$http      = array(
		null === $signature
			? array(
				'response' => array( 'code' => 404 ),
				'body'     => 'Not Found',
			)
			: array(
				'response' => array( 'code' => 200 ),
				'body'     => $signature,
			),
	);
	return updater()->verify_download( false, $package, null, $hook_extra );
}

/** Temporary files download_url() has left behind. */
function downloaded_files(): array {
	$files = glob( sys_get_temp_dir() . '/circleone-download-*' );
	return false === $files ? array() : $files;
}

test(
	'signature: an update is installed when its zip carries the maintainer\'s signature for its release',
	function (): void {
		// The offered package, and a plain address from an offer cached before the prefix.
		foreach ( array( 'circleone-signed:' . TEST_PACKAGE, TEST_PACKAGE ) as $package ) {
			WP_Stub::$requests = array();
			$file              = update_download( $package, signature_fixture( 'release.sig' ) );

			assert_same( true, is_string( $file ) && signature_fixture( 'payload.bin' ) === file_get_contents( $file ), 'the downloaded zip is installed: ' . $package );
			assert_same( array( TEST_PACKAGE . '.sig' ), WP_Stub::$requests );
			unlink( $file );
		}
	}
);

test(
	'signature: an update without a valid signature is refused and its download deleted',
	function (): void {
		$before = downloaded_files();
		foreach ( array( 'other-key.sig', 'other-release.sig', 'other-plugin.sig', 'wrong-namespace.sig', null ) as $sig ) {
			$result = update_download( TEST_PACKAGE, null === $sig ? null : signature_fixture( $sig ) );
			assert_same( 'circleone_package_signature', is_wp_error( $result ) ? $result->get_error_code() : $result, (string) $sig );
			assert_same( $before, downloaded_files(), 'the refused zip is deleted' );
		}
	}
);

test(
	'signature: the signed zip of one release attached to another is refused',
	function (): void {
		$before = downloaded_files();
		$result = update_download( 'https://github.com/CircleOneFI/circleone-login-logo/releases/download/v2.2.0/circleone-login-logo.zip', signature_fixture( 'release.sig' ) );

		assert_same( 'circleone_package_signature', is_wp_error( $result ) ? $result->get_error_code() : $result );
		assert_same( $before, downloaded_files() );
	}
);

test(
	'signature: a package of this plugin from anywhere but its releases is refused without downloading it',
	function (): void {
		foreach ( array(
			'https://example.test/circleone-login-logo.zip',
			'https://github.com/someone-else/circleone-login-logo/releases/download/v2.1.0/circleone-login-logo.zip',
			'https://github.com/CircleOneFI/circleone-login-logo/archive/refs/tags/v2.1.0.zip',
		) as $package ) {
			WP_Stub::$requests = array();
			$result            = update_download( $package, signature_fixture( 'release.sig' ), array( 'plugin' => TEST_PLUGIN_BASE ) );
			assert_same( 'circleone_package_signature', is_wp_error( $result ) ? $result->get_error_code() : $result, $package );
			assert_same( array(), WP_Stub::$requests, 'is not even downloaded' );
		}
	}
);

test(
	'signature: any other file of this repository\'s releases is refused, whichever plugin asks',
	function (): void {
		foreach ( array(
			'https://github.com/CircleOneFI/circleone-login-logo/releases/download/v2.1.0/other.zip',
			'https://github.com/circleonefi/circleone-login-logo/releases/download/v2.1.0/circleone-login-logo.zip.sig',
		) as $package ) {
			$result = update_download( $package, signature_fixture( 'release.sig' ), array( 'plugin' => 'other-plugin/other-plugin.php' ) );
			assert_same( 'circleone_package_signature', is_wp_error( $result ) ? $result->get_error_code() : $result, $package );
		}
	}
);

test(
	'signature: the packages of other plugins are left to WordPress',
	function (): void {
		assert_same( false, update_download( 'https://downloads.wordpress.org/plugin/akismet.zip', null, array( 'plugin' => 'akismet/akismet.php' ) ) );
		assert_same( array(), WP_Stub::$requests );
		assert_same( 'earlier', updater()->verify_download( 'earlier', TEST_PACKAGE, null, array( 'plugin' => TEST_PLUGIN_BASE ) ), 'an earlier filter\'s answer' );
	}
);

test(
	'signature: without this plugin\'s download filter WordPress cannot fetch the offered package',
	function (): void {
		WP_Stub::$http = array( release_response() );
		$package       = updater()->check( false, array(), TEST_PLUGIN_BASE )['package'];

		// A deactivated plugin, a site of a network where it is not network active, wp --skip-plugins:
		// WordPress then downloads the package itself, and download_url() takes only web addresses.
		WP_Stub::$downloads = array( TEST_PACKAGE => signature_fixture( 'payload.bin' ) );
		assert_same( true, is_wp_error( download_url( $package ) ) );
		assert_same( false, file_exists( $package ), 'nor is it a local file' );
	}
);
