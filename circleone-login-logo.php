<?php
/**
 * Plugin Name:       CircleOne Login Logo
 * Plugin URI:        https://github.com/CircleOneFI/circleone-login-logo
 * Description:       Makes the login page recognisable with the site's own logo: you always see which site you are signing in to. It makes the site easier to use and safer. Upload an image named login-logo to the media library, nothing else is needed.
 * Version:           2.3.1
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Author:            CircleOne
 * Author URI:        https://circleone.fi/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       circleone-login-logo
 * Domain Path:       /languages
 * Update URI:        https://github.com/CircleOneFI/circleone-login-logo
 *
 * Copyright (C) 2018-2026 CircleOne / Teemu Jönkkäri
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * @package CircleOne\LoginLogo
 */

namespace CircleOne\LoginLogo;

defined( 'ABSPATH' ) || exit;

/** Slug of the media library image that is used as the logo. */
const ATTACHMENT_SLUG = 'login-logo';

/** Width of the WordPress login box in CSS pixels. The logo is never wider. */
const MAX_WIDTH = 320;

/** Tallest the logo is allowed to be, so that a portrait image does not push the form down. */
const MAX_HEIGHT = 200;

/** Height for images whose size WordPress does not know, and the most a vector image is enlarged to. */
const DEFAULT_HEIGHT = 130;

/** GitHub repository whose releases the plugin updates from. */
const GITHUB_REPO = 'CircleOneFI/circleone-login-logo';

require_once __DIR__ . '/includes/class-github-updater.php';

/**
 * The attachment to show, or 0 when there is none.
 *
 * Only an image uploaded by an administrator counts. Authors can upload images
 * too, and the logo is shown to everyone who signs in, administrators included.
 */
function logo_attachment_id(): int {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'name'           => ATTACHMENT_SLUG,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	$attachment_id = (int) ( $ids[0] ?? 0 );
	if ( $attachment_id > 0 && ! user_can( (int) get_post_field( 'post_author', $attachment_id ), 'manage_options' ) ) {
		$attachment_id = 0;
	}

	/**
	 * Filters which attachment is used as the login logo.
	 *
	 * @param int $attachment_id The image named login-logo uploaded by an administrator, or 0 when there is none.
	 */
	return (int) apply_filters( 'circleone_login_logo_attachment_id', $attachment_id );
}

/**
 * Height in CSS pixels for an image of the given size. A bitmap is scaled down
 * to fit the login box and never enlarged. A vector image has no real pixel
 * size, so it is scaled, up or down, to fill the default logo area.
 */
function logo_height( int $width, int $height, bool $is_vector = false ): int {
	if ( $width < 1 || $height < 1 ) {
		return DEFAULT_HEIGHT;
	}

	$scale = $is_vector
		? min( MAX_WIDTH / $width, DEFAULT_HEIGHT / $height )
		: min( 1, MAX_WIDTH / $width, MAX_HEIGHT / $height );

	return max( 1, (int) round( $height * $scale ) );
}

/**
 * The CSS that puts the logo on the login page, or an empty string when there
 * is no logo to show.
 */
function logo_css(): string {
	$attachment_id = logo_attachment_id();
	$image         = $attachment_id > 0 ? wp_get_attachment_image_src( $attachment_id, 'full' ) : false;
	if ( ! is_array( $image ) ) {
		return '';
	}

	$url = esc_url_raw( (string) ( $image[0] ?? '' ) );

	/**
	 * Filters the height of the logo area in CSS pixels.
	 *
	 * @param int $height        Height calculated from the image's proportions.
	 * @param int $attachment_id The attachment that is shown.
	 */
	$height = (int) apply_filters(
		'circleone_login_logo_height',
		logo_height(
			(int) ( $image[1] ?? 0 ),
			(int) ( $image[2] ?? 0 ),
			'image/svg+xml' === get_post_mime_type( $attachment_id )
		),
		$attachment_id
	);

	if ( '' === $url || $height < 1 ) {
		return '';
	}

	return sprintf(
		'#login h1 a{background-image:url("%s");background-size:contain;background-position:center;background-repeat:no-repeat;width:100%%;height:%dpx;}',
		$url,
		$height
	);
}

/**
 * Adds the logo to the login page's own stylesheet.
 */
function enqueue_logo(): void {
	$css = logo_css();
	if ( '' !== $css ) {
		wp_add_inline_style( 'login', $css );
	}
}
add_action( 'login_enqueue_scripts', __NAMESPACE__ . '\\enqueue_logo' );

/**
 * The logo links to the site's front page instead of wordpress.org.
 */
function header_url(): string {
	return home_url( '/' );
}
add_filter( 'login_headerurl', __NAMESPACE__ . '\\header_url' );

/**
 * The logo's link text is the site name instead of "Powered by WordPress".
 */
function header_text(): string {
	return (string) get_bloginfo( 'name' );
}
add_filter( 'login_headertext', __NAMESPACE__ . '\\header_text' );

( new GitHub_Updater( __FILE__, GITHUB_REPO ) )->register();
