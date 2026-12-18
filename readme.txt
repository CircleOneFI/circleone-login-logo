=== CircleOne Login Logo ===
Contributors: teemujonkkari
Tags: login, logo, branding
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows your own logo on the WordPress login page. Upload an image named login-logo to the media library and that is it.

== Description ==

The plugin has no settings. It looks for a media library image whose slug is `login-logo` and shows it on the login page in place of the WordPress logo. The logo links to the site's front page.

The height of the logo follows the image's own proportions: a bitmap image is scaled down to fit the login box (320 pixels wide, at most 200 pixels high) and is never enlarged. An SVG image is scaled, up or down, to fill an area of 320 by 130 pixels. Images whose size WordPress does not know get a height of 130 pixels.

Two filters adjust the result:

* `circleone_login_logo_height` changes the height in pixels.
* `circleone_login_logo_attachment_id` picks another image, for example the theme's logo.

== Installation ==

1. Download `circleone-login-logo.zip` from the latest release at https://github.com/CircleOneFI/circleone-login-logo/releases and install it in Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Upload your logo to the media library with the file name `login-logo`, for example `login-logo.png`.

Updates come from the GitHub releases and show up on the WordPress Updates page like any other plugin update.

== Changelog ==

= 2.0.0 =
* Renamed from Really Simple Login Logo (rs-login-logo) to CircleOne Login Logo. Deactivate the old plugin when you install this one.
* The logo height is calculated from the image's proportions, so it no longer needs adjusting by hand. The `circleone_login_logo_height` filter overrides it.
* New `circleone_login_logo_attachment_id` filter for using another image.
* No PHP warning when there is no login-logo image.
* Updates from GitHub releases.
* Requires PHP 8.4 and WordPress 6.2. Tested up to WordPress 7.2.
* License changed from MIT to GPL-2.0-or-later.

= 1.0 =
* First version.
