# Player protocol proposal

This describes the loader implemented in this repo and the matching player implemented in TrailUp `apps/embed`. The public HTTP DTOs are separately generated from the narrow OpenAPI snapshot. Passing local integration tests does not confirm a deployed production service. The existing Angular iframe is unchanged.

The parent mounts `/embed/catalog/:routeId` with display options, normalized `site` host and public UUID `eid`. The player must echo that UUID as `embedId` in messages. The parent checks the exact origin and `event.source` against its mounted iframe before processing data.

| Direction        | Type                      | Purpose                                                                 |
| ---------------- | ------------------------- | ----------------------------------------------------------------------- |
| Player to parent | `trailup:map-ready`       | First route/base-map frame is ready; replace the local fallback         |
| Player to parent | `trailup:map-error`       | Keep the fallback and release the initialization queue                  |
| Player to parent | `trailup:map-unavailable` | Remove withdrawn preview/metrics and show the unavailable label         |
| Player to parent | `trailup:map-static`      | Keep the local preview without a running map engine                     |
| Player to parent | `trailup:camera`          | Supply finite center, zoom, bearing and pitch for in-memory restoration |
| Parent to player | `trailup:pause`           | Suspend work outside the screen or in a hidden document                 |
| Parent to player | `trailup:resume`          | Resume automatically; optional camera restoration                       |

The loader never reports `map-ready` to a server. Camera data exists only in page memory. No cookies, localStorage, sessionStorage, IndexedDB or telemetry are used by the loader.

The initial visible map starts immediately. One `IntersectionObserver` uses a 300 px mobile / 600 px desktop margin. Initialization is serial, prioritizes visible maps and releases its slot after readiness, error or 15 seconds. At most two players exist at once. A nonvisible player may be removed to make room for a closer map; visible instances are retained. Returning starts a removed player automatically. Without IntersectionObserver, scroll and resize events update proximity through the same two-player coordinator.

The local integration test exercises this protocol with the actual MapLibre player. Deployment/version compatibility must still be verified on staging before a public plugin release.
