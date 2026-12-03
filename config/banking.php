<?php
// Ratios are rise/run, not degrees. Confidence scores are heuristic, not probabilities.
return [
    'section_m'=>20.,'window_m'=>16.,'interior_fraction'=>.70,'alignment_margin_m'=>.75,
    'min_points'=>48,'min_density_m2'=>.8,'min_coverage'=>.75,'max_residual_m'=>.06,
    'max_uncertainty'=>.012,'max_crown'=>.006,'max_bank'=>.12,'min_score'=>65.,
    'alignment_probe_m'=>.4,'max_alignment_sensitivity'=>.008,'systematic_slope_floor'=>.003,
    'max_roll_change_per_m'=>.002,'structure_transition_m'=>30.,'junction_transition_m'=>30.,
    'max_sections'=>3000,'max_projects'=>4,'batch_sections'=>64,'max_batches'=>128,
    'max_nodes'=>512,'max_metadata_names'=>32,'max_metadata_pages'=>4,'max_requests'=>1200,
    'max_download_bytes'=>268435456,'max_node_bytes'=>16777216,'max_seconds'=>600,
    'max_samples_per_section'=>1024,'max_decoded_points'=>20000000,'max_output_bytes'=>100663296,
];
