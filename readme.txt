=== Media Switcher ===
Contributors: pwaapps
Tags: video, embed, youtube, vimeo, elementor
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.6
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage multiple media embeds on posts and pages with an administrator-controlled domain allowlist, static content placement, and an Elementor widget.

== Description ==

Media Switcher lets editors add multiple embed snippets to posts and pages. Each embed can be enabled or disabled, and the site administrator controls which domains are allowed.

Choose to append the active embeds after the post content, or add the Media Switcher widget to an Elementor layout. The Elementor widget's Advanced settings can manage the same embed list and display location as the post editor.

Only embeds hosted by enabled domains (including their subdomains) are displayed. Embed markup is sanitized, and scripts are removed.

When more than one allowed embed is active, the plugin tries them in order on the visitor's page. Each attempt can take up to 10 seconds. Browsers restrict access to HTTP status codes from some external providers, so the fallback check can only confirm network reachability when the provider does not allow cross-origin status checks.

== Features ==

* Add multiple embeds to posts and pages.
* Enable or disable each embed individually.
* Choose to display embeds after the content or in an Elementor widget.
* Manage allowed embed domains in Settings > Media Switcher.
* Automatically allow subdomains of enabled domains.
* Try later active embeds when an earlier provider is unreachable.
* Sanitize embed markup and remove script tags.

== Installation ==

1. Upload the `media-switcher` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress Plugins screen.
2. Activate Media Switcher in the Plugins screen.
3. Go to Settings > Media Switcher and add and enable the domains used by your embed providers.
4. Edit a post or page, add embed snippets, and activate the embeds you want to show.
5. Choose **After the content** for automatic placement, or choose **Elementor widget** and add the Media Switcher widget to the Elementor layout.

== Frequently Asked Questions ==

= Why isn't an embed visible? =

Make sure the embed is active and its source domain is enabled under Settings > Media Switcher. The exact domain or one of its subdomains must match an enabled domain. The plugin also removes script tags from embed snippets.

= Do I need Elementor? =

No. Elementor is optional. Without Elementor, choose **After the content** to append embeds automatically.

= Does fallback always detect an HTTP 200 response? =

No. Some providers do not allow browsers to read cross-origin response status codes. For those providers, the plugin can test network reachability but cannot confirm the exact HTTP status.

== Changelog ==

= 1.0.6 =
* Added Elementor Advanced controls for the shared embed list and display location.
* Synchronized Elementor widget settings with the post and page editor.

= 1.0.5 =
* Improved responsive video sizing.

= 1.0.4 =
* Added sequential fallback for multiple active embeds.

= 1.0.2 =
* Added editable domain allowlist settings and subdomain matching.

= 1.0.1 =
* Added plugin author website and updated plugin metadata.

= 1.0.0 =
* Initial release.
