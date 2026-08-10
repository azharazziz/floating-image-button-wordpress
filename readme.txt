=== Floating Image Button ===
Contributors: plugin-author
Tags: floating button, image button, floating widget, call to action, custom image
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a customizable floating image button to your WordPress site without depending on a page builder.

== Description ==

Floating Image Button adds one global floating image button to the front end of your WordPress site.

It works independently of Elementor and can therefore appear on Elementor pages as well as regular WordPress pages.

Features include:

* Use an image from the WordPress Media Library.
* Set a custom destination URL.
* Optionally open the destination in a new tab.
* Choose top or bottom and left or right positioning.
* Set separate desktop and mobile sizes.
* Configure horizontal and vertical edge spacing.
* Add an accessible label and optional tooltip.
* Choose pulse, bounce, float, or no animation.
* Hide the button independently on mobile or desktop.
* Respects the user's reduced-motion preference.
* Loads front-end CSS only when the button is enabled and configured.

No external service, tracking, analytics, or remote assets are required.

== Installation ==

1. Upload the `floating-image-button` folder to the `/wp-content/plugins/` directory, or install the ZIP from **Plugins > Add New Plugin > Upload Plugin**.
2. Activate the plugin.
3. Go to **Settings > Floating Button**.
4. Select or upload the image you want to use.
5. Enter the destination URL.
6. Configure position, size, spacing, tooltip, and animation.
7. Click **Save Settings**.

== Frequently Asked Questions ==

= Does it require Elementor? =

No. The plugin works independently of Elementor.

= Can I use a transparent PNG? =

Yes. Transparent PNG images are recommended for mascot-style floating buttons.

= Can I use SVG? =

The plugin can display SVG files, but WordPress may block SVG uploads by default. If your site does not allow SVG uploads, use PNG or enable SVG uploads through a separate, trusted solution.

= Does the plugin track visitors? =

No. The plugin does not include analytics, tracking, advertising, or external service calls.

= Where does the button appear? =

The button is rendered globally through the WordPress front end. Its position and visibility can be configured from the plugin settings.

== Changelog ==

= 1.1.0 =
* Improved WordPress.org submission readiness.
* Added WordPress and PHP minimum requirements.
* Added translation-ready strings.
* Added reduced-motion accessibility support.
* Added uninstall cleanup.
* Improved admin asset loading and image selection.
* Improved escaping and sanitization.

== Upgrade Notice ==

= 1.1.0 =
Improved compatibility, accessibility, security practices, and WordPress.org submission readiness.
