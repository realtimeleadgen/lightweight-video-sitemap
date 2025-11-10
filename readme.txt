=== Lightweight Video Sitemap for WordPress ===
Contributors: realtimeleadgen
Tags: sitemap, video sitemap, video seo, youtube, vimeo
Requires at least: 5.2
Tested up to: 6.7
Requires PHP: 7.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate a clean, dynamic video sitemap at /video-sitemap.xml for posts and pages with embedded videos. No bloat, no settings page, just valid XML for better video indexing.

== Description ==

Most sitemap plugins ignore video-specific markup or lock it behind heavy add-ons.

Lightweight Video Sitemap for WordPress scans your published posts and pages for:

* YouTube embeds (full URLs, short links, iframes)
* Vimeo embeds
* HTML5 `<video>` tags
* Direct .mp4 / .webm / .ogg file URLs

and exposes a valid video sitemap at:

`/video-sitemap.xml`

Use it alongside your existing XML sitemap plugin.

**Features**

* Zero configuration – activate and go.
* Respects your existing embeds and featured images.
* Filter hooks for custom post types, custom fields, or shortcodes.
* No frontend widgets, no tracking, no “powered by” links.

For documentation and examples, visit the plugin page:
https://github.com/realtimeleadgen/lightweight-video-sitemap

== Installation ==

1. Upload the `lightweight-video-sitemap` folder to the `/wp-content/plugins/` directory, or install via Plugins → Add New.
2. Activate the plugin.
3. (Optional) Go to **Settings → Permalinks** and click **Save Changes** once.
4. Visit `https://example.com/video-sitemap.xml` to confirm.
5. Submit the video sitemap URL in Google Search Console.

== Frequently Asked Questions ==

= Does this replace my main XML sitemap plugin? =

No. It only generates a dedicated video sitemap. Keep your existing sitemap plugin.

= Can I include custom post types? =

Yes. Use the `lvs_post_types` filter:

`add_filter( 'lvs_post_types', fn( $types ) => array_merge( $types, array( 'my_cpt' ) ) );`

= Does it add any links on my site? =

No. It only outputs XML at `/video-sitemap.xml`.

== Changelog ==

= 1.1.0 =
* Initial public release.

