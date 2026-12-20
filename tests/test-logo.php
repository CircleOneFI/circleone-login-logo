<?php

use function CircleOne\LoginLogo\enqueue_logo;
use function CircleOne\LoginLogo\header_text;
use function CircleOne\LoginLogo\header_url;
use function CircleOne\LoginLogo\logo_css;
use function CircleOne\LoginLogo\logo_height;

test(
	'height: a wide logo is scaled down to the width of the login box',
	function (): void {
		assert_same( 100, logo_height( 640, 200 ) );
	}
);

test(
	'height: a logo that already fits keeps its own size',
	function (): void {
		assert_same( 60, logo_height( 150, 60 ) );
	}
);

test(
	'height: a tall logo stops at the maximum height',
	function (): void {
		assert_same( 200, logo_height( 400, 1000 ) );
		assert_same( 200, logo_height( 2000, 2000 ) );
	}
);

test(
	'height: an image without known dimensions gets the default height',
	function (): void {
		assert_same( 130, logo_height( 0, 0 ) );
		assert_same( 130, logo_height( 300, 0 ) );
	}
);

test(
	'height: a very flat logo is still at least one pixel high',
	function (): void {
		assert_same( 1, logo_height( 5000, 1 ) );
	}
);

test(
	'height: a vector image is enlarged to fill the default logo area',
	function (): void {
		assert_same( 130, logo_height( 80, 54, true ) );
		assert_same( 64, logo_height( 300, 60, true ) );
		assert_same( 130, logo_height( 0, 0, true ) );
	}
);

test(
	'logo: a small SVG is shown at the default height, not at its nominal size',
	function (): void {
		WP_Stub::$posts      = array( 12 );
		WP_Stub::$images     = array( 12 => array( 'https://example.test/login-logo.svg', 80, 54 ) );
		WP_Stub::$mime_types = array( 12 => 'image/svg+xml' );

		assert_contains( 'height:130px', logo_css() );
	}
);

test(
	'logo: looks for an image whose slug is login-logo',
	function (): void {
		logo_css();
		$query = WP_Stub::$queries[0];
		assert_same( 'attachment', $query['post_type'] );
		assert_same( 'login-logo', $query['name'] );
		assert_same( 'image', $query['post_mime_type'] );
	}
);

test(
	'logo: nothing is printed when the image does not exist',
	function (): void {
		assert_same( '', logo_css() );
		enqueue_logo();
		assert_same( array(), WP_Stub::$inline );
	}
);

test(
	'logo: nothing is printed when the attachment has no image file',
	function (): void {
		WP_Stub::$posts = array( 12 );
		assert_same( '', logo_css() );
	}
);

test(
	'logo: an image uploaded by a user who is not an administrator is not shown',
	function (): void {
		WP_Stub::$posts   = array( 12 );
		WP_Stub::$images  = array( 12 => array( 'https://example.test/wp-content/uploads/login-logo.png', 640, 200 ) );
		WP_Stub::$authors = array( 12 => 5 );

		assert_same( '', logo_css() );
	}
);

test(
	'logo: the attachment filter gets 0 for an image not uploaded by an administrator',
	function (): void {
		WP_Stub::$posts   = array( 12 );
		WP_Stub::$authors = array( 12 => 5 );
		$seen             = null;
		add_filter(
			'circleone_login_logo_attachment_id',
			function ( int $attachment_id ) use ( &$seen ): int {
				$seen = $attachment_id;
				return $attachment_id;
			}
		);

		logo_css();
		assert_same( 0, $seen );
	}
);

test(
	'logo: an image uploaded by another administrator is shown',
	function (): void {
		WP_Stub::$posts   = array( 12 );
		WP_Stub::$images  = array( 12 => array( 'https://example.test/wp-content/uploads/login-logo.png', 640, 200 ) );
		WP_Stub::$authors = array( 12 => 7 );
		WP_Stub::$admins  = array( 1, 7 );

		assert_contains( 'login-logo.png', logo_css() );
	}
);

test(
	'logo: the image is set as the login page logo with a height from its proportions',
	function (): void {
		WP_Stub::$posts  = array( 12 );
		WP_Stub::$images = array( 12 => array( 'https://example.test/wp-content/uploads/login-logo.png', 640, 200 ) );

		enqueue_logo();

		$css = WP_Stub::$inline['login'][0];
		assert_contains( 'background-image:url("https://example.test/wp-content/uploads/login-logo.png")', $css );
		assert_contains( 'height:100px', $css );
		assert_contains( 'background-size:contain', $css );
	}
);

test(
	'logo: the height filter overrides the calculated height and gets the attachment id',
	function (): void {
		WP_Stub::$posts  = array( 12 );
		WP_Stub::$images = array( 12 => array( 'https://example.test/logo.png', 640, 200 ) );
		$seen            = array();
		add_filter(
			'circleone_login_logo_height',
			function ( int $height, int $attachment_id ) use ( &$seen ): int {
				$seen = array( $height, $attachment_id );
				return 84;
			},
			10,
			2
		);

		assert_contains( 'height:84px', logo_css() );
		assert_same( array( 100, 12 ), $seen );
	}
);

test(
	'logo: the attachment filter can point to another image, such as the theme logo',
	function (): void {
		WP_Stub::$images = array( 77 => array( 'https://example.test/theme-logo.svg', 0, 0 ) );
		add_filter( 'circleone_login_logo_attachment_id', fn(): int => 77 );

		$css = logo_css();
		assert_contains( 'theme-logo.svg', $css );
		assert_contains( 'height:130px', $css );
	}
);

test(
	'login page: the logo links to the front page and is labelled with the site name',
	function (): void {
		assert_same( 'https://example.test/', header_url() );
		assert_same( 'Esimerkkikunta', header_text() );
		assert_same( true, WP_Stub::has_hook( 'login_headerurl', 'CircleOne\LoginLogo\header_url' ) );
		assert_same( true, WP_Stub::has_hook( 'login_headertext', 'CircleOne\LoginLogo\header_text' ) );
		assert_same( true, WP_Stub::has_hook( 'login_enqueue_scripts', 'CircleOne\LoginLogo\enqueue_logo' ) );
	}
);
