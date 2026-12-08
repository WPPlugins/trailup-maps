# Security policy

## Current status

Version 1.0.0 is the initial release candidate until WordPress.org acceptance and production-service verification. Production support starts with the first public release. The most recent stable version receives security fixes; compatible fixes stay in the 1.0.x line, and earlier installs should update to the current patch release.

## Report a vulnerability

Email **kontakt@trailup.pl** with the subject **TrailUp WordPress security report**.

Include the affected version or commit, a concise description, synthetic reproduction steps and the likely impact. Do not include passwords, account tokens, production data or GPX traces revealing a private location.

Please do not publish exploit details in a normal GitHub issue before maintainers have reviewed the report. We will coordinate next steps through the private reporting channel; this document does not promise a response deadline or a bounty program.

## Repository access

Development and release credentials must stay separate from TrailUp deployment credentials. Never commit environment files, WordPress production database exports or SVN credentials.

## Development dependency advisories

The 2026-11-23 audit identified 14 affected package entries (3 low, 11 moderate) in the build/test toolchain. They were removed through scoped npm overrides, without downgrading WordPress tools. The installable ZIP excludes node_modules and development Composer packages.

| Dependency               | Selected version | Advisory                                                                      |
| ------------------------ | ---------------- | ----------------------------------------------------------------------------- |
| rimraf / glob            | 6.1.4 / 14.0.6   | [Glob cancellation bypass](https://github.com/advisories/GHSA-3g3m-2fjr-6pw4) |
| minimatch 7-10 consumers | 11.0.9           | [Globparts amplification](https://github.com/advisories/GHSA-g3hv-75wg-m249)  |
| js-yaml 5 consumers      | 5.5.0            | [Merge-key CPU limit](https://github.com/advisories/GHSA-r3ph-w7gj-g6xm)      |
| KaTeX                    | 0.18.2           | [Trust restriction bypass](https://github.com/advisories/GHSA-238p-pmpm-9mq7) |
| qs                       | 6.17.1           | [Array stringify failure](https://github.com/advisories/GHSA-6pq8-jhm2-2vcw)  |
| smol-toml                | 1.9.1            | [Quadratic parsing](https://github.com/advisories/GHSA-r4xh-jqrq-34v2)        |

These versions support the repository's required Node 24 runtime. Changes crossing a dependency major version are validated through the build, lint, unit tests and actual Docker/WordPress/browser flows. Use `npm ci --ignore-scripts` and `npm run security:audit`; CI runs the audit explicitly rather than making offline local checks depend on registry availability. Remove an override only after upstream packages resolve to safe versions and the same compatibility checks pass.

## Refresh concurrency and constrained hosts

Refresh leases are scoped to the site's options table and never contain credentials. Atomic insert-if-absent and compare-and-delete protect token rotation across PHP workers. add_option/set_transient do not provide the required ownership guarantee. Expired leases can be recovered; a late owner cannot release the successor. The two explicit SQL operations are portable and are tested through WordPress on MySQL and the official SQLite integration. SQL is parameterized and option caches are invalidated after mutations.

GPX allocation is checked against remaining PHP memory before reading and multipart construction. The 10 MiB maximum is retained; constrained hosts receive a controlled 413 rather than a memory fatal. The transport fixture uses synthetic bytes and discards them locally. Uninstall does not depend on a remote service response; disconnect in Settings first to revoke the remote connection.
