=== CircleOne Login Logo ===
Contributors: teemujonkkari
Tags: login, logo, branding
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 2.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Brands the login page with your own logo, so you always know which site you are signing in to.

== Description ==

A login page that carries the site's own logo is easy to recognise: you always know which site you are signing in to. That makes the page easier to use and safer, because credentials do not end up on the wrong site by mistake.

The plugin has no settings. It looks for a media library image whose slug is `login-logo`, uploaded by an administrator, and shows it on the login page in place of the WordPress logo. The logo links to the site's front page.

The height of the logo follows the image's own proportions: a bitmap image is scaled down to fit the login box (320 pixels wide, at most 200 pixels high) and is never enlarged. An SVG image is scaled, up or down, to fill an area of 320 by 130 pixels. Images whose size WordPress does not know get a height of 130 pixels.

== Hooks ==

Two filters adjust the result. Add them to the theme's `functions.php`.

`circleone_login_logo_attachment_id` picks the image. It receives the attachment id of the `login-logo` image uploaded by an administrator, or 0 when there is none, and returns the attachment id to show. Returning 0 keeps the WordPress logo. This example uses the logo set in the theme customizer when there is no `login-logo` image:

`add_filter( 'circleone_login_logo_attachment_id', fn ( int $attachment_id ): int => $attachment_id ?: (int) get_theme_mod( 'custom_logo' ) );`

`circleone_login_logo_height` changes the height. It receives the calculated height in pixels and the attachment id of the image, and returns the height in pixels:

`add_filter( 'circleone_login_logo_height', fn (): int => 90 );`

== Installation ==

1. Download `circleone-login-logo.zip` from the latest release at https://github.com/CircleOneFI/circleone-login-logo/releases and install it in Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. As an administrator, upload your logo to the media library with the file name `login-logo`, for example `login-logo.png`.

Updates come from the GitHub releases and show up on the WordPress Updates page like any other plugin update.

== Changelog ==

= 2.3.1 =
* An update is offered with a "circleone-signed:" address that only this plugin's own signature check can download. If the plugin is not loaded when the update is installed (deactivated, not network active on a site of a network, wp --skip-plugins), the update fails instead of being installed unchecked.

= 2.3.0 =
* Updates are installed only when their zip carries the maintainer's signature for that release, checked over the downloaded file before WordPress installs it. A release without a signature is not offered, and the zip of an older release attached to a newer one is refused.

= 2.2.1 =
* WordPress's Updates page and the "View details" window now show which WordPress and PHP the plugin requires and which WordPress it is tested with.

= 2.2.0 =
* Only an image uploaded by an administrator is used as the logo. Authors can upload images too, but the logo is shown to everyone who signs in. If an editor or another user who is not an administrator uploaded the current login-logo image, the WordPress logo comes back after this update: delete the image and upload it again as an administrator.
* Updates are only installed from the plugin zip of this repository's release for the version offered, not from any address on github.com.

= 2.1.1 =
* Shorter readme: the note about the language menu of the login page is removed, because it is not this plugin's subject. No changes to how the plugin works.

= 2.1.0 =
* The plugin's name and description are written in English and shipped with a Finnish translation. A user whose language is Finnish still sees "CircleOne Kirjautumislogo" and the Finnish description in the plugin list. Others see "CircleOne Login Logo" and an English description.
* The README is in English.

= 2.0.2 =
* New plugin description. The filters are documented in the readme, not in the description.

= 2.0.1 =
* The plugin is now shown as CircleOne Kirjautumislogo.
* The plugin description and the readme document the two filters with examples.

= 2.0.0 =
* The logo height is calculated from the image's proportions, so it no longer needs adjusting by hand. The `circleone_login_logo_height` filter overrides it.
* New `circleone_login_logo_attachment_id` filter for using another image.
* No PHP warning when there is no login-logo image.
* Updates from GitHub releases.
* Requires PHP 8.4 and WordPress 7.2.
* License changed from MIT to GPL-2.0-or-later.

= 1.0 =
* First version.
