=== Media Switcher ===
Contributors: pwaapps
Tags: video, embed, youtube, vimeo, elementor
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.11
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage multiple media embeds on posts and pages with an administrator-controlled domain allowlist, static content placement, and an Elementor widget.

== Description ==

Media Switcher is a free WordPress plugin developed by [pwaapps.com](https://pwaapps.com).

Media Switcher lets editors add multiple embed snippets to posts and pages. Each embed can be enabled or disabled, and the site administrator controls which domains are allowed.

Choose to append the active embeds after the post content, or add the Media Switcher widget to an Elementor layout. The Elementor widget's Advanced settings can manage the same embed list and display location as the post editor.

Only embeds hosted by enabled domains (including their subdomains) are displayed. Embed markup is sanitized, and scripts are removed.

When more than one allowed embed is active, the plugin tries them in order on the visitor's page. Each attempt can take up to 10 seconds. Browsers restrict access to HTTP status codes from some external providers, so the fallback check can only confirm network reachability when the provider does not allow cross-origin status checks.

== Features ==

* Add multiple embeds to posts and pages.
* Enable or disable each embed individually.
* Choose to display embeds after the content or in an Elementor widget.
* Manage allowed embed domains in Media Switcher > Allowed Embed Domains.
* Automatically allow subdomains of enabled domains.
* Try later active embeds when an earlier provider is unreachable.
* Sanitize embed markup and remove script tags.

== External services and privacy ==

When a visitor opens a page with active media, their browser contacts the provider selected by the post editor from domains enabled by the site administrator. The browser may make additional requests to check availability when multiple embeds are active. Providers can receive the visitor's IP address and browser information, and embedded media may set cookies under the provider's own policies.

No provider is enabled by default. For example, YouTube embeds are subject to the [YouTube Terms of Service](https://www.youtube.com/t/terms) and [Google Privacy Policy](https://policies.google.com/privacy). Vimeo embeds are subject to the [Vimeo Terms of Service](https://vimeo.com/terms) and [Vimeo Privacy Policy](https://vimeo.com/privacy). Review the terms and privacy policy of any provider you enable and disclose its use in your site's privacy notice.

== Installation ==

1. Upload the `media-switcher` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress Plugins screen.
2. Activate Media Switcher in the Plugins screen.
3. Go to Media Switcher > Allowed Embed Domains and add and enable the domains used by your embed providers. See Media Switcher > Guide for a walkthrough.
4. In the block editor, add the **Media Switcher** block where you want the media to appear. Paste an iframe snippet for each source and enable the sources you want the block to try in order.
5. For post-wide embeds, use the separate **Media Embeds** meta box and choose **After the content** or **Elementor widget**. An inline block has its own sources and can be used independently of those settings.

== Frequently Asked Questions ==

= How do I change the plugin language? =

The plugin uses the WordPress locale. Select a language in Settings > General > Site Language. For your dashboard only, select a language under Users > Profile. English is the default and Persian (فارسی) is included.

= How can I add another translation? =

For a private translation, translate the strings in `languages/media-switcher.pot`, export a compiled MO file, and install it as `wp-content/languages/plugins/media-switcher-LOCALE.mo`, replacing LOCALE with the WordPress locale, such as `de_DE`. Select that language in WordPress and confirm that the Media Switcher settings appear translated.

After the plugin is listed on WordPress.org, community translations can be submitted through translate.wordpress.org. WordPress.org translation editors review those submissions before approved translations can be included in official language packs.

= Why isn't an embed visible? =

Make sure the embed is active and its source domain is enabled under Media Switcher > Allowed Embed Domains. The exact domain or one of its subdomains must match an enabled domain. The plugin also removes script tags from embed snippets.

= Do I need Elementor? =

No. Elementor is optional. Without Elementor, choose **After the content** to append embeds automatically.

= Does fallback always detect an HTTP 200 response? =

No. Some providers do not allow browsers to read cross-origin response status codes. For those providers, the plugin can test network reachability but cannot confirm the exact HTTP status.

== Changelog ==

= 1.0.11 =
* Added optional links to poster-image tools in the administrator Guide.

= 1.0.10 =
* Added a native Media Switcher block with editable embed sources, active toggles, and automatic fallback.

= 1.0.9 =
* Added a block editor sidebar shortcut to the Media Embeds panel.
* Updated translation loading, form sanitization, and domain settings notices for Plugin Check.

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
