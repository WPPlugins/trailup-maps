# Architecture

## Scope of this repository

The plugin is a thin WordPress integration for the TrailUp service. It owns editing and local presentation; TrailUp owns geometry, map rendering, publication and account authorization.

| Here: trailup-wordpress                                  | There: trailup                                              |
| -------------------------------------------------------- | ----------------------------------------------------------- |
| Plugin bootstrap, PHP adapters and WordPress REST routes | NestJS publisher API and public embed endpoints             |
| Gutenberg blocks and shortcodes                          | MapLibre player in apps/embed                               |
| Local map references and preview images                  | GPX normalization, metrics, route revisions and collections |
| Account pairing client and encrypted token storage       | Account authorization and publisher workspaces              |
| Plugin tests, documentation and ZIP packaging            | PostgreSQL/PostGIS, queues, caches, web and mobile apps     |

## Repository layout

```text
trailup-wordpress/
  trailup-maps.php
  includes/
    Domain/
    Application/
    Infrastructure/
    Presentation/
  src/
    admin/
    blocks/
    components/
    api/generated/
    state/
    frontend/
    styles/
  contracts/
  tests/
  scripts/
  docs/
  languages/
  .wordpress-org/
```

The plugin implements public search, scoped publisher operations, a local reference library and attributed preview caching, together with Gutenberg/Classic UI and the frontend coordinator. `docs/DEVELOPMENT.md` describes the implemented scope and release configuration. The narrow API snapshot and generated models come from the real TrailUp export.

## Contracts

TrailUp's API DTOs and generated OpenAPI remain the source of truth. Export only the plugin integration surface and its referenced schemas into a versioned snapshot.

The exported files are `contracts/trailup-wordpress-v1.json` and `contracts/source.json`. Generate TypeScript types locally from that snapshot; validate the PHP adapter through contract tests. Update snapshots in reviewed commits, not during a production build.

Do not publish the full backend schema here. The plugin build must not need private TrailUp packages, deployment secrets or a sibling checkout.

## Main flows

1. **Catalog:** select an approved route through public read endpoints, save a local reference and embed it without account pairing.
2. **Own content:** pair the publisher account, import GPX or use a limited planner session, then explicitly publish a map.
3. **Reading:** render local metadata and preview without blocking PHP; automatically initialize the iframe near the viewport.
4. **Updates:** keep draft and published revisions separate. Disconnecting management does not invalidate published maps.

## Release boundaries

The plugin has independent versions. A compatible TrailUp API/player update is deployed before a plugin release requiring new capabilities. Existing supported plugin versions must keep working.

Plugin source is developed in Git. Approved releases will be distributed through WordPress.org SVN; the existing protected workflow prepares reviewable artifacts and does not publish to SVN.
