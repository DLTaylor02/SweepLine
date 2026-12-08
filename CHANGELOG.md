# SweepLine changelog

Every commit is a release. Versions are maintained explicitly in VERSION; there is no separate release or publishing step. The notes below summarize changes across the commit history. Working-tree edits become released when committed.

## Commit release notes

- **0.201.1:** Update the release test to check the version in the shared header and verify contextual browser titles for each page.

- **0.201.0:** Show the current page, active search or selected road in the browser tab title.

- **0.200.0:** Use one measured pavement-contact pass for dual-carriageway medians and shoulders. Keep fitting native terrain and refine local gaps or intrusions with conforming triangles, graded joins and shared vertex normals. Preserve the existing terrain resolution, divider walls and tunnel openings. Add coverage for narrow medians, edge heights, structure ownership and mesh seams. Remove BeamNG queue-count limits, retain completed ZIPs for 24 hours and reuse an owner's matching same-version download.

- **0.199.3:** Restore candidate eligibility checks before overlap consolidation, retaining the final combined-result check. An ineligible overlapping extension can no longer hide a qualifying shorter road. Preserve contained-alias deduplication and existing search bounds without adding a recovery pass. Missing-road diagnostics distinguish pre-consolidation exclusions from combined-result failures. Add API selection regressions; individually ineligible pieces no longer combine to meet filters, matching the earlier selection behavior.

- **0.199.2:** Stop counting unmatched geometry vertices as uncertain traffic controls when consolidating overlapping roads. Retain node-association gaps separately and reduce the control confidence contribution instead; preserve mapped-stop filtering and deduplication. Version combination-cache keys so previous artificial counts are recomputed. Show original and combined road metrics separately in missing-road diagnostics, including actual stop counts and filter limit. Add consolidation and diagnostic regressions; saved historical snapshots remain unchanged.

- **0.199.1** fixes BeamNG exports where a ramp joins a through bridge at a shared OpenStreetMap node. The exporter estimates the full through deck from mapped land approaches and uses its junction elevation to anchor the connected bridge spans. It checks grade and terrain clearance and records the shared elevation in the build log.

- **0.199.0:** Fix rejected LiDAR banking fits aborting BeamNG export with “Inf and NaN cannot be JSON encoded.” A singular shifted alignment probe now records unavailable sensitivity/uncertainty as null with an explicit rejection reason, rather than infinity. Reject non-finite numerical fits and normalize invalid shared-contract metrics before retaining rejection diagnostics. Preserve default cross sections and strict JSON encoding; add narrow-coverage, selection and build-log serialization regressions. No road-specific rules or quality-threshold changes.

- **0.198.0:** Acquire road-banking LiDAR in bounded, adaptively split batches instead of rejecting an entire large survey. Publish only complete, validated batches and retain them when later batches fail or reach global limits; reuse shared tiles within the job and preserve cross-batch carriageway ambiguity checks. Paginate USGS metadata and query unresolved exact work-unit names outside the initial spatial response; accept equivalent footprint records, reject conflicting metadata and deduplicate catalog aliases. Show distinct acquisition-limited, metadata-unverified and crown-unsupported explanations in the export UI and build report. Preserve fit thresholds, structure/default behavior, cancellation, fresh banking downloads and other resources' one-week cache. Add batch, metadata, native decoding and UI regressions; no installer dependency or database migration is required.

- **0.197.0:** Add a functional, bounded USGS 3DEP EPT/LAZ road-banking pipeline with real coverage discovery, verified work-unit dates/vertical units, local pavement-interior decoding and robust grade/bank/crown separation. Compare confidence per section with explicit unknowns, source disagreement and design-status gates; record provenance, rejections, uncertainty and applied transitions. Apply accepted planar slopes to selected/opposite roads using existing collision pavement, paint, spawn and bank-aware terrain paths; protect structures/junctions and retain existing defaults for unsupported crowns or missing evidence. Add cancellable preparation messages, completed-export summaries, safe installer-managed decoder dependencies, synthetic/native/archive/projection checks and provider/limitation documentation. No mobile/as-built network connector or measured-accuracy claim is implied. Fresh banking reads preserve other sources' one-week caching; fresh exports require in-game validation.

- **0.196.0:** Set new BeamNG exports to 18:20 (6:20 PM) in both startup and runtime clock fields, retaining paused time progression. Update the clock regression check and documentation.

- **0.195.0:** Set new BeamNG exports to 18:10 (6:10 PM), updating both startup and runtime clock fields while keeping time progression disabled. Update the generated-archive clock check and documentation. Regenerate older exports to use the new default.

- **0.194.0:** Consolidate compatible overlapping AI road traces after navigation compaction, aligning waypoint segmentation and removing duplicate links while retaining branches, travel directions, lane counts and routing attributes. This prevents redundant parallel paths from triggering BeamNG v0.40's lane-data comparison failure during map loading. Keep pavement, terrain, materials and scenery unchanged. Record physical-overlap counts, measured navigation offsets and final graph sizes. Add overlap, reversed-lane, metadata, genuine-loop, grade-separation and archive-pipeline regressions; replay the supplied failing graph and retain every original directed traversal. Fresh in-game loading validation remains required.

- **0.193.0:** Keep native roadside terrain and its material blending wherever the final terrain already meets pavement. Select replacement mesh cells from measured exposed-edge gaps over 10 cm or terrain intrusion, with a bounded transition ring that matches quantized native heights at every outer boundary. Hold pavement contact through transition rings and cells enclosed by existing patches; use consistent tolerance for nearly coincident clipped edges. Preserve tunnel/median patch ownership and local support for nearby roads at different heights. Retain road geometry, junction grading, paint and DDS packaging. Record selection reasons and retained/required/transition cell counts; add focused native retention, grade, coverage, seam, quantization and structure-ownership regressions. Replay supplied simple-road and highway archives without modifying them. Fresh exports require in-game validation.

- **0.192.0:** Extend road-paint visibility with soft alpha-aware DDS mips and blended, depth-writing markings using a low transparency cutoff; retain the fast DDS loading path and opaque stock asphalt/tire-mark surface. Correct paint placement by grouping every approach at shared road-network nodes: clear ramp-to-street and crossroad intersections, retain shallow one-way/highway merge markings, and preserve the far edge of T junctions. Fit continuous context-road section heights to nearby same-level pavement before clipping, smooth corrections along the road, preserve shared junction cores, and blend approaches over 100 ft. Weld exact boundaries without the former four-metre interior vertex warping that created ramp ribs. Keep selected-highway geometry, mapped XY and lane widths; retain tunnel profiles and grade-separation checks. Record grading/paint diagnostics and add focused intersection, sparse distant-mip and ramp-surface regressions. Replay the supplied archive without modifying it; fresh in-game validation remains required.

- **0.191.0:** Suppress textured and geometry-based lane paint inside actual at-grade ramp/crossroad junction openings, including ramp reconnections, without changing driving/collision pavement. Preserve the opposite edge of T junctions and ordinary collinear road continuations. Check signs, fences and other roadside objects against compact indexed final pavement tops, merge aprons, connectors and overridden edges; retain elevation checks and the ramp-only sign relocation rule. Package deduplicated BC3 sRGB road-marking DDS textures with complete alpha-aware mip chains instead of requiring game-side PNG conversion. Retain the v0.184 asphalt/paint material settings, stock asphalt, tire-mark targets and collision geometry. Add focused placement/paint/DDS regressions and whole-archive texture resolution checks; audit the supplied export. In-game loading time remains to be validated on a fresh export.

- **0.190.0:** Fix exact road-edge terrain refinement exhausting serialization headroom on large exports. Spool pavement geometry to a private temporary file and replace the whole-map PHP cell index with compact 32-cell tiles. Budget material preparation and serialization together before allocating face batches, reclaim released allocator caches, and serialize one batch at a time. Feed pavement sources lazily and close the workspace on success or cancellation. Preserve geometry, classification masks, structure exclusions and collision coverage. Add a constrained-heap regression that reproduces the previous failure and now completes more than 10,000 cells with 50 MiB already resident in a 96 MiB worker; compare old/new geometry and masks during verification.

- **0.189.0:** Grade connected at-grade junctions across their full pavement width, with regularized shared planes, bounded approach blends and protected structure anchors. Clip and weld child/neighbor ribbons against compact final collision tops rather than stale raw parent ribbons; keep paint and terrain contact consistent. Add bounded paved merge aprons without narrowing the selected road and refresh actual barrier/marking openings. Refine affected native ground cells at exact pavement boundaries using the existing terrain palette, top-only collision and file-backed batches; preserve existing tunnel/median replacements and exclude bridge/tunnel decks. Record grading, apron, collision and ground refinement diagnostics. Add location-independent geometry, geographic-translation, seam, material, area-coverage and structure-exclusion tests. No production road-name, coordinate or region-specific rules.

- **0.188.0:** Preserve the original junction attachment when refreshing shared network lane widths. Projecting a trimmed ramp surface start onto its parent moved the attachment and emitted a false return shortcut along existing highway navigation, triggering BeamNG v0.40's nil-lane comparison during map optimization. Refresh width at the original attachment instead; retain connected lane tapers. Add trimmed-ramp preparation and navigation regressions and replay the supplied failing archive without modifying it.

- **0.187.0:** Smooth lane widths and divider paths across connected interchange road sections instead of tapering each edge in isolation. Preserve original OSM orientation when graph traversal reverses a section, correcting one-way direction and asymmetric lane attributes. Pair only verified same-road continuations using shared OSM nodes, name/reference or way identity, classification, direction, geometry and elevation; leave ambiguous forks separate. Preserve mapped centerlines and bridge-aware taper timing, refresh junction footprints and parent/obstacle profiles before geometry/terrain shaping, and record transition counts. Replay the supplied interchange geometry and add production-path, reverse-direction, bridge, fork and order-independence regression coverage.

- **0.186.0:** Check mapped roadside furniture against all exported pavement, including ramps and opposite-carriageway roads. Move conflicting point objects to a bounded clear roadside position, keep cables attached to moved supports, and record original coordinates and displacement. Omit fence/wall/hedge segments that cross pavement instead of moving their mapped paths. Preserve intentional railway/crossing geometry and the ramp-only sign relocation rule. Add multi-road placement regressions.

- **0.185.0:** Restore v0.183 nearest-centerline native terrain blending and mapped interchange centerlines after the v0.184 ramp/support regression; stop adding absolute section overrides to ordinary interchange roads while retaining existing explicit merge overrides. Keep paint and actual bridge-wall opening fixes. Synchronize bridge-boundary lane transitions so widening finishes before a wider deck and narrowing starts after it. Check primary, opposite and network bridge supports against every exported lower road and vehicle clearance envelope; omit obstructing piers. Relocate mapped sign assemblies only when overlapping ramp pavement, require the new position to clear all roads, retain source coordinates and panel spacing, and record displacement. Add regression coverage and audit the supplied archive; full in-game validation remains necessary.

- **0.184.1:** Validate the native courtyard result before accessing holes or roof faces, so unexpected topology output produces an actionable version/database diagnostic instead of an undefined-key/count fatal error. Retain strict original-error propagation and the GEOS-capable PostGIS CI service from 0.168.1. Print the tested version and commit in CI to distinguish older workflow runs.

- **0.184.0:** Preserve exact pavement cross-sections when adding junction marking cuts; apply travel-left lane anchoring to interchange roads with fixed mapped endpoints and remapped structure stations. Preserve through-lane paint at ramps, retain yellow median edges, and render side-road taper lines. Separate RGBA alpha-tested lane paint from stock asphalt shading without adding collision/decal targets. Derive bridge-wall openings from actual at-grade pavement contact on both sides; clip ramp walls overlapping highway pavement by wall height. Resolve native shoulder ownership by paved footprint, with nearest-station grade ties and structure protection retained. Add focused geometry/paint/support/opening regressions and document remaining in-game validation.

- **0.183.0:** Reduce native BeamNG waypoint loading pressure by compacting only redundant AI/minimap path interiors after all carriageway connections are built. Preserve endpoints, junctions, cycles, sharp reversals, direction and routing-attribute transitions; bound lateral/vertical/radius error and newly merged spacing. Rendered/collision pavement and non-navigation objects are unchanged. Record optimization diagnostics and test geometry/topology constraints; verify every original directed edge of the supplied failing archive is represented. In-game loading confirmation remains required after the v0.182 grouping-only attempt failed.

- **0.182.0:** Address large BeamNG level loading failures by replacing the single oversized scene file with bounded native SimGroup files and hierarchical indexes. Preserve all object data, waypoint names and navigation connections; retain root environment/spawn objects and flat small scenes. Record scene loading layout, verify large hierarchical scenes and update archive checks to read nested groups. The supplied archive's 27,174 objects and 23,850 navigation segments are retained; in-game loading confirmation remains required.

- **0.181.0:** Reconcile approach-estimated tunnel floors with overlying mapped pavement before terrain shaping, retaining clearance, roof thickness, XY and distant approach anchors. Reprepare connected roads after fitting; reject excessive adjustments or grades. Allow bounded cover corrections only above actual outer roofs, with overlapping-tunnel protection and no deep residual excavation. Record fitting/correction metrics; add generic and anonymized measured two-bore regressions.

- **0.180.0:** Fix reproduced underpass terrain failures caused by freezing ground beneath elevated bridges. Ordinary rendered pavement may lower bridge-ground vertices only when below every covering bridge underside; tunnel cover and same-level structure constraints remain frozen. Preserve road/deck geometry and clearance tolerances, record underpass corrections, add offline --repair replay and anonymized measured plus generic stacked-structure regressions.

- **0.179.0:** Automatically capture bounded terrain-clearance diagnostic ZIPs for failed BeamNG exports. Include local terrain, broad/exact protection flags, actual visible pavement and nearby structure segments, selected coordinates and version; exclude configuration/credentials. Add owner-only Download diagnostic ZIP links with 24-hour expiry, maintenance cleanup and an offline replay CLI. Add capture/replay, secret-exclusion, frontend and native access/retention tests.

- **0.178.0:** Align interchange terrain validation and repair with the actual clipped, height-welded collision pavement instead of original ribbon edges. Share the pavement builder's geometry without mesh serialization, exclude mapped structure intervals, audit triangle/cell intersections and use the same contact surface in late repair. Preserve exported road geometry and protection checks. Add a regression where removed original pavement remains beneath protected ground while all visible pavement is clear.

- **0.177.0:** Allow bounded mixed-cell terrain contact corrections when editable vertices have small interpolation weights, instead of rejecting every such contact. Preserve frozen structure vertices, road geometry and clearance tolerance; reject corrections that would require deep inverse-weight cuts. Record small-weight correction counts and add safe/unsafe boundary regressions.

- **0.176.0:** Repair interchange terrain contacts blocked by coarse structure-mask padding before rejecting a connected edge. Reuse exact corridor/structure-footprint contact correction, retain road geometry and actual bridge/tunnel support, recheck clearance, and record repair diagnostics. Remaining conflicts identify OSM way, chainage and overlap height. Add padded-mask and genuine protected-conflict regressions.

- **0.175.0:** Remove bridge-count limits for individual roads and the combined highway/interchange export. Do not replace them with a total bridge-length budget. Retain individual structure validation and add a regression accepting seventeen valid spans.

- **0.174.0:** Fix dense legacy refreshes hitting the combined 30,000-way cap after successful downloads. Keep source tiles as separately bounded imports, validate them without activation, verify their complete coverage and atomically switch all replacement regions together. Preserve original coverage on any child failure, mark replaced parents split, scale child continuity halos, split oversized responses immediately and retain per-import/storage limits. Add over-30k acquisition and native activation/rollback regressions.

- **0.173.0:** Make full-region refresh acquisition resilient to transient provider failures: cancellation-aware 5/10-second retry waits, proactive subdivision of large requests, adaptive subdivision after repeated failures, bounded request counts and streaming OSM-identity deduplication. Validate the complete merged extract before normal atomic import; preserve active data on any failure. Record piece/request/split counts and add deterministic retry, merge, cancellation and outage regressions.

- **0.172.0:** Fix missing bridge-approach connectivity caused by dropping non-link OSM ways shorter than 15 metres. Retain short mapped motor-road segments, and automatically refresh obsolete regional datasets from complete fresh OSM extracts through the normal atomic importer before BeamNG network matching. Preserve active data on provider/validation/import failure, retain tile continuity halos, record refreshed source hashes, and reuse current topology versions. Add real-import refresh/rollback and source validation regressions.

- **0.171.0:** Prevent ramp/receiving-road context budgets from cutting through bridges or tunnels; retain the complete mapped structure pieces and 80 metres of connected finish approach, subject to existing map/geometry limits. Use known finish-carriageway connections for approach sampling, allow sharp connected junctions, fix 2D approach lookup warnings, and report missing approach lengths/OSM way IDs without blaming highway selection endpoints. Add bridge-boundary regressions and report the structure preparation activity in export progress.

- **0.170.0:** Include mapped bridges and tunnels in ramp/receiving-road networks using the existing approach-based estimators. Protect structure geometry/terrain, sample connected approaches, generate bridge undersides/barriers/piers and tunnel interiors/openings/fixtures, preserve grade-separated pavement/paint and leave bridge-junction barrier openings. Record network structure diagnostics and fail explicitly for unsupported estimates. Add geometry and complete-ZIP regressions.

- **0.169.0:** Build shared connected interchange graphs across both carriageways, follow forks and internal-way junctions, retain loops/rejoins, and replace the road-wide ramp allowance with per-path limits. Continue receiving roads across OSM ways, preserve network edges through terrain preparation, weld shared junctions and expose explicit resource/completeness failures. Recover tiny ramp connectors in existing imports. Add graph, terrain, navigation and ZIP regression coverage; mapped ramp structures remain an acquisition limitation.

- **0.168.1:** Fix courtyard capability detection by testing triangulation rather than function presence. Use a GEOS-capable PostGIS CI image, fail native topology tests with the original database error, record safe rejection stages/SQLSTATE, and bypass unnecessary empty geometry subtraction for courtyard-only footprints. Reserve a fair share of the unchanged ramp geometry budget for each carriageway, carrying unused capacity forward. Replace concatenated export warnings with a short status and expandable, deduplicated notices. Preserve detailed build-report diagnostics; terrain/fork reconstruction limits are unchanged.

- **0.167.0:** Fix missing highway ramps by including OSM link-road classes in regional density/download queries and XML ingestion. Automatically supplement legacy active regions before BeamNG ramp discovery, preserving existing roads/candidates and retrying incomplete supplements. Add import-job coverage markers, ingestion diagnostics and actual-import/backfill regression tests.

- **0.166.0:** Extend BeamNG highway context along mapped ramps across OSM way IDs and add 600-foot receiving-road arms. Support shallow curved ramp joins, parent-aware pavement/terrain/minimap connections and pre-download square terrain expansion. Preserve mapped direction/access and report missing data, unsupported structures, forks and geometry budgets. Add synthetic geometry/archive and native PostGIS coverage.

- **0.165.0:** Retain complete building footprints when any part intersects the 200-foot roadside corridor. Add optional Mapillary panorama-informed facade color/material matching with two-view agreement, explicit OSM precedence, seven-day private resource caching, bounded acquisition, cancellation, failure fallbacks and per-image attribution. Record matching/rejection diagnostics and preserve generic appearance where evidence is insufficient; direct facade projection remains future work.

- **0.164.0:** Improve mapped OSM buildings with measured heights and floor counts, raised building parts, pitched roofs and orientation, explicit facade/roof materials and colors, open multipolygon courtyards and parent/wing footprint replacement. Preserve generic fallbacks and record attribute provenance, inherited values and unsupported geometry in BeamNG reports/build logs. Add offline mesh and native PostGIS regression coverage.

- **0.163.0:** Style recognized sign families with warning/construction diamonds, regulatory speed numerals, advisory values, red prohibition symbols and green/blue/brown guide/service/recreation panels. Add fitted font hierarchy and wider guide meshes; retain generic fallbacks, source provenance and unchanged sign locations/facing.


- **0.162.0:** Enable collision for OSM/Mapillary roadside solids and signs. Use inspected stock collision meshes where available, visible geometry for generated solids and the stock bus-stop sign, and separate generated collision/visual batches without increasing primitive budgets. Wires and thin parking/crossing overlays remain non-colliding; road/terrain geometry is unchanged.


- **0.161.0:** Rotate small utility pole models by 90 degrees while preserving truss towers. Render signs at 512×512 with antialiased TrueType lettering, readable wrapped class labels and corrected vertical Collada UV mapping. Install the Debian DejaVu font package when missing; preserve sign facing and placement.


- **0.160.0:** Request Mapillary data through small corridor-clipped bounding boxes, prioritizing tight bends while covering both 200-foot roadsides along the full exported road, remove fixed acquisition time/page/raw-feature cutoffs, and process/project/filter each page without retaining all raw responses in memory. Keep existing rendering limits and report acquisition completion, excluded classes and render omissions separately. Normalize additional applicable positioned point classes when supplied; continuous guardrail and other path geometry remains dependent on OSM.


- **0.159.0:** Allow seven active BeamNG exports per user, including the running job. Show live shared-queue positions with the running export counted first; retain the existing 20-export shared-host limit, duplicate-request reuse and serialized processing.


- **0.158.0:** Add optional server-side Mapillary Graph v4 map-feature acquisition for traffic signs, utility poles, streetlights, benches and bollards. Add bounded corridor requests, pagination, retries, cancellation, one-week caching, OSM-preferred duplicate matching and provider attribution/diagnostics. Add SuperAdmin-only Manage controls to save/replace/remove the private token without returning its value to the browser. Requires a private access token; raw detections and unsupported line geometry are not reconstructed.


- **0.157.1:** Accept mapped sign labels beyond the initial whitelist, split compound tags into adjacent panels, infer missing curve handedness from approaching road geometry, and retain generic labeled faces where exact artwork is unavailable. Record original tags, rendered faces, panel positions and inferred direction.


- **0.157.0:** Infer missing sign facing from the side of the associated road, serving traffic with the sign on its right. Preserve explicit OSM facing, one-way checks and ambiguous-association safeguards; report inferred orientation separately.


- **0.156.2:** Fix missing statement terminators in all three roadside Overpass query unions, confirmed by export (48) parser diagnostics. Add regression checks for each query group.

- **0.156.1:** Split mapped roadside acquisition into independently retried utilities, barriers/rail and amenity requests. Preserve successful groups on partial failure, retry malformed JSON responses, and expose safe failure reasons and per-group outcomes in progress and build reports. Shorten BeamNG export UI notices while retaining actionable warnings and full diagnostics. Restore the v0.147.4 asphalt material by removing the detail-map shader feature introduced in v0.152.0 to address the reported tire-mark regression; in-game confirmation remains pending. Preserve bounded Overpass HTTP 400 parser diagnostics and query fingerprints in roadside build reports.

- **0.156.0:** Fetch mapped utility supports/lines, streetlights, barriers, railways/crossings, milestones, bus stops, shelters, benches and parking footprints near BeamNG roads. Prefer fitting base-game models and stock hedge vegetation, with bounded generated fallback geometry and limited working lights; retain source IDs/dates and report unsupported geometry. Preserve source placement and existing collision; generic model dimensions, cable sag and rail details remain estimates.

- **0.155.0:** Add state-independent OSM physical roadside-sign acquisition and conservative BeamNG placement for explicit US curve/turn warnings, chevrons, stop/yield and encoded speed-limit faces. Require mapped coordinates and absolute facing; skip ambiguous types, centerline positions and unresolved mounting. Generate generic signs/posts and report source dates, omissions and provider failures without inventing sign locations.

- **0.154.0:** Add centralized material-specific exposure/chroma limits for grass, forest floor, soil, gravel, rock, stone and sand. Preserve aerial variation while preventing extreme photo hues from overwhelming natural material palettes. Keep the existing multi-scale shadow heuristic, classifications, approved asphalt and geometry unchanged; this is the next terrain-refinement pass, not complete lighting reconstruction.

- **0.153.0:** Reduce the broad asphalt color blend and add sparse deterministic mottled wear patches to the long-scale field after reviewing Mount Rose export (44). Retain the approved stock asphalt PBR maps, independent paint and reduced repetition; leave terrain shading unchanged. Add wear coverage and blend-strength checks.

- **0.152.0:** Add subtle long-scale asphalt color variation independently of the approved stock surface, normal/roughness detail and lane paint. Blend local terrain tint with broader neighborhood illumination to soften baked aerial shadows while retaining surface classifications. Record the Mount Rose archive review and add material/shading regressions; in-game appearance still requires validation.

- **0.151.0:** Look for bridge approach continuations across name/reference changes instead of excluding those roads before topology checks. Still require a unique connected, direction-compatible continuation; nearby unrelated ways must meet at existing vertices rather than crossing an endpoint mid-edge. Report required/followed approach distances on rejection and add renamed-connector and crossing regressions.

- **0.150.0:** Extend BeamNG selections along unambiguous, direction-compatible locally mapped continuations when bridges lack endpoint approaches. Bound additions to 300 m per end, retain all structure validation, recalculate map bounds and actual exported endpoints, and record requested geometry plus extension distances. Reject gaps/forks rather than inventing road geometry.

- **0.149.0:** Handle small bridge DEM/profile disagreements with a bounded grid-aware allowance (0.15–0.50 m) and smoothly tapered deck correction rather than rejecting every discrepancy above 0.15 m. Retain grade, clearance and substantial-conflict rejection; record estimated corrections in raster provenance for both carriageways. Add synthetic regression coverage without road-specific rules.

- **0.148.0:** Use the supplied PNG logo in the shared web header and README, with responsive sizing and dark-theme contrast. Use the supplied ICO favicon with a cache-versioned icon link.

- **0.147.4:** Fix BeamNG submissions failing before enqueue because the search service held the BeamNG admission advisory lock for its entire lifetime. Give the search worker a distinct lock and name the export admission/maintenance keys. Add independent-connection PostGIS regression coverage and a quick lock-identity guard.

- **0.147.3:** Isolate History fixtures across native and HTTP integration suites. Clean the search-job test's owned History entry in finally, assert cleanup, and reset only the authenticated HTTP fixture owner's History through its CSRF-protected API before history checks. Fix the shared-database history-count failure without changing application behavior.

- **0.147.2:** Allow nonzero patch versions in the shared application validator, fixing startup/export failures with 0.147.1. Add regular/patch and malformed-version regression cases; document explicit patch-release numbering.

- **0.147.1:** Make HTTP CI failures explicitly report the last request, completed-check count, exception location and transport/JSON response metadata to stderr. Force CLI error visibility so a failed HTTP run cannot be represented solely by server access logs. The provided truncated failure log does not establish an application root cause.

- **0.147.0:** Update offline native integration providers to answer density preflight separately from geometry downloads, preventing unintended subdivision and cascading queue failures. Cover count deadlines and early dense-area subdivision; check diagnostic source eligibility separately from the actual consolidated selection explanation.

- **0.146.0:** Preflight regional road density with a bounded count-only provider request and split dense areas before geometry download/import. Persist favorite thumbnail backgrounds in the search service with retries, serve a lightweight route fallback immediately, and refresh pending thumbnail cards without depending on regional task success.

- **0.145.0:** Save Discovery favorites through the durable owner-scoped worker queue with progress and explicit failures. Defer optional thumbnail basemap work until viewing; preserve synchronous API compatibility.

- **0.144.0:** Replace speculative missing-road explanations with actual discovery pipeline outcomes: pre-analysis candidate cap, missing profile scores, consolidated-road filter failures and final ranking limits. Keep original candidate eligibility separate from the selected consolidated road; trace the same discovery pass without relaxing filters.

- **0.143.0:** Run missing-road diagnosis through the durable search queue instead of PHP-FPM, with stage reporting, owner-only polling, cancellation and explicit UI failures. Reuse the existing dedicated search service and admission limits; diagnostics remain read-only and never schedule imports.

- **0.142.0:** Queue web discovery outside HTTP deadlines with owner-scoped progress/results, duplicate pending-request suppression, bounded admission, explicit failure stages and Manage cancellation. Add an independent hardened PHP search service so downloads/exports cannot monopolize discovery. Reconnect to the saved job after navigation; save History snapshots from the worker. Add migration 022 and frontend, HTTP and native PostGIS regressions.

- **0.141.0:** Hide split parent areas from the region management map and sidebar before result limits are applied, leaving discrete child regions selectable. Add a native database regression covering both imported and queued-only split parents.

- **0.140.0:** Add SuperAdmin Manage Region data map with queued, active and imported coverage, region filtering, storage estimates and priority refresh. Add scoped, resumable discard batches with cancellation, shared/external file protection and explicit failure status; preserve validated coverage during refresh. Add migration 021, worker integration, frontend/guard tests and native database/authorization regressions for CI.

- **0.139.0:** Resolve legacy History parameter links to saved entries without silently rerunning discovery; retain explicit fresh-search actions and clarify HTTP 504 errors. Reduce fresh-search database work by restricting coverage aggregation to overlapping regions, adding active coverage index 020, and moving combination-cache eviction to worker maintenance. Add legacy-link, filter-equivalence and timeout UI regressions; production timeout cause remains unverified.

- **0.138.0:** Persist owner-scoped search result snapshots and open History without rerunning discovery or data preparation. Update the same snapshot during active polling; label partial/legacy entries, provide a separate fresh-search action, retain saved road metrics on selection, and add bounded storage plus additive migration 019. Add service/frontend regressions and HTTP ownership checks. Reuse an owner's existing history entry for identical normalized search filters regardless of its age, replacing the ten-second duplicate window. Fresh searches update that entry's result snapshot; different filters remain distinct. Add aged-entry/default-normalization and different-radius HTTP integration regressions.

- **0.137.0:** Show persistent discovery-map alerts for search API, result rendering, map update, preparation and history-restoration failures; preserve HTTP status on unreadable server responses. Add immediate cached-search/replay and failure/retry regressions. Report queued, running, retrying and possibly stalled preparation with explicit partial-result warnings; the reported production incident was traced by the operator to unfinished preparation and resolved by retrying its job.

- **0.136.0:** Select neutral stock rocks with matching distance appearances on neutral ground, preserving red Utah rocks on warm ground and avoiding unnecessary mesh-only tinting. Extend the asphalt repeat to 48 m while retaining 12 m paint repeats, 3 m dashes and 9 m gaps; add native palette and paint-period regressions.

- **0.135.0:** Explicitly activate both pavement PBR layers so lane paint renders above the approved stock asphalt. Add a regression assertion for the native activeLayers setting.

- **0.134.0:** Replace the excessively damaged asphalt base with the subtler stock AsphaltRoad variation material, including matching normal and roughness maps. Retain independent lane paint and existing road geometry.

- **0.133.0:** Use stock worn asphalt as the pavement base with independently masked lane paint, preserving road geometry and decal reception. Improve grass with clustered patch infill, muted-green eligibility and mixed short/tall stock clumps within the existing budget. Inspect Mt Rose (38), replay its packaged terrain/imagery, and add paint-mask/grass regressions.

- **0.132.0:** Densify stock forests in canopy areas, add bounded stock grass groundcover, shade Utah boulders using the local palette with map-exit restoration, fit stock steel guardrails to mapped runs, and add stock PBR asphalt detail beneath existing lane markings. Preserve validated pavement and terrain geometry; add focused placement/material and complete-archive checks. Stock assets remain game-owned references; fresh exports need in-game appearance and performance validation.

- **0.131.0:** Add native forward/reverse BeamNG time-trial events at the exported Start/Finish arches, with standing starts, player-vehicle selection, road-following checkpoints and recoveries. Preserve preferred names, aliases and export orientation; package event metadata through the file-backed ZIP writer. Add native reference/orientation and complete-archive tests; document in-game validation and short-course limits.

- **0.130.0:** Recover river components with bounded local slope fitting instead of a blanket 5% cutoff; estimate river ribbon depth at 3 m and allow bounded matching bed clearance while preserving lakes and road support. Align BeamNG progress with thirteen current phases, persist the last phase/activity through failure, cancellation and worker restart, and retain stopped bars when reopening a road.

- **0.129.0:** Include USGS waterbody connectors in river profiles; fit disconnected components with robust local elevation filtering. Render supported rivers as mapped-bank native ribbons and blend adjacent terrain to the waterline, preserving road/tunnel support and existing lake rendering. Add per-feature rejection/object diagnostics and river/shore regressions.

- **0.128.0:** Reduce BeamNG export memory: file-backed ZIP entries, streamed build logs, and earlier release of terrain masks, imagery and serialized meshes. Add constrained-memory diagnostic tests and heap measurements to reports. Replace vertex-driven water patches with adaptive coalesced coverage so complex lakes and long rivers fit the existing object budget; replay supplied lake/river archive geometry without location-specific rules.

- **0.127.0:** Print the deployed application version as the final installer output line, using the installed VERSION through the existing version command. Add automatic full-square USGS/OSM water discovery to BeamNG exports, native bounded water with island preservation, estimated beds/profiles, road and tunnel protection, seven-day resource caching, provenance and regression coverage. Version intentionally held for this addition.

- **0.126.0:** Coordinate both carriageways at shared-road splits and merges: align the returning lanes to their directional half of the receiving pavement, preserve markings over clipped overlap, and keep verified traffic links. Add combined-surface lane-width, coverage and marking regressions; preserve fully divided highway behavior and structure protection.

- **0.125.0:** Align receiving-road width and paint with verified mapped carriageway merge nodes, preserving split behavior. Extend tunnel approach terrain support to 60 metres with a 20-metre fade, keeping established shoulders and structure protections; prevent transverse terrain caps at short approach endpoints.

- **0.124.0:** Preserve full shared-road width at divided-road splits/merges and synchronize width with lane paint. Blend junction boundary elevations continuously around edge endpoints to eliminate narrow asphalt collision fins and reject backward-folding inner ribbon triangles; retain independent carriageway elevations and existing median/structure terrain treatment.

- **0.123.0:** Switch to a manually maintained VERSION file. Installers validate and preserve the bundled release number rather than deriving it from Git history, so shallow checkouts and archives report the correct version.

- Improve median contact on bridge/tunnel approaches without filling structure interiors. Smooth divided-road anchor transitions, keep yellow split/merge paint out of opposing shared lanes, and limit road fascia to the true perimeter to remove internal fins. Add textured concrete tunnel walls/ceilings and visible emissive light fixtures.



- Introduce commit-based versions starting at 0.120.0 for the 120 existing commits, automatically stamped during installation. Display the version on every page and in GPX, KMZ, PDF and BeamNG exports, including previews and build metadata.

- Simplify the project README to overview, installation and features; move detailed guides and references into indexed documents under docs.

- Correct terrain detail UV selectors and add neutral detail to stock imagery fallback. Close tunnel terrain cuts and support low ground through short portal transitions without changing bridges. Distinguish split/merge lane layouts and preserve travel-left yellow boundaries. Cache validated BeamNG rasters and OSM context for seven days with automatic expiry. Add a quick validation path and concise per-suite timing while retaining complete archive/integration coverage.

- Fix fatal-export subprocess tests on Linux by retaining the normal CLI extension configuration instead of disabling shared PDO with php -n. Report fixture startup stderr and repeat failed check names in the final test summary.

- Reduce BeamNG export peak memory by converting tunnel/median ground sequentially, deferring redundant tunnel XML/UV buffers, adapting mesh batches to heap headroom and using private file-backed ZIP entries. Clean temporary sources on completion/cancellation. Persist fatal-memory job errors with the last stage, retain stages on restart recovery, and log worker heap usage to the CLI journal; keep the 512 MB limit unchanged.

- Share native terrain classification, palette tint and stock PBR detail with median/tunnel ground using independent detail UVs. Blend median ends over 20 m and replace complete native cells with quantized boundary-matched ground. Cut tunnel replacement terrain against exact pavement triangles, preserving overburden and UVs. Add material, full-cell coverage, transition and generated-archive regressions; release mesh buffers between stages.

- Fix median shaping being suppressed by an inherited ordinary-carriageway protection mask. Add exact-edge refined median terrain with terrain ground materials, top-only collision and underlying native clearance; preserve curved edge stations, structures, tunnel holes and junction support. Replace ineffective grid fitting passes and verify actual ZIP geometry/materials.

- Improve native median terrain contact on coarse grids: shape supporting cell corners beyond the median edges and run two bounded edge-fitting/clearance passes. Protect structures, tunnel holes and side-road support; refresh tunnel seams after fitting. Add sub-cell and protected-contact regressions.

- Retain the member's refreshed session/CSRF token after reset-password login in HTTP tests. Assert token rotation and stale-token rejection so password-validation tests exercise the intended checks.

- Widen one-way roads toward travel-right, preserve structure matching, retain inner lanes through bounded inferred-overlap adjustments, and add estimated closed median dividers or native terrain joins between opposed carriageways. Include median provenance and generic regression coverage.

- Fix the HTTP favorite-thumbnail assertion to select the saved favorite by ID instead of assuming an empty account after integration fixtures. Validate listed geometry explicitly and cover custom-favorite list geometry in PostGIS integration tests.

- Fix HTTP CI fixture ordering: authenticate before configuring password policy, verify anonymous rejection, and check the persistent cookie after login. Wait explicitly for the test server and print its log on failure.

- Prevent artificial bumps on opposite carriageways: retain their own elevation when clipping estimated pavement overlaps, including paint and terrain-contact checks. Preserve height welding at real side-road junctions and add sloped-median export regressions.

- Keep verified opposite carriageways through narrow medians when inferred widths overlap; record the conflict and retain primary-priority pavement clipping instead of creating gaps.
- Correct final terrain contact around bridge landings with precise structure-core protection and editable mixed cells. Skip actual tunnel holes, refresh tunnel terrain seams after height changes, and prevent hidden clipped pavement from cutting selected-road support.
- Add generated narrow-median collision, bridge landing, valley/roof protection, mixed-cell and hidden-overlap regressions; replay supplied geometry read-only.

- Fix the density-diagnosis integration assertion to inspect the selected candidate's decoded reason instead of searching slash-escaped JSON. Cover legacy and normalized density thresholds with offline diagnostic regressions.

- Clean every building-provider fixture download before removing its test directory. Validate missing/unreadable OSM sources before hashing or parsing, record a clear failed-import error, and verify active coverage remains intact without PHP warnings.

- Match opposite carriageways across active imported OSM ways, deduplicating regional copies and joining shared-node continuity in projected metres instead of discarding overlapping discovery candidates. Add source/path provenance and explicit partial-coverage warnings.
- Correct lane additions/removals to open or close the outermost right lane at the paved edge, preserving the middle lane. Add generated cross-region, gap/fork, direction and outer-lane regressions plus disposable-PostGIS coverage.

- Fix the frontend custom-road map mock to support session-triggered resizing. Assert that path, explicitly reject unhandled promises in CI, and let queued async failures surface before printing test success.

- Update GitHub Actions checkout to v6 (Node.js 24) and explicitly install the GD PHP extension required by Composer and export tests.

- Include a detailed root build.log in BeamNG ZIPs: selection/source geometry, input hashes and raster requests, timed stages, generated geometry, rejected/limited decisions, structures, spawns and archive inventory. Retain original clicks for newly selected custom roads; exclude environment and account secrets.
- Give short/native bridges closed visible undersides too. Replace floating bridge rails with closed collision walls sharing deck edges and exact mapped span ends on both carriageways.
- Draw continuous non-colliding taper paint, merging the outermost right-hand driving lane boundary toward the next; preserve opposing dividers, legal direction and intersection openings.

- Clarify bridge-estimation failures: identify the failing carriageway/bridge and report the elevation mismatch, location, grid spacing and approach samples. Preserve rejection thresholds; distinguish estimated-profile conflicts from real bridge obstructions.

- Check finished BeamNG pavement triangles against native terrain, including curved edges, after corridor shaping; retain structure protections and the existing elevation/shoulder method.
- Preserve mapped opposite-carriageway merge approaches and align their heights to the selected road. Restore tire-mark decals on driving meshes.
- Anchor discovery endpoint pins at their pointed corners. Keep generic bridge/tunnel estimation disclaimers in documentation and export reports, while retaining actionable export warnings.

- Fix queued exports waiting behind obsolete-import startup deletion. Add migration 018 with missing foreign-key/cleanup indexes, and prune inactive import payloads in resumable, timeout-bounded idle batches after queued work.
- Keep large cancelled-import deletion out of web requests while immediately freeing cancelled queue entries. Preserve active coverage, manual imports and the seven-day automatic retention period; defer locked/busy cleanup safely.
- Show current worker activity on Manage and log cleanup stages/deferred attempts to the worker journal. Add batching/rollback unit tests and disposable-PostGIS retention/cascade integration coverage.


- Automatically include confidently matched opposite carriageways in BeamNG exports using local OSM identity, class, direction and parallel alignment. Preserve distinct lanes, legal traffic direction, full road geometry and the selected start/finish spawns.
- Add independent road/structure/intersection processing, shared terrain and tunnel excavation, exact clipping of overlapping cross-street pavement, mapped at-grade traffic connections, and deduplicated scenery with shared resource budgets. Record matching and per-road provenance; retain existing export formats and discovery behavior.
- Add generated dual-carriageway matching, direction, complete ZIP, bridge/tunnel, terrain, scenery-budget and crossing-street collision regressions, plus disposable-PostGIS matching coverage.


- Replace the location-specific tunnel regression dataset with generated curves, grades, widths and terrain at several orientations. Export behavior remains location-independent.


- Close residual tunnel ground wedges at bends by retaining exact pavement heading/grade breaks and adaptively overlapping excavation sections. Keep bore clearance and native terrain intact. Add generated road fixtures at multiple orientations and check all replacement faces against actual pavement triangles, including edge samples, rather than relying only on wall/centerline checks.


- Fix terrain connecting faces entering the tunnel roadway: apply usable-bore clearance clipping to every side/end/portal face, including its owning excavation volume. Retain exterior joins and add curved, sloped, changing-width, reverse-direction regressions that reproduce the previous bug. Supplied Tahoe (2) replay detects 222 intruding faces before and zero after the repair.


- Repair vertical cracks left between tunnel excavation floors and surrounding terrain, diagnosed from the refreshed Lake Tahoe export. Stitch excavation boundaries and portal rims, clip internal faces, preserve the usable driving bore, and add horizontal-ray seam/opening regressions alongside area-coverage checks.


- Fix see-through bridge decks when the main road uses explicit pavement: add a closed, correctly wound concrete underside shell at mapped span boundaries. Preserve existing driving collision and terrain; add closure, normals, endpoint and generated-ZIP regression coverage. Diagnosed from the supplied Dwight D. Eisenhower Highway export.


- Fix visible/collision holes beside tunnel portals: preserve lower original ground and retain a textured ground surface beneath excavated areas. Add full replacement-area and roadside coverage regressions; validate a read-only replay of the supplied Lake Tahoe export with zero gaps across 56 roadside samples.


- Extend BeamNG fixed beam/slab bridge and viaduct estimates to 2,000 m, with longer approach anchors, bounded curvature/grade/clearance and span budgets. Retain under-bridge terrain protection and short-bridge sampling; add concrete collision material and large-valley ZIP regression coverage. Suspension, arch, cable-stayed and movable structures remain refused.


- Fix continuous-road candidates across two-way/one-way split and rejoin sections. Preserve distinct carriageways, whole-path direction constraints and shared approaches; prefer the matching custom click direction and correct API/export direction metadata. Add migration 017 and transactional local candidate refresh during installer rescoring, with offline graph/export and disposable-PostGIS regression coverage.


- Add bounded single-bore BeamNG tunnel exports: approach-derived estimated floor, generic concrete interior/open portals, lighting, native terrain holes and clipped replacement overburden. Preserve ordinary shoulders and bridge behavior, report estimates, reject unsupported tunnels, and add offline geometry/ZIP regression coverage.

- Apply the primary-road native terrain shoulder method to side roads/connectors/turnarounds in a shared nearest-corridor pass. Prevent later blends and clearance checks from removing earlier side-road edge support; retain primary-road and bridge protection, paved widths, clearance targets and cut limits. Add overlapping-road regression coverage and shared terrain-pass reporting.


- Use bounded PHP CLI helper processes for BeamNG terrain classification/filtering, aerial tint filtering and terrain texture generation. Preserve serial pixel output and original elevation sampling; keep terrain mutation, database sessions and ZIP writes in the parent.
- Add automatic CPU/affinity/cgroup/memory limits and an application-specific BEAMNG_CPU_WORKERS override, with serial fallback, cancellation/failure cleanup, private phase files and export concurrency reporting.
- Add real subprocess concurrency, byte-equivalence, cancellation, failure and cleanup tests; benchmark four palette textures at 2.76x faster with four helpers on the development machine.


- Fix primary-road terrain being excavated by final side-road cleanup: protect all supporting grid corners during every branch pass, bound secondary clearance cuts and shorten/omit unsupported context stretches instead of disturbing main-road support. Report these limits and remove stale turnarounds.
- Add render-only 18 cm pavement edges to explicit road meshes; preserve top-surface collision without physical seam/shoulder walls.
- Retain the opposite white edge line at T-junctions, including reversed route orientations; interrupt both edges only for opposing entrances.


- Double eligible BeamNG curve-rounding radius/trim limits, with a 0.70 m deviation cap and enlarged-round junction/structure protection.
- Improve mapped-building appearance with deterministic siding/tint/roof variants, stock normal/specular maps, generic framed windows and entrances, and cornice/base trim. Keep mapped footprints and cap decorative detail work; record estimated-architecture limitations.
- Distinguish guardrail fetch outcome from empty mapped coverage and placement rejection in export reports.


- Texture mapped building walls with stock residential/business/industrial/neutral materials and physical-scale UVs, keeping roofs separate. Prefer building tags over optional mapped land-use hints; preserve buildings if land-use fetching fails. Record appearance provenance and coverage limits.
- Add two-foot paved shoulders on each side of primary and mapped side roads, preserving lane widths/markings and spawn offsets. Blend native terrain to the new outer pavement edge; retain junction clipping and bridge protection.
- Refine small road direction changes using bounded quadratic corner rounds and fine angle supports. Protect sharp turns, endpoints, junctions and structure corridors; use explicit pavement for rounded roads to avoid independent engine spline overshoot.


- Add automatic OSM guardrail fetching and pavement-aware BeamNG placement with generic steel posts, closed beams and rigid capped terminals. Join mapped way breaks, retain existing bridge railings, report source/coverage/rejections and optional failures, and bound download/mesh work. Share cancellation-aware OSM retries with buildings; add offline fetch, geometry and generated-ZIP tests. No guessed roadside barriers are substituted where mapping is absent.


- Fix tire-catching intersection ledges by clipping side-road pavement out of the primary footprint and matching exact shared-edge elevations. Junction maps use an explicit primary ribbon to avoid independent native spline drift; retain sampled route/elevation/width data, native terrain shoulders, bridge protections, markings and navigation. Preserve pavement edges across paint subdivisions. Canal Road (4) geometry replay removes overlaps at 22 entrances across 50 branches. Regenerate exports; in-game collision validation remains required.


- Replace raised side-road surfaces and lower terrain decals with one welded pavement mesh per branch and connector. Preserve primary-road centreline/elevation/width, use smooth junction crossfall, and shape native side shoulders after all primary-road terrain passes; final clearance lowers contact terrain rather than lifting pavement. End lane markings at exact junction boundaries and continue side-road markings through the connector.
- Replace circular/convex building placement filters with polygon pavement/neighbor clearance, ear-clipped concave roofs, larger practical footprint limits and a 3 m foundation-variation allowance. Record rejection reasons. A live 95 m Canal Road corridor audit placed 142 of 289 footprints versus 75 with the old filters; most remaining buildings were beyond the retained 200 ft range.

- Fix intersecting roads being covered by later apron/terrain passes: anchor entrances to their original main-road junction plane, stop branches re-entering the primary pavement, and audit final side-road clearance against both terrain diagonals without moving the main road. Add connected minimap/AI graphs and conservative synthetic turnaround loops at suitable two-way stub ends; reject water, buildings, steep terrain and road conflicts.
- Keep BeamNG export progress monotonic per job and retain the reached stage when reopening it; generic or repeated status messages no longer reset the staged bar.

- Upgrade BeamNG side roads to lane-aware MeshRoad surfaces with matched entrance elevations, native terrain shoulders and clearance correction; extend the cap to 600 feet. Suppress main/side-road markings at junctions and join angled entrances with native terrain aprons, avoiding overlapping collision meshes and bridge interiors.
- Use verified East Coast beech forest/group meshes with built-in detail levels in dense eastern woodland interiors; retain individual trees at road edges and existing regional conifer choices.

- Correct likely aerial shadows before BeamNG terrain material classification and base-color blending. Use nearby lit vegetation/dry-ground evidence and muted regional fallback palettes; preserve ambiguous flat blue neighborhoods and missing imagery. Apply the corrected colors to aerial/fallback textures too, and report correction counts without changing raw scenery evidence or terrain geometry.

- Include up to 300 feet of connected side-road context from locally imported OSM shared-node junctions in BeamNG exports, using terrain decals and keeping scenery clear. Report coverage/truncation and context failures.
- Restrict Utah boulders to bare western terrain with low canopy evidence. Add a bounded tree-only pass targeting twice the initial tree count, with partial crown overlap, retained road/building clearance, and actual-count reporting.

- Display selected-road length in miles and endpoint terrain elevations in feet for discovery, custom and favorite roads. Load USGS point elevations asynchronously, cache successful samples for 90 days and unavailable samples for five minutes, and swap values with Start/Finish orientation.

- Retry temporary BeamNG building-provider failures up to three attempts with 5/10-second cancellable backoff. Retry Overpass timeout responses, avoid retrying permanent/processing failures, and report provider exhaustion separately from processing failures.

- Soften BeamNG stock terrain color toward exposure-matched aerial hue/chroma at a 50% blend, retaining shadow/snow/water guards. Reduce aerial fallback saturation from 1.5 to 1.25; preserve terrain geometry, classification and building placement.

- Remove the idle ZIP-search hint from all Discovery tabs; show feedback only when there is activity or a status message.

- Join the selected Discovery tab to a bordered content panel, retain shared progress inside that frame, and move the driving-profile selector into ZIP search.

- Split the Discovery sidebar into ZIP search, Custom road and Your Discoveries tabs with keyboard navigation. Open discoveries automatically after completed searches and place road diagnostics above results; retain shared profile and preparation progress.

- Reuse the staged discovery progress bar for custom-road preparation, including live area counts, download/analysis stages, completion and cancellation cleanup.

- Show persistent custom-road rejection reasons over the map and in the sidebar, with a reset picker for retry. Expand custom download padding to 25% of endpoint distance (1-5 miles per side) to accommodate winding roads.

- Prevent artificial ridges beside simple bridges: exclude deck intervals from both native terrain-blending passes and widen bridge protection to the full shoulder influence band plus a grid guard. Preserve the landward approach correction and ordinary shoulder output. Add a regression that reproduces the old ridge and checks unchanged valley terrain.

- Correct native terrain clipping through pavement just beyond bridge abutments, where the broad bridge mask previously blocked shoulder shaping. Add a landing-only shaping/contact pass that preserves deck-interior vertices and leaves ordinary-road processing unchanged. Validate offline against the supplied Frenchman Lake export; report bridge_approach_correction.

- Fix terrain clipping undoing native shoulder shaping on grades. Correct interpolated contact heights rather than flattening every touched vertex to the lowest road sample; cover bilinear and both terrain triangle diagonals. ZIP (24) showed a roughly 25 cm median road-edge gap; add a graded-grid regression at its actual 3.52 m spacing.

- Remove all separate BeamNG shoulder/roadbed collision objects and their mesh generator. Shape native terrain to a 5 cm pavement-clearance target, then smoothly blend into the original terrain over a grid-aware shoulder range. Preserve bridge masks and terrain materials; retain the protected road-clipping pass and add raising/lowering/falloff/exclusion regressions.

- Replace solid BeamNG shoulder/roadbed MeshRoad ribbons with upward-facing top-only TSStatic collision meshes, removing side walls, undersides and end caps that can catch tires. Preserve terrain-matched ground types, bridge exclusions and buried outer edges; share rail coordinates across material boundaries.

- Reduce new custom-road preparation to a tight padded rectangle with a small import halo instead of radius-search half-degree tiles. Reuse existing full coverage and stable extract keys, preserve bounded halos on dense-area splits, and support splitting long narrow rectangles. Radius-search planning is unchanged.

- Avoid region-cancellation/status 503s caused by cleanup waiting for active import row locks. Defer running import cleanup, skip locked rows during cleanup, and retain checkpoint cancellation and immediate area-key reuse. Log SQLSTATE and code location for unexpected API errors without SQL or parameter values; add a two-connection lock regression.

- Assign BeamNG shoulder/roadbed materials from each side's underlying terrain category instead of forcing DIRT everywhere; match stock palette colors and split strips when surface types change. Extend outer shoulders by 0.75 m and embed edges 0.15 m into final terrain to hide seams, preserving bridge exclusions.

- Add dirt/gravel shoulder ribbons joining road edges to final shaped terrain, widening from 1.5 to 6 meters when needed, with a supporting surface 5 cm below pavement. Target 5 cm terrain clearance and apply bridge protection to both shaping/overlap correction and all shoulder/roadbed meshes. Preserve road elevation sampling.

- Keep lane and opposing-traffic markings in BeamNG pavement transition sections instead of substituting an edge-only texture. Space dashed dividers at one 3-meter dash and 9-meter gap per 12-meter repeat; preserve existing width tapers.

- Jump to search progress when a search starts, scrolling only the left panel on desktop and the page on mobile. Background polls do not reposition the view.

- Show search preparation tiles on the map with light red queued fills, pulsing yellow active fills and green ready fills, plus stronger borders and a legend. Use real task bounds including split tiles, clear overlays on completion/new searches/sign-out, and restore them after map recovery.

- Add BeamNG-style staged progress to Discovery searches for coverage, ZIP location, downloading, analysis and results. Keep actual area counts and accessible area progress, reflect repeated stages across areas, and mark cached/completed searches ready without estimating time or percentages.

- Add a two-point custom-road picker in Discovery with automatic shared coverage preparation, nearest-road snapping and strict single-candidate connectivity validation. Clip and rescore the selected stretch, preserve endpoint order, and reuse private Favorites plus GPX/KMZ/PDF/BeamNG exports through owner-scoped snapshots. Add migration 015, input/UI tests and PostGIS integration coverage.

- Strengthen satellite/palette terrain blending: raise exposure influence and chroma variation while retaining vegetation green separation, conservative invalid-color fallback and an 85% palette brightness floor. Close-up detail strengths remain unchanged.

- Add a nine-segment BeamNG preparation bar showing queued, elevation, imagery, preparation, terrain analysis, road shaping, materials, scenery and packaging stages from worker status. Distinguish current/completed stages, retain detailed progress/errors, and fill the bar only when the download is ready.

- Blend filtered aerial colors into stock terrain base palettes with bounded exposure/chroma, vegetation-green protection and conservative fallback for black/snow/water-like samples. Reuse a north-up tint field, preserve close-up PBR settings and report cancellable worker progress; add color-bound and orientation regressions.

- Place BeamNG START/FINISH arches 100 feet ahead of each spawn along its inward driving direction, following bends, grade and road width; keep vehicle spawns unchanged and clamp short stretches at their endpoint.

- Preserve vegetation color up close: limit vegetation color-detail tint to 0.02, soften its normal/AO detail, and disable detail-height blending for stock terrain so category borders do not change with viewing distance. Add worst-case near-detail color regressions.

- Double BeamNG level draw distance from 8 km to 16 km and halve fog density to keep distant terrain clearer. New exports include the updated visibility settings.

- Fix Discovery initialization failing in browsers with ResizeObserver after the compact road-panel update; correctly resolve the map and card elements and cover the browser observer path in frontend tests.

- Correct BeamNG stock terrain rendering: use explicit category base colors with stock PBR detail instead of treating neutral detail maps as standalone base colors. Preserve 1024-square detail resolution; add shader-formula, exported-pixel and installed-texture color checks. Export (16) confirmed vegetation assignments existed despite the gray/brown appearance.

- Compact the selected-road card with inline Favorite/Swap controls, smaller export buttons, nonduplicated alternate names and expandable score details. Frame selected roads beside the measured card (above it on narrow maps), including Favorites and panel/viewport size changes.

- Reduced BeamNG road-to-terrain corridor clearance from 15 cm to 10 cm, retaining the elevation sampling method and terrain-overlap correction.

- Corrected steep and muted forest terrain being classified as stone/rock. Replaced stony forest ground with grass blades, and changed dry soil and exposed-rock stock materials after inspecting export (15).

- Added distinct sand and stone terrain classes and broadened mineral recognition for pale/shaded slopes while retaining uncertain-water/snow/pavement and mapped-roof fallback.
- Replaced moss-heavy forest floor, grass and dark soil textures with alternate stock PBR sets; verified all replacement channels. Removed the web terrain-style dropdown and always requests Stock materials, ignoring obsolete Aerial preferences.

- Removed the 256-square stock terrain classification cap and nearest-neighbor enlargement that produced large material blocks. Classification now uses full imagery/terrain resolution with one-pixel neighborhood sampling and an isolated-speckle filter that preserves thin features. Added a 512-square pixel-boundary regression test and resolution/spacing reporting.

- Fixed BeamNG menu names displaying Unicode escape text such as u2014. Map titles use a plain hyphen before SweepLine, and level JSON writes non-ASCII road names directly as UTF-8 rather than Unicode escape sequences.

- Added experimental Stock materials/Aerial imagery BeamNG export modes. Stock mode classifies terrain into grass, forest floor, dry soil, gravel and rock with neighborhood/slope/elevation heuristics, speckle filtering and aerial fallback for uncertain areas.
- Referenced 25 verified shared stock PBR textures without redistributing game assets. Added style-scoped jobs/UI state, required-asset diagnostics, classification reports and stock-package/frontend regression tests.

- Fixed BeamNG startup time defaults by authoring startTime alongside time at 7 AM, using TimeOfDay version 2. The supplied ZIP had time set correctly but omitted the separate startup field. Expanded the clock regression check.

- Added clickable primary/alternate road names with server-validated personal name selection across Favorites and every export format. Existing Favorites save name and endpoint-orientation preferences through an owner-only CSRF-protected endpoint; direct Favorite exports default to the saved direction. Export titles/filenames and BeamNG job state reflect the selection.

- Added labeled discovery Start/Finish map pins and a swap control. Selected orientation carries through GPX, KMZ, PDF and BeamNG exports, including Favorites, with server validation, direction-scoped job state, per-user/road browser preferences and mapped one-way warnings. Added endpoint/order and frontend regression coverage.

- Added general mountain vegetation inference from regional elevation and neighboring raw aerial colors. Muted/shaded canopy can now receive trees, montane settings favor stock pines, and bare terrain/high elevations suppress tree placement. Added inferred-biome and actual-asset reporting plus cross-region tests; no road-specific rules.

- Changed BeamNG export default time to fixed 7 AM using the engine''s noon-based time scale.

- Increased terrain saturation from 1.2 to 1.5 and reduced the road-to-terrain recess from 30 cm to 15 cm. Preserved original elevation sampling, corridor shaping and the post-shaping terrain-overlap removal pass.

- Replaced remaining procedural scatter rocks with stock Utah boulders through native Forest instances. The supplied latest Mount Rose export had 3,245 low-poly generated rocks despite its 5,700 plants already using stock models; the matching game log confirmed vegetation material mappings were fixed. Added package checks excluding all generated rock/tree/bush placeholders.

- Fixed incomplete stock vegetation material loading: exports now load each used map''s parent tree material library before species libraries, including leaves_strong/leaves_thin. Confirmed missing leaves_strong mappings in the local game log for the supplied affected export. Expanded stock verification to inspect each DAE material mapping rather than only checking file existence.

- Restored buildings from fresh mapped OSM footprints with conservative size, slope, roadside and overlap checks; added generic footprint extrusions and provider-availability warnings.
- Added 100-foot pavement-width tapers on both sides of lane changes, edge-only transition markings, a 20% terrain saturation boost and a bounded terrain-overlap lowering pass.
- Added stock-vegetation asset diagnostics without procedural fallback. Close-up appearance still requires an affected ZIP/in-game investigation. Added offline tests and disposable PostGIS building-query coverage.

- Expanded native BeamNG vegetation to a seven-asset stock catalog across Utah, West Coast USA, East Coast USA and Johnson Valley. Added regional/elevation-based variants, asset-aware footprints, per-export dependency reporting and deduplicated material loading. Added optional read-only installed-asset verification.

- Set BeamNG level visibility to 8 km with lighter fog; replaced generated trees/bushes with references to installed Utah juniper assets via native Forest placements and stock materials. Enlarged placement footprints for those assets without redistributing game art.
- Reduced road-to-terrain recess from 60 cm to 30 cm while retaining 1024 elevation sampling and corridor shaping. Disabled false-positive buildings inferred solely from gray aerial colors; mapped footprint support is still pending.

- Concentrated BeamNG scenery within 200 feet of road edges, using full object footprints to avoid pavement and nearby road sections without a broad exclusion zone. Added bushes, a bounded road-length density budget, object spacing checks and per-type/rejection reporting.

- Added bounded simple-bridge BeamNG exports with approach-derived estimated decks, protected under-bridge terrain, generic piers and collision guardrails, and visible approximation warnings. Structure rejection now checks actual selected-road overlap; tunnels and unsupported bridges retain specific rejection reasons. Added overlap and synthetic-valley package tests.

- Made BeamNG rejection and background failure reasons prominent in the export row with accessible alerts. Error messages persist per account/road for the browser session and survive reopening the road; retry clears the previous failure.

- Restored original 1024 elevation downloads and road-height sampling for future BeamNG exports, independently of 2048 aerial imagery/terrain output. Terrain is bilinearly upsampled from that source; reports expose both resolutions. Existing ZIPs are untouched.

- Restored the original BeamNG road elevation handling: 25 cm above smoothed sampled elevation and terrain recessed 60 cm below the road surface. Retained texture, spawn and arch fixes.

- Rotated both BeamNG vehicle spawns 180 degrees, preserving lane positions, grade alignment and arch orientation. Increased road clearance from 15 cm to 25 cm to reduce remaining terrain clipping.

- Fixed BeamNG terrain base texture scaling to use grid units rather than world meters, matching the installed 0.40 shader. Added asymmetric image-landmark sampling checks and increased road clearance to 15 cm.

- Removed completed BeamNG export reuse: new generations always fetch fresh raster sources. Only active jobs resume across road selection; source rasters remain deleted immediately after processing, while finished ZIPs retain their 30-minute download window.

- Moved BeamNG generation into the export button row; it becomes an orange Download link when ready. Removed UI padding/resolution options and defaulted terrain to 2048. Raised road clearance to 8 cm and made Finish always face toward Start for simulation.

- Corrected BeamNG spawn and arch rotation serialization to contiguous basis-axis columns, with diagonal-road and arch-crossing checks. Increased road clearance from 1 cm to 3 cm and invalidated older cached exports.

- Added generated START/FINISH arches at BeamNG spawn locations, with two-sided raised lettering, supports outside the roadway and six-meter overhead clearance. New exports bypass older cached packages.

- Removed the 0.6 m terrain recess beneath exported BeamNG roads. Road tops now use a 1 cm anti-flicker clearance above the shaped corridor; added serialized-terrain clearance checks and invalidated reuse of older export ZIPs.

- Added BeamNG minimap navigation, labeled SweepLine/road previews and separate Start/End thumbnails. Added PHP GD provisioning, explicit natural-color imagery and daylight settings, plus lane-centered, grade-aligned endpoint spawns. Versioned export reuse so previous ZIPs are regenerated.

- BeamNG raster downloads now retry transient provider/network failures up to three times with cancellable backoff and visible source-specific progress/errors. Permanent failures are not retried; missing data is never replaced with synthetic terrain.

- Fixed repeat installations rejecting SweepLine''s own cleanup cron entry. Added ownership markers, exact legacy-entry recognition and cron upgrade safety tests.

- Fixed BeamNG export queue creation selecting the text-projection PostGIS overload by explicitly typing the target EPSG as an integer. Added a native-PDO/PostGIS integration regression check.

- Added experimental background BeamNG.drive 0.40 map exports: real-scale square terrain, USGS elevation/NAIP imagery, mapped or estimated lanes, generated scenery, two endpoint spawns, private expiring ZIP downloads and Manage cancellation. Added GDAL installation, queue migration, temporary-file cleanup and offline package tests. In-game and live raster pipeline verification remain pending.

- Consolidated physically overlapping, unbranched candidate stretches with legal direction checks, unique-edge geometry, recalculated metrics/filtering and a bounded local analysis cache.
- Added alternate_names from contributing roads and OSM aliases across discovery, details, Favorites/thumbnails and GPX/KMZ/PDF exports, with migration backfill for existing data and validated composite export/save identities.

- Recreated the MapLibre canvas after returning from PDF preview to recover Firefox blank-map rendering, preserving serialized map sources/layers, selected-road filter, camera and padding. Normal tab switches retain lightweight repaint recovery.

- Added coalesced map resize/repaint recovery when returning from PDF preview tabs, regaining visibility/focus, or restoring the WebGL context, retaining current results, selection and camera without a new search.

- Opened road and Favorite PDF exports inline in a new tab, preserving road-based Save filenames. PDFs are generated in memory without server-side file retention; GPX/KMZ remain downloads.

- Named GPX, KMZ and PDF downloads after the exported road followed by the sweepline tag, including Favorites exports.

- Replaced one-hour idle/twelve-hour absolute logouts with a seven-day session lifetime configurable by SuperAdmin in Manage (1–30 days), persistent cookies with fixed sign-in deadlines, and application-specific session storage retention.

- Reorganized History into aligned rows/columns with the ZIP locality and state as the primary search label, local-data enrichment for existing entries, and preserved map-opening/delete actions.

- Reorganized Users into an accessible five-column account table, with aligned role/access/password controls, retained password meters, a responsive creation form and horizontal scrolling on small screens.

- Fixed malformed dollar quoting in the password-policy migration that prevented installer upgrades; added a migration delimiter regression check.

- Added persistent SuperAdmin password policies, shared server-side enforcement, padded HIBP range screening with informational fail-open warnings, themed requirements meters, and self-service password changes with session rotation.
- Added explicit required-password-change badges/controls and page/API restrictions without logging flagged users out. Preserved the single exempt SuperAdmin and CLI recovery. Password/account mutations now use CSRF-protected POST.

- Added regression coverage for the single installer-created SuperAdmin: duplicate database records and API creation/promotion/demotion are rejected.

- Added Admin/User permissions with role management for SuperAdmin, server-enforced separation of Users versus Manage, protected privileged accounts, and owner-only Favorites for all roles.

- Renamed Jobs to Manage and account management to Users. Added a SuperAdmin database storage budget control with immediate worker adoption and automatic requeue of budget-blocked tasks.

- Fixed dense-city imports stalling at the subdivision cutoff: smaller bounded areas now use proportional overlap, and searches automatically requeue earlier size-limit failures while preserving active data.

- Changed the KMZ path style to #FF00D5 with line width 8.

- Added explicit extremely tight bend/hairpin callouts to rally-note PDFs and other road-note exports, based on local estimated radius rather than turn angle alone.

- Included very tight turns in curvature metrics, normalized curvature-quality filtering to 1–10 with an explanatory hint, and changed sustained-curve input to feet (default 150 ft, 45.72 m). Existing active metrics are recalculated locally during installation; saved filters retain compatible units.

- Normalized curve density to 1–10 in filters/results/Favorites, added curvature-quality and sustained-curve filters, and retained legacy filter compatibility.
- Added paved/unknown/unpaved classification with migration backfill and three surface policies; the default admits unknown surfaces and excludes known unpaved sections.

- Exposed Twisty minimum curve density as an advanced filter (default 7; fractional values 0–53.6448), shared by search, diagnosis, history, resumed searches and favorites.
- Clarified pavement diagnostics to distinguish missing surface tags from surface values outside the currently recognized paved list.

- Added a missing-road diagnostic that inspects local imported ways and continuous candidates, exposes exact filter/curvature rejection reasons and source tags, and reports incomplete coverage without changing search rules.

- Kept loading spinners animated when reduced motion is reported, including remote-desktop browser sessions, by removing the spinner-specific animation override.

- Added configurable minimum winding-road eligibility before Twisty result ranking, increased curvature weight to 70%, and refreshed cached scores during installation. Motorways remain eligible; Open Highways and missing-road/continuity behavior are unchanged.

- Added labeled geographic street basemaps to Favorites thumbnails, using authenticated lazy-loaded SVGs with saved/local OSM context, highlighted routes, endpoint markers and attribution.

- Redesigned printable PDFs with an overview page, metric cards, bold typography, direction icons, paginated bend-note tables, attribution/page numbers, and a labeled local OSM street basemap with north arrow and scale. New favorites preserve surrounding-map context.

- Removed “approximately” from individual bend notes and restored the coordinate formatter required by PDF exports, fixing a missing-method error that caused HTTP 503.

- Fixed inflated export instruction mileage caused by repeated full OSM-way geometries. GPX/KMZ/PDF now use the single track for total distance and rally-style bend notes with cumulative/interval mileage, left/right descriptions, and approximate angles; existing favorite exports benefit automatically.

- Added account-private Favorites with heart toggles, geometry thumbnails and road metrics, direct map reopening, and durable road/search snapshots that survive imports and support existing export formats.

- Added selected-road GPX tracks, KMZ with KML geometry, and downloadable printable PDFs with overview sketches and ordered road-section directions, preserving mapped one-way direction and OSM attribution.

- Added map picking beside the ZIP input, backed by indexed local geographic ZIP-center lookup, distance/approximation messaging, cancellation, and unavailable-data handling.

- Set the minimum/default mapped-stop plus uncertain-control limit to 1; reopening legacy zero-limit searches uses the new minimum.

- Consolidated installation on `sudo ./setup.sh`, removed the redundant `setup` wrapper, and updated documentation and CI checks.

- Restored the latest search and live preparation progress when returning to discovery or reloading, with account-scoped tab storage, fresh polling, history-link precedence, and sign-out cleanup.

- Defaulted the mapped-stop plus uncertain-control limit to zero in the search form and API.

- Added per-entry search history deletion with ownership and CSRF checks. Saved search links now automatically open current map results after sign-in without duplicating history.

- Corrected cancellation to remove only the current attempt: later searches can queue a fresh job. Removed prior suppression markers via migration 007 and freed area keys while cancelled work stops safely.

- Cancelled jobs now disappear from queue listings/counts and are physically removed once stopped. Added upgrade/runtime cleanup for previously cancelled tasks and inactive imports, with separate suppression keys to prevent automatic recreation.

- Added a responsive, accessible Jobs storage pie chart showing SweepLine database size, other used space, and free space across mounted local persistent filesystems, with explicit scope and unavailable-data handling.

- Styled Jobs/Manage/History links consistently, made Manage a dedicated users-only page, and consolidated preparation controls on Jobs.
- Defaulted radius to 5 miles and added private, persistent previous searches with filter restoration, bounded retention, and polling deduplication.

- Replaced the radius dropdown with a whole-mile numeric input (1–50 miles, default 50), enforced by the API.

- Added a SuperAdmin Jobs page with queue counts, progress, cancellation of queued/running automatic tasks and manual imports, and explicit retry of cancelled preparation tasks. Cancellation persists across searches and preserves active data.

- Added visible search/preparation spinners, completed-area progress, and partial-result messaging with automatic updates; versioned frontend assets to refresh cached files after deployment.

- Removed the login username hint and switched light/dark interface accents, tinted surfaces, and road/radius colors from green to blue.

- Added an operator-only `reset-superadmin` command with hidden password confirmation, account reactivation, and invalidation of existing SuperAdmin sessions.

- Moved SuperAdmin creation into the installer terminal: hidden password and confirmation only when no administrator exists, fixed username `superadmin`, and no required email.
- Removed browser account claiming/setup codes; added username login, optional account emails, and a non-destructive migration preserving existing passwords.
- Added terminal prompt, existing-account preservation, and username-only login regression coverage.

- Fixed installation failing at Linux service-account creation because `useradd` received two login arguments; added account-creation and ownership-safeguard regression checks.

- Removed the locality-specific download utility and documentation; replaced the initial regional map view and ZIP placeholder with a global overview and neutral input hint.

- Fixed maximum-length SQL quoting and deduplicated exact road geometry across overlapping coverage cells.

- Added the 1279 default-port prompt and installation-driven initialization.
- Added installer-provisioned SuperAdmin accounts, web sessions/CSRF, user management, and session invalidation.
- Added automatic ZIP initialization/refresh and cached, search-driven OSM preparation with progress polling, retries, dense-area subdivision, and resource guards.
- Added SuperAdmin worker/task monitoring and retries; updated automated tests and install-and-use documentation.

- Added an optional maximum road length, inclusive upper-bound filtering, range validation, and regression tests.

- Added the MIT license and updated Composer licensing metadata.
- Made the road-length threshold visible and optional; blank searches have no user-specified minimum and supplied thresholds use a strictly longer-than comparison.
- Added adaptive (default), light, and dark themes with saved preferences, live device-theme updates, and matching map styling.

## 0.1.0 — 2026-10-19

- Implemented local ZIP/radius discovery with two configurable driving profiles, cached explanations, and geographic coverage reporting.
- Added bounded OSM XML/PBF preparation, transactional dataset activation, connectivity, continuous road candidates, uniformly sampled curvature, conservative control analysis, and profile scoring.
- Added versioned PostGIS schema/migrations and a hardened PHP import worker.
- Built responsive MapLibre discovery UI with radius overlays, ranked roads, selection, score breakdowns, loading/errors, and coverage notices.
- Adapted the original Debian installer with dedicated database/PostGIS, FPM/NGINX/worker isolation, ownership safeguards, persistent-data preservation, and health verification.
- Added unit/integration/HTTP test suites and Linux CI; documented environment verification limits, data licensing, limitations, operations, and elevation extension path.

## Project naming

- Adopted SweepLine across the frontend, application namespace, deployment resources, documentation, and tests.

- Set the default application listening port to 1279 and aligned deployment examples.
