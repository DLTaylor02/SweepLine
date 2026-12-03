# Road banking in BeamNG exports

SweepLine estimates planar cross slopes from suitable USGS 3DEP airborne LiDAR samples. It compares evidence separately at short road sections and applies only accepted estimates. A quality score is a heuristic, **not a calibrated probability**. An accepted fit is not surveyed road engineering, and no measured-accuracy guarantee is made.

This first vertical slice covers the selected road and discovered opposite carriageways. Ramp and cross-road banking remains unknown; existing connected-junction grading is retained. No road, state, road name or coordinate has special production rules.

## Providers and verification

| Source | Access and coverage | License/cost | Implemented use |
| --- | --- | --- | --- |
| USGS 3DEP, public EPT mirror | [Coverage catalog](https://usgs.entwine.io/boundaries/resources.geojson), `https://s3-us-west-2.amazonaws.com/usgs-lidar-public/{project}/ept.json`; [format](https://entwine.io/en/latest/entwine-point-tile.html), [registry](https://registry.opendata.aws/usgs-lidar/) | US Government public domain; public mirror needs no credentials or subscription. Coverage and acquisition dates vary; it is not a complete/latest mirror of every USGS project. | Working catalog discovery, octree traversal, fresh bounded LAZ downloads, local decoding and section estimation. Only supported EPSG:3857 EPT/LAZ collections with verified metre vertical units are eligible. |
| USGS work-unit spatial metadata | [3DEP index layer 8](https://index.nationalmap.gov/arcgis/rest/services/3DEPElevationIndex/MapServer/8), `/query`; [metadata description](https://www.usgs.gov/3d-elevation-program/3dep-spatial-metadata) | Public USGS metadata, no key or per-request charge | Paginated spatial lookup followed by bounded exact work-unit queries supplies collection dates, quality level and vertical CRS. Equivalent footprint records are deduplicated; conflicting metadata stays unknown. Publication/file-name years are not substituted for collection dates. |
| Raw USGS LAZ requester-pays bucket | [USGS access instructions](https://www.usgs.gov/media/files/lidar-point-cloud-aws-requester-pays-instructions) | AWS credentials and requester charges | **Not used.** No paid fallback or AWS credentials are introduced. |
| Agency mobile surveys / SHRP2 RID | [RID documentation](https://ctre.iastate.edu/roadway-information-database-rid/) describes mobile cross-slope measurements in six study states. | An accessible documented public machine-readable feed, current access conditions and reuse permission were not verified. | **No mobile-survey connector is shipped.** Documentation of a dataset is not treated as a functioning acquisition service. |
| DOT structured engineering/as-built records | [FHWA structured report workflow](https://highways.dot.gov/federal-lands/cadd-support/ord-user-manual/23-physical-data.pdf), [Ohio CSV schema](https://tas.transportation.ohio.gov/CADD/OHDOT/Standards/OHDOT%20Utilities/Training/OpenRoads/ORD%20Design/Guides/OHDOT_ORD_Design_506_Superelevation.pdf) | Agency/project-specific access, status and reuse terms require verification | **No automatic agency connector is shipped.** A CSV schema alone lacks a verified existing-condition dataset and geographic station registration. Proposed designs cannot win; unvalidated OCR of scanned plans is not used. |

The shared `BeamBanking::choose` contract supports `measured`, `lidar-estimated` and `design-derived` evidence. This is a comparison interface, not a claim that three nationwide feeds exist. A future engineering connector must register stations and direction, normalize slope units, verify as-built status and dates, document uncertainties and licensing, and pass the same quality/disagreement gates. Design guidance based on speed/curvature is never a banking measurement.

## Acquisition and pavement selection

1. PostGIS transforms metre-spaced road stations and headings into the public mirror's coordinate system. Mercator's latitude scale is removed when measuring cross-road/longitudinal distances. Lane width remains in physical metres.
2. Stations are normally 20 m (66 ft) apart with 16 m (52 ft) analysis windows. Only mapped pavement interiors are sampled: at most 70% of road width, with at least 0.75 m excluded inside each mapped edge. Added BeamNG shoulders are not measurement areas.
3. Mapped unpaved surfaces, estimated structure spans/approaches and obvious vegetation/water in raw aerial samples are excluded. A neutral/dark aerial pixel is not proof of pavement. Imagery is never used to derive a bank angle.
4. Coverage polygons and holes filter surveys. Only octree nodes intersecting the corridor windows, including required ancestors, are downloaded. EPT nodes can extend beyond the corridor; only suitable interior points reach analysis. Surveys are processed in bounded batches, bisected before downloading when planning exceeds a node, hierarchy or decoded-point limit. A section's full-resolution evidence is published only when its entire batch has been decoded and validated. Incomplete batches publish nothing; a later failed/limited batch does not discard earlier complete batches.
5. The local decoder selects ground-classified, last-return, non-withheld, non-synthetic, non-overlap points with scan angles within 25 degrees. Ground classification includes more than pavement, so the geometric, imagery and fit checks remain necessary. Nearest-road assignment rejects ambiguous points between neighboring carriageways/hairpins using the full eligible road context, including sections outside the active batch.

Metadata footprints need not match the EPT catalog's footprint. If the initial geographic index query cannot verify a survey's dates or units, SweepLine queries that exact work-unit name without the geographic filter. Lookups normalize the documented `USGS_LPC_` prefix, `_LAS_YYYY` suffix and case only. They never borrow dates/units from a similarly named survey. Up to 32 unresolved names are looked up in groups of eight, with at most four 100-record pages per query. Duplicate footprint rows with the same critical metadata are acceptable; conflicting dates, CRS or survey identity remain unverified. Catalog aliases of the same normalized work unit are acquired once and are not compared as independent evidence. Query checksums and match status remain in the build report.

This cannot perfectly identify pavement, a shoulder or a ditch from airborne data and an imperfect OSM alignment. Margins, alignment-perturbation checks, coverage, outliers and crown tests reduce that risk; uncertainty remains explicit. Homogeneous surfaces may not expose an alignment error. Known building/vehicle misclassification, changes since acquisition and unrecorded reconstruction remain possible limitations.

## Fitting and selection

The robust local model is `height = intercept + longitudinal_grade * along + cross_slope * right + crown * abs(right)`. Positive cross slope raises the right side of the exported point order; reversing that order reverses its sign. Both longitudinal grade and crown are fitted rather than attributed to banking. A planar cross slope may include ordinary one-way drainage; geometry alone does not establish the original designer's intent. Iteratively reweighted fits suppress outliers; independently supported flight strips must agree.

Centralized initial gates are in `config/banking.php`:

| Criterion | Default |
| --- | --- |
| Suitable inliers | At least 48, with at least 12 on each side |
| Interior density | At least 0.8 points/m² |
| Lateral coverage | At least 6 of 8 bands, including both outer bands |
| Longitudinal coverage | At least 3 of 4 bands |
| Retained inlier fraction | At least 70% |
| Residual RMS | At most 0.06 m (2.4 in) |
| Conservative slope uncertainty estimate | At most 0.012 rise/run (1.2 percentage points), including a 0.003 systematic floor |
| Alignment sensitivity | At most 0.008 change when shifting the crown axis ±0.4 m |
| Significant unrepresentable crown | Reject absolute crown coefficient above 0.006 |
| Plausibility | Absolute cross slope ≤0.12, longitudinal grade ≤0.35 |
| Recency | Known collection date, no known later reconstruction, at most 20 years old |
| Quality score | At least 65/100; residual, coverage, uncertainty, age and alignment sensitivity affect it |

These are conservative initial engineering heuristics, not validated accuracy thresholds or calibrated statistical intervals. The estimator retains its fitted crown and residuals even when rejecting a section. Significant crowns remain at the default cross section because the current ribbon cannot represent a central crease accurately; insignificant fitted crown is recorded but not added as geometry.

A shifted alignment probe can become mathematically indeterminate when samples are narrowly distributed across the pavement. Such sections record `alignment_probe_failed`, with null sensitivity/uncertainty, and remain unbanked. Unavailable measurements are never represented as infinity or zero in JSON diagnostics; an indeterminate fit does not abort the rest of the export.

Eligible evidence is ordered by measured quality and then recency, not simply provider category. A disagreement larger than the greater of 0.012 or the sum of the two uncertainty estimates yields **unknown**, not an average. Proposed designs and unverified as-builts are ineligible. Missing or rejected evidence is distinct from a measured zero slope.

## Geometry, structures and transitions

Accepted slopes alter the existing pavement's left/right vertex heights without changing XY, lane counts, widths, lane taper positions or centreline elevations. The existing COLLADA/TSStatic driving surface carries collision, visual normals, lane paint and tire-mark targets. No new BeamNG-specific object type is required.

Banking is fitted relative to oriented road geometry; reversed selections reverse its sign. Spawn lane height and roll follow the physical surface at both ends. Unknown sections stay at the existing default. Transitions reduce supported slope magnitudes with a 0.002-per-metre roll-rate limit; they never reverse the measured sign or carry a nonzero estimate through an unknown section. Observed and applied values, transition adjustments and source IDs are logged separately. Transition geometry is not presented as a new measurement.

Airborne ground returns are never used to bank bridge decks. Bridges, tunnels and 30 m (98 ft) approach zones retain existing cross sections. At-grade junction/merge areas and existing explicit section overrides remain protected. Deck banking would require independent deck-specific evidence and structure-aware validation; no such connector is currently supplied.

Native shoulder blending, sampled clearance, exact pavement-triangle contact and replacement ground use the same banked sections. The surrounding terrain is adapted to the road surface; underlying terrain does not determine a bank angle.

## Operations, dependencies and settings

Run `sudo ./setup.sh` when upgrading. PHP/PostGIS still coordinate the work in the existing cancellable export worker. LAS/LAZ decoding is a single short-lived Python CLI process, not a web server or persistent runtime. GDAL already brings Python into the deployment. The installer installs only missing `python3`, NumPy and venv packages and uses Debian `python3-laspy`/`python3-laszip` where available. Otherwise it creates a private `vendor/lidar-tools` venv using Debian NumPy and the pinned binary wheels in `config/lidar-requirements.txt`; global pip packages are unchanged. Unsupported wheel architectures fail the installer probe explicitly rather than simulating decoding.

`BEAMNG_BANKING=0` disables acquisition/application. The default is enabled. `BEAMNG_LIDAR_PYTHON` optionally selects a local Python CLI; normally the installer chooses it. Credentials are unnecessary for the implemented provider. All requests are server-side to pinned HTTPS provider roots.

Defaults bound a banking attempt to four distinct surveys, 3,000 sections, 1,200 requests and 256 MiB total acquisition. A batch normally contains at most 64 sections; planning permits at most 512 nodes/hierarchy references and 20 million declared decoded points per batch. Batches exceeding those planning limits are bisected, with at most 128 batch attempts per survey. Individual nodes are limited to 16 MiB compressed and two million points; an oversized indivisible node remains unsupported. Each decoder independently enforces its 20-million-point cap, retains at most 1,024 points per section and writes at most 96 MiB of samples, under a 512 MiB Linux address-space ceiling. Only one decoder runs at a time and NumPy threads are limited to one. This changes the old per-survey node/point cap to per-batch bounds without increasing the whole-export byte/request/time allowances.

Acquisition and analysis still share a 600-second deadline checked during downloads, traversal, decoding and fits. Failed requests conservatively reserve their upper byte allowance, and transient node failures receive one bounded retry. Ancestor tiles and hierarchy pages needed by neighboring batches are downloaded once within the same job/survey. The cache cannot grow beyond the acquisition allowance and is discarded after the survey, including cancellation. Resource limits can leave part or all of an export unknown; they never shorten or reject the road itself. Finishing one batch does not promise that later sections will fit within the remaining allowance.

Banking sources are freshly downloaded into the existing private job workspace and discarded after analysis/job cleanup. Existing elevation, aerial, OSM and Mapillary resources retain the previously agreed **seven-day cache**. No cache/freshness policy for those sources changes. Normal ZIP expiry and cancellation/recovery cleanup remain unchanged.

Progress reports metadata verification, survey/batch identity, completed section counts, corridor-node downloads, decoding and application. Completed exports display a banking summary and a separate expandable **Banking details** panel:

- **Acquisition limited:** download/processing could not finish within resource limits, or the provider was unavailable. Completed batches remain usable; the unprocessed area was not judged inaccurate.
- **Metadata unverified:** collection dates or vertical units could not be verified consistently. That evidence cannot establish eligible banking, regardless of its apparent geometric quality.
- **Crown unsupported:** a significant fitted crown cannot be reproduced by the current single-plane road mesh. This is a geometry representation limit, not proof of bad LiDAR.

One unknown section can have more than one limitation. A rejected alternative survey does not label a section as crown unsupported when another survey supplied an accepted winner. Ordinary fit-quality exclusions, structures and alignment checks still apply. Old saved reports receive the same explanations where their recorded evidence permits; they do not gain new measurements or batch diagnostics retroactively.

`sweepline-report.json` and `build.log` retain selected/rejected evidence, dates, quality criteria, sample counts, uncertainty, checksums, acquisition limits, batch results and actual applied slopes. Provider/dependency failures retain the original road cross section with reasons in `banking.acquisition`. The report remains in the existing `beamng_exports.report` JSONB field; no schema change, installer dependency or destructive migration is needed.

## Verification

`tests/banking.php` covers fitting, grade/crown separation, outliers, coverage, units/dates, reconstruction, source selection/disagreement, design status, reversal, transitions, structures, alignment, spawn roll, terrain clearance and distinct limitation reporting. `tests/banking-acquisition.php` uses explicitly synthetic injected provider responses for adaptive batches, complete-versus-partial publication, shared-node reuse, global exhaustion, cancellation, metadata pagination/exact lookup and alias deduplication. Captured public work-unit records reproduce a real metadata match and protect against borrowing another survey's attributes. `tests/lidar-decoder.py` exercises actual compressed LAZ I/O, return/class flags and cross-batch ambiguity. `tests/banking-archive.php` checks the generated collision surface, physical vertex heights, spawns and build-log provenance. Native projection checks are in the disposable-PostGIS integration suite.

For a live diagnostic, create a JSON file with a bounded `sections` array. Each entry needs `center: [longitude, latitude]`, `bearing_deg` (clockwise from north) and `width_m` (original pavement width, not generated shoulders). Optional `reference_ratio`, `reference_url` and `reference_kind` annotate an independent reference; they are **comparison-only** and never become source evidence.

```bash
sudo -u sweepline php bin/banking-probe.php /path/to/reference.json > comparison.json
```

The diagnostic makes real requests, uses temporary private files and removes downloaded point clouds afterward. Automated geometric/package checks and real-data comparisons remain separate from actual BeamNG in-game verification. A fresh export is required; existing ZIPs are not rewritten.

See the [real-road verification record](banking-validation.md) for the initial USGS/reference comparison, reproduced samples, exact outcomes and its accuracy limitations.
