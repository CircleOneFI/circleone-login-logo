<?php
/**
 * Stand-ins for the WordPress functions the plugin calls, so the tests run
 * with plain PHP. Each test sets what WordPress "knows" through WP_Stub.
 */

define( 'ABSPATH', __DIR__ . '/' );

/** Where the tests pretend the plugin is installed. */
const TEST_PLUGIN_FILE = '/var/www/wp-content/plugins/circleone-login-logo/circleone-login-logo.php';

final class WP_Stub {
	/** @var array<string, list<array{0: callable, 1: int}>> */
	public static array $hooks = array();
	/** Attachment ids that get_posts() finds. */
	public static array $posts = array();
	/** Arguments of the get_posts() calls. */
	public static array $queries = array();
	/** Attachment id => array( url, width, height ). */
	public static array $images = array();
	/** Attachment id => MIME type, for those that are not PNG. */
	public static array $mime_types = array();
	/** Attachment id => id of the user who uploaded it, for those not uploaded by user 1. */
	public static array $authors = array();
	/** Ids of the users who can manage options. User 1 is the administrator. */
	public static array $admins = array( 1 );
	/** Style handle => list of inline CSS. */
	public static array $inline     = array();
	public static array $transients = array();
	/** Responses wp_remote_get() returns, in order. */
	public static array $http = array();
	/** Addresses wp_remote_get() was asked for. */
	public static array $requests = array();
	/** Address => body that download_url() saves in a temporary file. */
	public static array $downloads = array();
	/** The WordPress the site runs. */
	public static string $wp_version = '7.2';

	/**
	 * Clears everything a test may have set. Hooks the plugin registered when
	 * it was loaded stay; the plugin's own filters, which only tests add, go.
	 */
	public static function reset(): void {
		self::$posts      = array();
		self::$queries    = array();
		self::$images     = array();
		self::$mime_types = array();
		self::$authors    = array();
		self::$admins     = array( 1 );
		self::$inline     = array();
		self::$transients = array();
		self::$http       = array();
		self::$requests   = array();
		self::$downloads  = array();
		self::$wp_version = '7.2';
		foreach ( array_keys( self::$hooks ) as $hook ) {
			if ( str_starts_with( $hook, 'circleone_' ) ) {
				unset( self::$hooks[ $hook ] );
			}
		}
	}

	public static function has_hook( string $hook, string $callback ): bool {
		foreach ( self::$hooks[ $hook ] ?? array() as $entry ) {
			if ( $callback === $entry[0] ) {
				return true;
			}
		}
		return false;
	}
}

class WP_Error {
	public function __construct( public string $code = '', public string $message = '' ) {}

	public function get_error_code(): string {
		return $this->code;
	}
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function is_wp_error( mixed $thing ): bool {
	return $thing instanceof WP_Error;
}

function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	WP_Stub::$hooks[ $hook ][] = array( $callback, $accepted_args );
	return true;
}

function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	return add_filter( $hook, $callback, $priority, $accepted_args );
}

function apply_filters( string $hook, mixed $value, mixed ...$args ): mixed {
	foreach ( WP_Stub::$hooks[ $hook ] ?? array() as $entry ) {
		$value = $entry[0]( ...array_slice( array( $value, ...$args ), 0, $entry[1] ) );
	}
	return $value;
}

function get_posts( array $args ): array {
	WP_Stub::$queries[] = $args;
	return WP_Stub::$posts;
}

function wp_get_attachment_image_src( int $attachment_id, string $size = 'thumbnail' ): array|false {
	return WP_Stub::$images[ $attachment_id ] ?? false;
}

function get_post_mime_type( int $post_id ): string|false {
	return WP_Stub::$mime_types[ $post_id ] ?? 'image/png';
}

function get_post_field( string $field, int $post_id ): string {
	return 'post_author' === $field ? (string) ( WP_Stub::$authors[ $post_id ] ?? 1 ) : '';
}

function user_can( int $user_id, string $capability ): bool {
	return 'manage_options' === $capability && in_array( $user_id, WP_Stub::$admins, true );
}

function esc_url_raw( string $url ): string {
	return $url;
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function wpautop( string $text ): string {
	return '<p>' . $text . '</p>';
}

function wp_add_inline_style( string $handle, string $css ): bool {
	WP_Stub::$inline[ $handle ][] = $css;
	return true;
}

function home_url( string $path = '' ): string {
	return 'https://example.test' . $path;
}

function get_bloginfo( string $show = '' ): string {
	if ( 'version' === $show ) {
		return WP_Stub::$wp_version;
	}
	return 'name' === $show ? 'Esimerkkikunta' : '';
}

function plugin_basename( string $file ): string {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

/**
 * Reads header fields from the top of a file, as WordPress does.
 */
function get_file_data( string $file, array $headers ): array {
	$top  = (string) file_get_contents( $file, false, null, 0, 8192 );
	$data = array();
	foreach ( $headers as $key => $header ) {
		$found        = preg_match( '/^[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':(.*)$/mi', $top, $match );
		$data[ $key ] = $found ? trim( $match[1] ) : '';
	}
	return $data;
}

function get_plugin_data( string $file, bool $markup = true, bool $translate = true ): array {
	return array(
		'Name'        => 'CircleOne Login Logo',
		'Author'      => 'CircleOne',
		'Description' => 'Logo <kirjautumissivulle>.',
		'RequiresWP'  => '7.2',
		'RequiresPHP' => '8.4',
	);
}

function get_site_transient( string $key ): mixed {
	return WP_Stub::$transients[ $key ] ?? false;
}

function set_site_transient( string $key, mixed $value, int $expiration = 0 ): bool {
	WP_Stub::$transients[ $key ] = $value;
	return true;
}

function delete_site_transient( string $key ): bool {
	unset( WP_Stub::$transients[ $key ] );
	return true;
}

function wp_remote_get( string $url, array $args = array() ): array|WP_Error {
	WP_Stub::$requests[] = $url;
	return array_shift( WP_Stub::$http ) ?? new WP_Error( 'http_request_failed' );
}

/**
 * Like WordPress: the body of the address in a temporary file, or a WP_Error.
 * The files are named circleone-download-*, so a test can see none is left.
 */
function download_url( string $url, int $timeout = 300 ): string|WP_Error {
	if ( 1 !== preg_match( '#^https?://#i', $url ) ) {
		return new WP_Error( 'http_request_failed', 'A valid URL was not provided.' ); // As wp_safe_remote_get().
	}
	if ( ! isset( WP_Stub::$downloads[ $url ] ) ) {
		return new WP_Error( 'http_404', 'Not Found' );
	}
	$file = sys_get_temp_dir() . '/circleone-download-' . bin2hex( random_bytes( 6 ) ) . '.tmp';
	file_put_contents( $file, WP_Stub::$downloads[ $url ] );
	return $file;
}

function wp_delete_file( string $file ): void {
	if ( is_file( $file ) ) {
		unlink( $file );
	}
}

function wp_remote_retrieve_response_code( array|WP_Error $response ): int|string {
	return is_array( $response ) ? ( $response['response']['code'] ?? '' ) : '';
}

function wp_remote_retrieve_body( array|WP_Error $response ): string {
	return is_array( $response ) ? ( $response['body'] ?? '' ) : '';
}

require dirname( __DIR__ ) . '/circleone-login-logo.php';
