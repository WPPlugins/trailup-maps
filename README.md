# TrailUp Maps for WordPress

Installable package **1.0.0**: public catalog maps without an account, own GPX, limited TrailUp planner sessions and collections. The API/player remain in the separate TrailUp repository. The plugin uses versioned HTTP contracts and does not include MapLibre, Angular or a second React runtime.

Maps start automatically near the viewport. PHP renders local metadata and previews without calling TrailUp. Gutenberg preserves a static fallback; Classic Editor and Elementor use the shared shortcode renderer. PL/EN translations are bundled for PHP and WordPress scripts.

Administrator documentation: [directory readme](readme.txt) and [Polish user guide](docs/README_PL.md).

## Build and check

Use Node 24.18+, npm 11.16+, Docker and zip:

```sh
npm ci
npm run php:install
npm run check
npm run package
```

Install `dist/trailup-maps-1.0.0.zip`. Enable the external service in TrailUp Settings. Public catalog routes need no account; connect once for own GPX, planner and collections. The default service origin is https://trailup.pl. Local/staging API deployment is independent of the ZIP.

## Releases

Develop and review changes in Git, then prepare from clean `main` with `npm run release:prepare`. Review with `npm run release:publish -- --version 1.0.1 --dry-run`; publication is a separate explicit command. Local drafts use `npm run release:prepare -- --draft` and cannot be published. See [the complete release process](docs/RELEASE.md), including upgrades, credentials and directory artwork.

After successful SVN publication, the publish command creates the exact source Git tag and a durable GitHub Release containing both ZIPs, their checksums and the original manifest. It requires authenticated GitHub CLI (`gh`) with repository write access. Interrupted archiving resumes through the same publish command without another SVN commit.

## Documentation

- [Development, contracts and local origins](docs/DEVELOPMENT.md)
- [Validation evidence and limits](docs/VALIDATION.md)
- [Release and WordPress.org review](docs/RELEASE.md)
- [Directory artwork and editable sources](docs/ARTWORK.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Roadmap](docs/ROADMAP.md)
- [Security reporting](docs/SECURITY.md)

The release owner manually tests the final ZIP before publication. The canonical integration plan remains in TrailUp at `docs/integrations/WORDPRESS_MAPS_PLUGIN_PLAN.md`.

GPL-2.0-or-later. Map data and service resources retain their respective rights and attribution.
