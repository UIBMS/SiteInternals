# v0.0.270 · CMP-01–03 review build

Parent v0.0.269. The stable acceptance record remains v0.0.268. No CI, deployment, settings changes or live site acceptance.

## Changes

- CMP-01 centralizes read-only dispatch input, bounds bootstrap hints, retains action-specific capabilities and nonce checks, validates exact document roots before private storage selection, rejects invalid upload script paths and writes only the committed NDJSON byte range. The Site Health template uses a local check identifier.
- CMP-02 standardizes array, call, alignment and template formatting. Compare executable tokens after accounting for whitespace, trailing array commas and extracted constants.
- CMP-03 documents parameters, ownership and lifecycle state. Named constants retain lowercase machine identifiers for routing, reports, historical records, directory patterns and NVD requests.
- No new module resources, ruleset changes or scoring changes. The first-party scan honors WPCS annotations in its standard pass. NativeStandards ignores them.

## Local evidence

| Check | 0.0.269 | 0.0.270 |
|---|---:|---:|
| WordPress ruleset | 582 | 41 |
| Inspector NativeStandards | 619 | 464 |
| Inspector QualityRules | 1 | 1 |
| Total before overlap | 1202 | 506 |
| After matching file, line and rule across the two standards passes | 1052 | 465 |

All 194 first-party PHP files were rescanned locally on PHP 8.4.29 using the bundled WordPress ruleset and Inspector file-level checks. Dependencies are outside these counts. No end-to-end WordPress Plugin Check or release certification. Seventeen local fixture scripts passed, including request boundaries, upload handling, login counters, Site Health, module inventory, infrastructure, database evidence, JSONL reliability and progressive inspection. A separate bounded stream check reproduced 256500 committed bytes exactly and excluded a trailing uncommitted record.

## Open work

CMP-02 and CMP-03 have zero remaining findings. Seven CMP-01 profile findings remain at four locations. Both native profiles flag the query and body accessors and the POST versus REQUEST nonce comparison in RequestInput. Authentication belongs to each handler. Verify callers before any redesign. The custom login alias sets the WordPress page global for core login compatibility. Preserve this behavior until tested against native login, recovery, redirects and third-party integrations. These reports do not establish seven vulnerabilities.

Remaining grouped work includes CMP-04 database (63), CMP-05 error handling (164), CMP-06 filesystem (162), CMP-07 runtime and naming (34), CMP-08 PHP quality (34), CMP-09 cache probe lifetime (1), and the seven CMP-01 reports. Retain the prior quota comparison and Windows acceptance items. Validate native host behavior before promotion.

The 830-file archive has SHA-256 `607af2a7fae8986a3700adf9219f43a53fdf199aee95bb5c630ad8c20b2bc329`.
