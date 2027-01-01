# v0.0.268 stable baseline

The owner confirmed both websites work. All 829 plugin files match the tested ZIP.

v0.0.267 added database route, adapter and vendor evidence and read-only capability checks during explicit infrastructure discovery. Grant hints never authorize writes. Unverified lifecycle and adapter combinations remain open for validation.

v0.0.268 removed the shared discovery heading from Database, PHP, Security, Site Health, Findings and Reports. Keep discovery panels and rescan controls exclusively in Settings > Infrastructure. Preserve optional evidence in generated reports.

Local checks included MySQL 8.0.31 with WordPress wpdb on v0.0.267, initial scan, rescan and site invalidation. The v0.0.268 fixtures covered database discovery, platform routes, navigation, Site Health and settings placement. Alternative engines still need native acceptance.

Follow the [P0 roadmap](../NEXT-ROADMAP.md) for HAR-01 and the unresolved Windows filesystem test. DBE-03 remains next within the database track.
