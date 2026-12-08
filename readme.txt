=== TrailUp - Hiking Maps & GPX ===
Contributors: trailup
Tags: maps, hiking, gpx, trails, gutenberg
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Embed hiking maps, your GPX routes and route collections in WordPress. Public TrailUp catalog maps work without an account.

== Description ==

Add interactive hiking maps to posts and pages. Find a route in the public TrailUp catalog, select a saved map or prepare your own GPX route. Readers do not need a TrailUp account.

Maps start automatically near the reader's viewport. WordPress renders local previews and metadata without waiting for the TrailUp API. The lightweight loader coordinates at most two active map players and reserves layout space while maps load.

= Features =

* Search public catalog routes without an account or API key.
* Insert maps with Gutenberg, the Classic Editor picker or shortcodes, including Elementor's shortcode widget.
* Connect TrailUp to import GPX, use the route planner and create collections.
* Select GPX tracks and trim the start or end before uploading.
* Combine 2-20 catalog, GPX or planned routes in one collection with a route selector.
* Review private drafts and explicitly confirm publication of your own maps.
* Choose Polish or English map labels, height, alignment, title, metrics, elevation profile and an optional caption. Maps use a light appearance.
* Rename or duplicate local map references and inspect editable posts using them.
* Optionally allow cleaned GPX downloads or separately suggest a route for editorial catalog review.

An account is required for own GPX routes, planner sessions and collections. Public catalog embeds need no account. Published own maps and collections are accessible to anyone with their public link; they do not enter the TrailUp catalog automatically.

The player includes TrailUp branding and route links. An additional caption below the map is optional and off by default; its link uses nofollow. The plugin does not change your site's indexing, canonical URLs, sitemaps or structured data.

= External service and privacy =

This plugin requires the TrailUp service at https://trailup.pl. An administrator must explicitly enable it in TrailUp Settings. Enabling the service permits automatic requests for the iframe player, route information, styles and map resources. It does not enable additional analytics.

Map requests transmit the reader's IP address through ordinary HTTP transport, the blog host and a public map occurrence ID. The plugin does not include the article path or account credentials in iframe URLs. The player does not set its own cookies, write persistent browser storage or send map-ready measurement events. Ordinary HTTP caching remains available.

Editor actions contact TrailUp to search routes, connect the site and manage maps. Pairing sends the blog URL, name and installation ID. Authenticated management sends the numeric WordPress user ID and permission to edit other authors' maps. Account tokens are encrypted server-side using WordPress salts and never returned to browser scripts.

GPX imports send geometry and known elevations to TrailUp. The service discards author, device, time and health metadata. Raw GPX files are never added to the public WordPress media library. A local public preview is cached only after explicit publication.

The plugin sends no analytics events. Optional service-side technical counters are disabled by default and require separate configuration and privacy information. If enabled, these aggregates count API requests and validated link transitions, not unique readers or complete map views. They contain no visitor identifier or article path and expire after 90 days.

Each multisite blog has its own connection. Uninstall removes local secrets, preferences, capabilities and scheduled upgrade jobs across the network. Article content, saved map references, preview attachments and remote publications are retained.

Service: https://trailup.pl
Terms: https://trailup.pl/regulamin
Privacy: https://trailup.pl/polityka-prywatnosci
Support: https://trailup.pl/kontakt

Editable PHP/TypeScript sources and build instructions are included in this package. The plugin code is GPL-2.0-or-later. Map data and service resources retain their respective rights and attribution.

== Installation ==

1. Open Plugins > Add New > Upload Plugin, select the complete TrailUp ZIP and activate it. WordPress 6.8+ and PHP 8.2+ are required.
2. Open TrailUp > Settings, read the external-service disclosure and enable the service.
3. Find a public catalog route and save it to the map library. No account is required.
4. Add a TrailUp map block or paste the shortcode copied from the library into your post.
5. To use GPX, the planner and collections, connect a TrailUp account in Settings and approve the site connection.

A Polish administrator guide is included in docs/README_PL.md. The plugin interface is available in Polish and English. A source checkout needs compiled assets and the production Composer autoloader before installation; see docs/DEVELOPMENT.md for build instructions.

== Frequently Asked Questions ==

= Do I need an account or API key? =

Public catalog maps require neither. Connect TrailUp for own GPX routes, planner sessions and collections. Readers never need to sign in.

= Do readers need to click to load a map? =

No. Maps start automatically near the viewport. Distant maps wait, and the plugin coordinates at most two active players per article while reserving layout space.

= How do I use the Classic Editor or Elementor? =

Use Add TrailUp map in the Classic Editor. In Elementor, paste a shortcode copied from the map library into the standard Shortcode widget.

= Can I paste a TrailUp link? =

Yes. Native URL embeds use maps already saved in this site's library. An unknown link remains a normal link until its map is added to the library.

= Does replacing a GPX immediately change the public map? =

No. Replacement creates a private revision. Publication requires explicit confirmation. Collections retain the own-route revisions selected for their publication.

= What is the GPX size limit? =

The maximum is 10 MiB. Hosting upload limits and available PHP memory can require a smaller file. The plugin checks memory headroom before importing.

= What happens when I disable the service or plugin? =

Disabling the service stops iframe loading, including previously cached native embeds. After plugin deactivation, saved Gutenberg blocks retain their static HTML. Shortcodes require the active plugin. Disconnecting the account preserves published maps.

= How should I uninstall the plugin? =

Disconnect the account in TrailUp Settings first to revoke the remote connection, then delete the plugin. Posts, map references, preview images and remote publications remain. Withdrawing a public map is a separate action.

== Screenshots ==

1. Public TrailUp catalog with photographed Bieszczady routes, search and filters.
2. Tarnica route details with an interactive map and elevation profile.
3. Tarnica route displayed automatically in a mobile article.

== Changelog ==

= 1.0.0 =

* Initial public release with catalog maps, GPX imports, route planning and collections.
* Gutenberg, Classic Editor, shortcode and Elementor support.
* Polish/English interfaces, local previews, capability checks and multisite support.
