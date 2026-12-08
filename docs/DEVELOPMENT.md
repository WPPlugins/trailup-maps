# Development

TrailUp Maps is developed in this repository and released through the process in RELEASE.md. The plugin repository owns WordPress integration, local references and the parent loader. The API, PostGIS, queues, planner and iframe player belong to the separate TrailUp service. Production availability is checked separately from plugin tests.

## Build from source

Requirements: Node 24.18+, npm 11.16+, Docker and zip.

```sh
npm ci --ignore-scripts
npm run php:install
npm run check
npm run package
npm run package:check
```

The distributed ZIP includes editable PHP/TypeScript, the narrow contract, build scripts, compiled assets, translations and the production autoloader. To rebuild its JavaScript/CSS/translations, run npm ci --ignore-scripts and npm run build. Repository-only tests, directory artwork, historical reviews and local environment fixtures are not part of the installable ZIP.

package.json is the version source. Set its stable version, update the root package-lock versions, then run npm run version:sync. npm run version:check rejects drift in plugin headers, block metadata, the readme stable tag and changelog. Do not rewrite historical validation records when changing the public version.

## Runtime and privacy

Catalog maps require no account. Administrator opt-in enables TrailUp requests. GPX, planner, collections and reports require an account connection. Authors manage their own drafts; editors/admins can manage other authors' maps according to WordPress capabilities. Credentials are encrypted with WordPress salts, stored without autoload and never sent to browser scripts. A changed home URL or salts requires fresh pairing.

Article PHP renders local metadata and attachments and never calls TrailUp. Native embeds resolve from the local library; unknown links stay links. Disabling the service suppresses iframe loading, including cached native embeds. Gutenberg keeps a saved static fallback; Classic Editor/Elementor use shortcodes. Frozen development serializers remain required for existing local content and are covered by compatibility tests.

Maps load automatically near the viewport, reserve their layout space and keep at most two active players. Captions are optional and off by default. WordPress React/components remain external dependencies; the plugin does not bundle a second runtime or map engine. Frontend JS and CSS each have a 5 KiB gzip budget.

The public readme is readme.txt. Its English description, setup, FAQ, screenshots and versioned changelog follow the WordPress.org base-language requirement. docs/README_PL.md is the Polish administrator guide. README.md and docs are developer documentation. English is the source language and needs no bundled en_US catalog. Generated Polish catalogs are rebuilt by npm run i18n:build; npm run i18n:extract writes missing dictionary entries under .cache.

## Persistence and lifecycle

The nonpublic trailup_map post type stores a manifest plus scalar source, canonical URL and public ID metadata. Source/public ID distinguish references; optional localMapId/local_id selects a specific local copy and title. Refreshing an existing reference preserves its local title while updating the public manifest and preview. New references start with the current public title. Library search/pagination run in WordPress, default to 50 rows and allow at most 100 rows per request.

Usage stores one source/UUID per meta row and scans bounded pages, checking edit_post before limiting the returned list. Saving content indexes TrailUp blocks/shortcodes and native WordPress embeds (core/embed, standalone URL lines/paragraphs and embed shortcodes). Native links resolve only from the local library, using the same URL normalization as rendering; ordinary, escaped and unknown links are excluded. Existing posts are reindexed when saved. Installer owns activation, updates, network activation and new-site initialization. Existing development records are migrated in batches of 100 maps and 100 old usage indexes. Compatibility reads inspect manifests in bounded PHP pages only while migration is pending; no SQL depends on serialized PHP strings.

Refresh uses a 120-second site-local option lease, exceeding the 30-second HTTP timeout. Atomic insert-if-absent and owner-checked deletion prevent token-rotation races. add_option uses an upsert and is not a lock primitive. See SECURITY.md for the two intentional parameterized SQL operations and cache handling.

GPX uploads are verified before filesystem calls, kept out of public media and capped at 10 MiB. The memory guard reserves four file-sized allocations plus 8 MiB before reading/building multipart. Insufficient memory returns a translated 413 without raising memory_limit. Publication remains explicit; draft replacement does not immediately change the public map.

Uninstall removes site-local preferences, encrypted credentials, capabilities, leases and the upgrade job across multisite. It retains authored references, posts, media and remote publications. Disconnect in Settings first to revoke the remote connection.

## Contracts

contracts/trailup-wordpress-v1.json and contracts/source.json are approved narrow exports from TrailUp. Never edit generated models or the snapshot by hand. After importing a reviewed snapshot, run npm run contracts:generate and npm run contracts:check. The plugin has no private workspace or sibling checkout dependency.

## Local tests

npm run env:start starts disposable WordPress at http://localhost:8888. npm run env:stop stops it. Never use account-mutating fixtures on a live blog. GPX and accounts in tests must be synthetic. Service integration requires the separately configured TrailUp test harness; its tests are skipped without explicit environment variables.

- npm run test:integration: static rendering and no frontend HTTP.
- npm run test:publisher:integration: encrypted storage, pairing isolation and permissions.
- npm run test:release:integration: ownership, duplicates, Gutenberg and Elementor usage.
- npm run test:readiness:integration: pagination, exact references, local oEmbed and malformed uploads/REST.
- npm run test:audit:integration: token rotation, leases, migrations and catalog errors.
- npm run test:audit-regressions:integration: local title preservation, metadata refresh, author/source isolation and native embed usage/removal without HTTP.
- npm run test:lease:integration: independent PHP processes with no overlapping lease ownership.
- npm run test:gpx-memory:integration: starts a disposable local receiver on port 8896 and measures 64M/128M limits; Docker must resolve host.docker.internal.
- npm run test:runtime:matrix: staged package on WordPress 6.8.3/PHP 8.2 and WordPress 7.1.5/PHP 8.2-8.5. Results are written to dist/runtime-matrix.json. Filters TRAILUP_MATRIX_PHP and TRAILUP_MATRIX_WP allow a bounded reproduction.

The lease test accepts an alternative WP-CLI executable through TRAILUP_LEASE_RUNNER and mounted checkout through TRAILUP_LEASE_TEST_ROOT. For Docker SQLite, use a native volume for the database/WAL/shared-memory files. A macOS host bind mount failed concurrent visibility in the audit fixture and is not counted as compatible.

Local service origins can be overridden only for allowed loopback hosts in local/development environments through TRAILUP_MAPS_API_ORIGIN and TRAILUP_MAPS_EMBED_ORIGIN. Production uses https://trailup.pl. Account secrets do not belong in source or test output.

## WordPress.org review follow-up

TrailUp keeps its own operational menu without a forced position, so WordPress places it after the core navigation. Installation errors appear only on the Plugins screen and TrailUp pages, for users who can activate plugins. Missing files and unsupported PHP have separate recovery instructions; errors disappear when their cause is resolved. No onboarding redirect or promotional dashboard notice is added.

The ZIP retains the Polish fallback until a reviewed Polish language pack is available through translate.wordpress.org. English uses source strings without redundant en_US PO/MO/JSON files. Preserve gettext calls, the trailup-maps text domain and wp_set_script_translations so official packs can be used. After directory approval, import the Polish PO into the translation project and arrange approval; remove the fallback only after verifying the official PHP and JavaScript translations.

## Development and SVN releases

Keep public directory artwork in `.wordpress-org` and its editable originals/provenance in `.wordpress-org/source`. Both belong in Git. Generated packages and SVN working copies are under ignored `dist/releases/<version>`. Never develop in that working copy. See [RELEASE.md](RELEASE.md) for clean-main preparation, local drafts, version updates, release verification and explicit SVN publication. `npm run test:release-tools` runs isolated local Git/SVN regressions and is included in `npm test`.

`npm run artwork:build` optionally exports the EN/PL banners and framed real screenshots from the local HTML/CSS layout. It uses the existing Playwright dependency, is separate from packaging and does not regenerate the photographic background. See [ARTWORK.md](ARTWORK.md) for source provenance and export details.

Successful publication automatically creates local and remote `v<version>` Git tags pointing to the manifest's source commit and stores the original ZIPs, checksum sidecars and manifest in GitHub Releases. GitHub CLI (`gh`) must be authenticated with repository write access and the source commit must already be pushed. GitHub access and tag conflicts are checked before the SVN commit. A receipt pins the manifest and lets the same publish command resume interrupted archiving without republishing SVN. Tests use actual temporary Git/SVN repositories and a simulated GitHub transport; they never publish to the real services.

## Release checks

`npm run check:local` checks metadata, contracts, types, lint, unit tests and formatting without starting WordPress or Docker. `release:prepare` uses these checks and packaging. WordPress integration/browser tests and the PHP runtime matrix are optional; the release owner tests the exact ZIP manually before publication. See RELEASE.md.

Pull-request CI installs Composer dependencies with `npm run php:install`, runs the complete `npm run check` (including WPCS, PHPStan and PHPUnit), then runs the audit regressions on disposable WordPress/MySQL. The CI policy regression is included in `npm test`. Unavailable player messages remain visible even when the author hides the route title; loader unit and browser regressions cover this state.
