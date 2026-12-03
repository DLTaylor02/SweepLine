# Banking verification record

This records the initial implementation checks for v0.197.0. Automated checks, live acquisition, an independent engineering comparison and BeamNG in-game testing are separate activities.

## Public real-road comparison

The independent reference is [NCHRP Report 774 (2014), Table 4, printed page 24 / PDF page 34](https://www.me.psu.edu/toboldlygo/Publications/Reports/nchrp_rpt_774.pdf#page=34). Site MD1 is I-68 westbound in Garrett County, Maryland, mileposts 5.5–7.0. The record gives a 6% maximum superelevation and a left curve. It does not publish exact original cross-section stations for matching individual airborne samples. The linked report is not redistributed.

The diagnostic acquired real public USGS EPT tiles for two OSM-aligned sections in that curve corridor. The successful run downloaded 20,026,404 bytes, made 20 requests and took about 16 seconds on the development machine. Coverage-polygon filtering excluded an adjacent survey whose bounding box overlapped the road but whose actual footprint did not. These timings describe this small test, not a whole-road performance guarantee.

The usable survey was `USGS_LPC_MD_Garret_Co_2014_LAS_2017`, quality level 2. USGS work-unit metadata reports collection from 2015-04-12 through 2015-05-04, with vertical CRS EPSG:5703. The name's 2014/2017 components were not substituted for the actual acquisition dates.

| Diagnostic pavement center (longitude, latitude) | Suitable points | Fitted cross slope | Fitted longitudinal grade | Residual RMS | Decision |
| --- | ---: | ---: | ---: | ---: | --- |
| -79.3801307, 39.6771973 | 132 | 6.284% | -1.663% | 0.0128 m | Unknown: fitted crown magnitude 0.664 percentage points exceeds the planar-ribbon gate |
| -79.3817159, 39.6762642 | 233 | 5.195% | -1.682% | 0.0224 m | Accepted LiDAR estimate; heuristic quality score about 71/100 |

The fitted values differ from the historical **curve maximum** by 0.284 and 0.805 percentage points. This is a corridor-level engineering comparison, not proof that either exact present-day station should equal the maximum. It does not validate the heuristic uncertainty as a statistical interval. Station registration, construction changes after the reference/survey and contemporaneous independent field measurements remain unresolved. Do not advertise a measured-accuracy claim based on this check.

The small public point samples and their source metadata are retained in `tests/fixtures/banking-reference.json`. The fixture has no production role. Its regression checks reproduce both the fit and the conservative rejection rather than weakening a threshold to force every section to bank. Additional initial probe locations were not used as reference validation because they did not match the documented curve.

## Automated checks

- Synthetic plane/crown/grade fits, outliers, sparse and one-sided coverage, units/dates and reconstruction checks.
- Shared selection across measured, LiDAR-estimated and design-derived evidence; disagreements, proposed designs and unknowns.
- Reversed orientation, bounded sign-preserving transitions, protected structures/junctions and shifted alignments.
- Raw-aerial vegetation exclusion, survey-polygon holes, corridor octree selection and full-resolution acquisition limits.
- Real LAS/LAZ decoding with classification/return/flag filters and a processing budget.
- Cancellation and atomic evidence publication; fresh downloads and temporary-file cleanup.
- Bank-aware native terrain/exact clearance, serialized COLLADA collision pavement, paint/decal targets, spawn lane elevations and build-log provenance.
- Native PostGIS station projection is covered by the disposable-database integration suite; that database suite requires a separate PostgreSQL/PostGIS environment.

The installed BeamNG v0.40.5 level files are inspected read-only for the existing TSStatic/COLLADA scene conventions. Banking changes vertex heights within that supported representation; it does not introduce a new scene class or rely on an undocumented MeshRoad banking property. Game files/assets are not modified or copied into the project.

**In-game banked-road handling has not been verified in this development session.** Generate a fresh export and review handling, terrain contact, paint, orientation and spawn clearance in BeamNG. Existing downloaded maps remain unchanged.

Completed locally: 1,817 offline PHP checks with zero failures; 200 main-interface, 39 BeamNG-interface and 8 region-interface checks; native compressed-LAZ filtering/budget tests; PHP/shell syntax and installer-hook safeguards. No actual Debian host installation or PostgreSQL/PostGIS integration run was performed in this session. The projection integration checks and native decoder CI step are included for the documented server/CI environment.

## Batched acquisition verification, v0.198.0

On 2026-12-02, the two supplied v0.197.0 archives were inspected read-only. The Frenchman Lake archive recorded accepted evidence for 189 of 355 sections. The Mount Rose archive recorded zero accepted sections: the Reno–Carson survey stopped at the combined node/point planning guard, and the fallback survey's collection dates/vertical units were unverified. These are acquisition/provenance outcomes, not a finding that the main survey's pavement was inaccurate. The user reported that the Frenchman Lake banking behaved as intended in-game; this is separate from an independent field measurement or calibrated-accuracy validation.

A live exact-name USGS query verified the fallback work unit `CA_NoCAL_Wildfires_B1_2018`: collection 2018-07-14 through 2018-08-20, quality level 2, vertical CRS EPSG:5703. The original geographic query did not return that work unit. The similarly named `CA_NoCAL_Wildfires_PlumasNF_B1_2018` has different dates and quality level and must not supply its metadata. Captured provider records are in `tests/fixtures/lidar-workunit-index.json`; production uses generic exact work-unit lookup, not a location-specific alias.

A subsequent live diagnostic used the supplied Mount Rose snapped geometry, 799 road-derived stations approximately 20 m apart and the recorded 8 m pavement width. It ran the real production acquisition/decoder/fit/selection path with the standard 600-second, 256-MiB and 1,200-request allowances:

| Survey | Complete batches | Sections assessed | Unique LAZ nodes | Individually accepted observations |
| --- | ---: | ---: | ---: | ---: |
| `USGS_LPC_CA_NoCAL_Wildfires_B1_2018` | 4 | 202 | 78 | 41 |
| `USGS_LPC_NV_Reno_Carson_QL1_2017_LAS_2018` | 13 | 799 | 729 | 218 |

Both surveys completed at full corridor resolution. Total acquisition was 243,404,495 bytes in 831 requests, taking 410.12 seconds on the development machine. The Reno–Carson survey exceeded the former 512-node survey cap while every individual batch remained bounded. Exact work-unit lookup recovered the fallback metadata. Selection accepted **228 distinct sections**, with **571 unknown**; overlapping surveys are not counted as additional road sections. Most remaining exclusions involved substantial crown, with sparse coverage, quality and strip-agreement failures also recorded. No fit thresholds were weakened.

This diagnostic validates acquisition and comparison, not a regenerated playable map or bank-angle accuracy. Stations/headings were derived from the supplied snapped geographic geometry; it did not rerun PostGIS projection, aerial exclusion or final protected-structure/junction/alignment checks. A normal export can apply fewer sections after those checks and transitions. No archive or game file was modified, and a fresh v0.198.0 export still requires in-game validation.

Automated verification exercised 1,838 offline PHP checks, including generated-map regressions. The existing region-file cleanup test initially could not write its fixture under the workspace sandbox; its 16 checks passed when rerun with the required directory access. The updated acquisition suite's 25 checks also passed separately, alongside 200 main-interface and 41 BeamNG-interface checks and native compressed-LAZ cross-batch ambiguity/filter/budget checks. No Debian deployment or PostgreSQL/PostGIS integration run was performed for this patch.
