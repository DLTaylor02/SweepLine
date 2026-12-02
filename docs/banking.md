# Road banking in BeamNG exports

SweepLine estimates planar cross slopes from suitable USGS 3DEP airborne LiDAR samples. It compares evidence separately at short road sections and applies only accepted estimates. A quality score is a heuristic, **not a calibrated probability**. An accepted fit is not surveyed road engineering, and no measured-accuracy guarantee is made.

This first vertical slice covers the selected road and discovered opposite carriageways. Ramp and cross-road banking remains unknown; existing connected-junction grading is retained. No road, state, road name or coordinate has special production rules.

## Providers and verification

| Source | Access and coverage | License/cost | Implemented use |
| --- | --- | --- | --- |
| USGS 3DEP, public EPT mirror | [Coverage catalog](https://usgs.entwine.io/boundaries/resources.geojson), `https://s3-us-west-2.amazonaws.com/usgs-lidar-public/{project}/ept.json`; [format](https://entwine.io/en/latest/entwine-point-tile.html), [registry](https://registry.opendata.aws/usgs-lidar/) | US Government public domain; public mirror needs no credentials or subscription. Coverage and acquisition dates vary; it is not a complete/latest mirror of every USGS project. | Working catalog discovery, octree traversal, fresh bounded LAZ downloads, local decoding and section estimation. Only supported EPSG:3857 EPT/LAZ collections with verified metre vertical units are eligible. |
| USGS work-unit spatial metadata | [3DEP index layer 8](https://index.nationalmap.gov/arcgis/rest/services/3DEPElevationIndex/MapServer/8), `/query`; [metadata description](https://www.usgs.gov/3d-elevation-program/3dep-spatial-metadata) | Public USGS metadata, no key or per-request charge | Exact work-unit matching supplies collection dates, quality level and vertical CRS. Publication/file-name years are not substituted for collection dates. Ambiguous matches stay unknown. |
| Raw USGS LAZ requester-pays bucket | [USGS access instructions](https://www.usgs.gov/media/files/lidar-point-cloud-aws-requester-pays-instructions) | AWS credentials and requester charges | **Not used.** No paid fallback or AWS credentials are introduced. |
| Agency mobile surveys / SHRP2 RID | [RID documentation](https://ctre.iastate.edu/roadway-information-database-rid/) describes mobile cross-slope measurements in six study states. | An accessible documented public machine-readable feed, current access conditions and reuse permission were not verified. | **No mobile-survey connector is shipped.** Documentation of a dataset is not treated as a functioning acquisition service. |
| DOT structured engineering/as-built records | [FHWA structured report workflow](https://highways.dot.gov/federal-lands/cadd-support/ord-user-manual/23-physical-data.pdf), [Ohio CSV schema](https://tas.transportation.ohio.gov/CADD/OHDOT/Standards/OHDOT%20Utilities/Training/OpenRoads/ORD%20Design/Guides/OHDOT_ORD_Design_506_Superelevation.pdf) | Agency/project-specific access, status and reuse terms require verification | **No automatic agency connector is shipped.** A CSV schema alone lacks a verified existing-condition dataset and geographic station registration. Proposed designs cannot win; unvalidated OCR of scanned plans is not used. |

The shared `BeamBanking::choose` contract supports `measured`, `lidar-estimated` and `design-derived` evidence. This is a comparison interface, not a claim that three nationwide feeds exist. A future engineering connector must register stations and direction, normalize slope units, verify as-built status and dates, document uncertainties and licensing, and pass the same quality/disagreement gates. Design guidance based on speed/curvature is never a banking measurement.

## Acquisition and pavement selection

1. PostGIS transforms metre-spaced road stations and headings into the public mirror's coordinate system. Mercator's latitude scale is removed when measuring cross-road/longitudinal distances. Lane width remains in physical metres.
2. Stations are normally 20 m (66 ft) apart with 16 m (52 ft) analysis windows. Only mapped pavement interiors are sampled: at most 70% of road width, with at least 0.75 m excluded inside each mapped edge. Added BeamNG shoulders are not measurement areas.
3. Mapped unpaved surfaces, estimated structure spans/approaches and obvious vegetation/water in raw aerial samples are excluded. A neutral/dark aerial pixel is not proof of pavement. Imagery is never used to derive a bank angle.
4. Coverage polygons and holes filter surveys. Only octree nodes intersecting the corridor windows, including required ancestors, are downloaded. EPT nodes can extend beyond the corridor; only suitable interior points reach analysis. Incomplete acquisitions do not publish partial evidence.
5. The local decoder selects ground-classified, last-return, non-withheld, non-synthetic, non-overlap points with scan angles within 25 degrees. Ground classification includes more than pavement, so the geometric, imagery and fit checks remain necessary. Nearest-road assignment rejects ambiguous points between neighboring carriageways/hairpins.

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

Eligible evidence is ordered by measured quality and then recency, not simply provider category. A disagreement larger than the greater of 0.012 or the sum of the two uncertainty estimates yields **unknown**, not an average. Proposed designs and unverified as-builts are ineligible. Missing or rejected evidence is distinct from a measured zero slope.

## Geometry, structures and transitions

Accepted slopes alter the existing pavement's left/right vertex heights without changing XY, lane counts, widths, lane taper positions or centreline elevations. The existing COLLADA/TSStatic driving surface carries collision, visual normals, lane paint and tire-mark targets. No new BeamNG-specific object type is required.

Banking is fitted relative to oriented road geometry; reversed selections reverse its sign. Spawn lane height and roll follow the physical surface at both ends. Unknown sections stay at the existing default. Transitions reduce supported slope magnitudes with a 0.002-per-metre roll-rate limit; they never reverse the measured sign or carry a nonzero estimate through an unknown section. Observed and applied values, transition adjustments and source IDs are logged separately. Transition geometry is not presented as a new measurement.

Airborne ground returns are never used to bank bridge decks. Bridges, tunnels and 30 m (98 ft) approach zones retain existing cross sections. At-grade junction/merge areas and existing explicit section overrides remain protected. Deck banking would require independent deck-specific evidence and structure-aware validation; no such connector is currently supplied.

Native shoulder blending, sampled clearance, exact pavement-triangle contact and replacement ground use the same banked sections. The surrounding terrain is adapted to the road surface; underlying terrain does not determine a bank angle.

## Operations, dependencies and settings

Run `sudo ./setup.sh` when upgrading. PHP/PostGIS still coordinate the work in the existing cancellable export worker. LAS/LAZ decoding is a single short-lived Python CLI process, not a web server or persistent runtime. GDAL already brings Python into the deployment. The installer installs only missing `python3`, NumPy and venv packages and uses Debian `python3-laspy`/`python3-laszip` where available. Otherwise it creates a private `vendor/lidar-tools` venv using Debian NumPy and the pinned binary wheels in `config/lidar-requirements.txt`; global pip packages are unchanged. Unsupported wheel architectures fail the installer probe explicitly rather than simulating decoding.

`BEAMNG_BANKING=0` disables acquisition/application. The default is enabled. `BEAMNG_LIDAR_PYTHON` optionally selects a local Python CLI; normally the installer chooses it. Credentials are unnecessary for the implemented provider. All requests are server-side to pinned HTTPS provider roots.

Defaults bound a banking attempt to four surveys, 3,000 sections, 512 nodes per survey, 1,200 requests and 256 MiB total acquisition. Individual nodes are at most 16 MiB; failed requests reserve their upper byte allowance and transient node failures receive one bounded retry. Analysis allows 20 million decoded points per survey and 1,024 retained points per section, with 96 MiB maximum sample output, a 512 MiB Linux decoder address-space ceiling and one decoder at a time. NumPy threads are limited to one. Acquisition and analysis share a 600-second deadline checked during downloads, traversal, decoding and fits. These limits can leave part or all of an export unknown; they never shorten or reject the road itself.

Banking sources are freshly downloaded into the existing private job workspace and discarded after analysis/job cleanup. Existing elevation, aerial, OSM and Mapillary resources retain the previously agreed **seven-day cache**. No cache/freshness policy for those sources changes. Normal ZIP expiry and cancellation/recovery cleanup remain unchanged.

Progress reports discovery, corridor-node downloads, decoding and application. Completed exports display a banking summary; provider/dependency failures retain the original road cross section and give a reason in `banking.acquisition`. `sweepline-report.json` and `build.log` retain selected/rejected evidence, dates, quality criteria, sample counts, uncertainty, checksums, acquisition limits and actual applied slopes. The report remains in the existing `beamng_exports.report` JSONB field; no schema change or destructive migration is needed.

## Verification

`tests/banking.php` covers fitting, grade/crown separation, outliers, coverage, units/dates, reconstruction, source selection/disagreement, design status, reversal, transitions, structures, alignment, spawn roll and terrain clearance. `tests/banking-acquisition.php` uses explicitly synthetic injected provider responses for octree selection, freshness, budgets, cancellation and atomic publication. `tests/lidar-decoder.py` exercises actual compressed LAZ I/O and return/class flags. `tests/banking-archive.php` checks the generated collision surface, physical vertex heights, spawns and build-log provenance. Native projection checks are in the disposable-PostGIS integration suite.

For a live diagnostic, create a JSON file with a bounded `sections` array. Each entry needs `center: [longitude, latitude]`, `bearing_deg` (clockwise from north) and `width_m` (original pavement width, not generated shoulders). Optional `reference_ratio`, `reference_url` and `reference_kind` annotate an independent reference; they are **comparison-only** and never become source evidence.

```bash
sudo -u sweepline php bin/banking-probe.php /path/to/reference.json > comparison.json
```

The diagnostic makes real requests, uses temporary private files and removes downloaded point clouds afterward. Automated geometric/package checks and real-data comparisons remain separate from actual BeamNG in-game verification. A fresh export is required; existing ZIPs are not rewritten.

See the [real-road verification record](banking-validation.md) for the initial USGS/reference comparison, reproduced samples, exact outcomes and its accuracy limitations.
