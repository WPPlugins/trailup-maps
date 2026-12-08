# Validation - first public version 1.0.0

The current release is validated from its own build and installed ZIP. docs/history contains immutable evidence from earlier development candidates; those versions were never public directory releases and their results are not presented as checks of 1.0.0.

See WORDPRESS_ORG_REVIEW.md for the latest exact artifact, test results, checksums and remaining release gates. npm run check covers contract drift, strict TypeScript including unused locals/parameters, lint, formatting, build budgets, WPCS, PHPStan and unit tests. Real WordPress integrations use actual database instances. Tests requiring a separate TrailUp harness are not counted as successful when skipped.

The optional runtime matrix records its package version per result in dist/runtime-matrix.json. The release owner manually tests the final ZIP before publication. Byte-for-byte source/stage/archive checks identify the tested package. Missing assets, legacy saved blocks, account permissions, malformed GPX/REST, pagination, metadata migration, refresh contention, multisite lifecycle and memory limits have dedicated regressions.

Production service availability and WordPress.org acceptance are separate from local test success. A final ZIP is a submission candidate until those gates pass.
