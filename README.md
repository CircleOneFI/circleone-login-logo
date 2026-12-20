# CircleOne Login Logo

A WordPress plugin that makes the login page recognisable: the site's own logo is shown in place of the WordPress logo, so you always see which site you are signing in to. It makes the site easier to use and safer, because credentials do not end up on the wrong site by mistake.

The plugin has no settings: the logo is the media library image whose name is `login-logo`.

## Usage

1. Download `circleone-login-logo.zip` from the [latest release](https://github.com/CircleOneFI/circleone-login-logo/releases/latest) and install it under Plugins > Add Plugin > Upload Plugin.
2. Activate the plugin.
3. Upload the logo to the media library with the file name `login-logo`, for example `login-logo.png`.

The logo links to the front page of the site, and the text of the link is the name of the site. If there is no `login-logo` image, the login page shows the WordPress logo.

The image is found by its slug. If you upload a new image with the same file name, WordPress gives it the slug `login-logo-2`, and the plugin keeps using the old image. So delete the old image before you upload a new one.

| Requirement | Version |
|---|---|
| WordPress | 7.2 or newer |
| PHP | 8.4 or newer |

## Logo size

The plugin calculates the height of the logo from the proportions of the image, so the height does not need adjusting by hand. The image is scaled down to fit the login box, which is 320 pixels wide. The logo is at most 200 pixels high. A bitmap image (PNG, JPEG, WebP) is never scaled up beyond its original size.

An SVG image has no real pixel size. It is therefore scaled to fill an area of 320 × 130 pixels, also upwards when needed.

| Image | Height of the logo on the page |
|---|---|
| PNG, 640 × 200 | 100 px |
| PNG, 150 × 60 | 60 px |
| PNG, 2000 × 2000 | 200 px |
| SVG, 80 × 54 | 130 px |
| SVG, 300 × 60 | 64 px |
| Size not known | 130 px |

If the calculated height does not suit, it can be changed with the filter `circleone_login_logo_height`, see [Hooks](#hooks).

## Hooks

The plugin has two filters. Add them to the theme's `functions.php` or to a plugin of your own.

| Filter | Parameters | Returns |
|---|---|---|
| `circleone_login_logo_attachment_id` | `int $attachment_id`: the attachment ID of the `login-logo` image, or 0 when there is none | the attachment ID of the image to use as the logo, 0 leaves the WordPress logo |
| `circleone_login_logo_height` | `int $height`: the calculated height in pixels, `int $attachment_id`: the attachment ID of the image shown | the height of the logo in pixels |

### Using the site's own logo

If the site already has a logo set in the theme customizer, a separate `login-logo` image is not needed. This example uses the theme's logo when there is no `login-logo` image:

```php
add_filter(
	'circleone_login_logo_attachment_id',
	fn ( int $attachment_id ): int => $attachment_id ?: (int) get_theme_mod( 'custom_logo' )
);
```

### Changing the height

```php
add_filter( 'circleone_login_logo_height', fn (): int => 90 );
```

The height can also be set for one image with the second parameter:

```php
add_filter(
	'circleone_login_logo_height',
	fn ( int $height, int $attachment_id ): int => 123 === $attachment_id ? 90 : $height,
	10,
	2
);
```

### Hiding the language switcher

The language switcher at the bottom of the login page comes from WordPress, not from this plugin. WordPress's own filter removes it:

```php
add_filter( 'login_display_language_dropdown', '__return_false' );
```

## Updates

The plugin gets its updates from the GitHub releases of this repository. A new version shows up on the WordPress Updates page like any other plugin update and can be installed from there.

The plugin asks the GitHub API for the latest release when WordPress checks for updates. The answer is kept for an hour. "Check again" on the Updates page clears it at once.

## Languages

The plugin has no screens of its own, so the only texts an administrator sees are its name and description in the plugin list. They are written in English in the plugin header, and `languages/` holds a Finnish translation. WordPress picks the language from the user's profile: a user whose language is Finnish sees the name **CircleOne Kirjautumislogo**, others see **CircleOne Login Logo**.

## Development

The tests run with plain PHP, without WordPress or Composer:

```bash
php tests/run.php
```

GitHub Actions runs the same tests on PHP 8.4 and 8.5 for every change to `main` and every pull request. It also builds the installable zip, which can be downloaded as an artifact of the run.

Layout:

```
circleone-login-logo.php            finds the logo, calculates its size, hooks the login page
includes/class-github-updater.php   updates from GitHub releases
languages/                          Finnish translation of the name and description (.pot, .po, .mo)
tests/                              tests and stand-ins for WordPress functions
bin/build-zip.sh                    builds the installable zip
.github/workflows/                  tests (ci.yml) and release (release.yml)
```

### Translations

When you change the name or the description in the plugin header, update the `.pot` and `.po` files and compile the `.mo` file. The tests fail until they agree with the header.

```bash
msgfmt -o languages/circleone-login-logo-fi.mo languages/circleone-login-logo-fi.po
```

### Releasing a new version

1. Change the version number in `circleone-login-logo.php` (the `Version` line) and in `readme.txt` (the `Stable tag` line).
2. Write the changes in the Changelog section of `readme.txt` under a heading for the new version. They become the release notes.
3. Commit and push the version tag:

```bash
git tag v2.1.0
git push origin main v2.1.0
```

The tag starts the release. The workflow checks that the tag matches both version numbers, runs the tests, builds the zip and publishes it as a GitHub release. Installed plugins find the new version at their next update check.

## License

The plugin is free software under the GNU General Public License, version 2 or later (GPL-2.0-or-later), the same as WordPress. See [LICENSE](LICENSE).

Copyright © 2018–2026 CircleOne / Teemu Jönkkäri.
