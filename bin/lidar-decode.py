"""One-shot, local-file LAZ decoder. Networking, budgets and cancellation belong to PHP.

Requires Debian python3-laspy + python3-laszip (or laspy's lazrs backend).
The output contains bounded pavement-interior samples, never a full point cloud.
"""
import os
os.environ['OPENBLAS_NUM_THREADS'] = '1'
os.environ['OMP_NUM_THREADS'] = '1'
import json
import math
import random
import sys
import time
from pathlib import Path


def run(manifest_path, output_path):
    if sys.platform.startswith('linux'):
        import resource
        resource.setrlimit(resource.RLIMIT_AS, (512 * 1024**2, 512 * 1024**2))
    import laspy
    import numpy as np
    manifest = json.loads(Path(manifest_path).read_text(encoding='utf-8'))
    sections = manifest['sections']
    assignment = manifest.get('assignment_sections', sections)
    limit = int(manifest['sample_limit'])
    if not 1 <= len(sections) <= 3000 or not len(sections) <= len(assignment) <= 3000 or not 48 <= limit <= 1024:
        raise ValueError('Invalid LiDAR sampling bounds')
    active = {s['id']: idx for idx, s in enumerate(sections)}
    context = {s['id']: s for s in assignment}
    if len(active) != len(sections) or len(context) != len(assignment) or any(context.get(s['id']) != s for s in sections):
        raise ValueError('Invalid LiDAR assignment context')
    grid = {}
    for idx, section in enumerate(assignment):
        radius = (section['half_length_m'] + section['half_width_m'] + 1) / section['scale']
        for x in range(math.floor((section['mx'] - radius) / 64), math.floor((section['mx'] + radius) / 64) + 1):
            for y in range(math.floor((section['my'] - radius) / 64), math.floor((section['my'] + radius) / 64) + 1):
                grid.setdefault((x, y), []).append(idx)
    # Fixed-size numeric reservoirs: memory is bounded independently of input density.
    reservoirs = {}
    seen = [0] * len(sections)
    clocks = {}
    envelope = [min(s['mx'] - (s['half_length_m'] + s['half_width_m']) / s['scale'] for s in sections),
                min(s['my'] - (s['half_length_m'] + s['half_width_m']) / s['scale'] for s in sections),
                max(s['mx'] + (s['half_length_m'] + s['half_width_m']) / s['scale'] for s in sections),
                max(s['my'] + (s['half_length_m'] + s['half_width_m']) / s['scale'] for s in sections)]
    rng = random.Random(271828)
    started = time.monotonic()
    total = 0
    discarded = 0
    for filename in manifest['files']:
        with laspy.open(filename) as reader:
            if reader.header.point_count > 2000000:
                raise ValueError('EPT node exceeds the point limit')
            adjusted = bool(reader.header.global_encoding.gps_time_type)
            for points in reader.chunk_iterator(16384):
                if time.monotonic() - started > manifest['max_seconds']:
                    raise ValueError('LiDAR decoding time budget reached')
                total += len(points)
                if total > manifest['max_points']:
                    raise ValueError('LiDAR decoded point budget reached')
                # Class 2 is ground, not a pavement label. Restrict it further below.
                good = ((points.classification == 2) & (points.number_of_returns >= 1) & (points.return_number == points.number_of_returns)
                        & (points.withheld == 0) & (points.synthetic == 0))
                if 'overlap' in points.point_format.dimension_names:
                    good &= points.overlap == 0
                angle = points.scan_angle * .006 if 'scan_angle' in points.point_format.dimension_names else points.scan_angle_rank
                good &= np.abs(angle) <= 25
                discarded += len(points) - int(np.count_nonzero(good))
                xs, ys, zs = np.asarray(points.x), np.asarray(points.y), np.asarray(points.z)
                good &= (xs >= envelope[0]) & (xs <= envelope[2]) & (ys >= envelope[1]) & (ys <= envelope[3])
                strips = np.asarray(points.point_source_id)
                gps_values = np.asarray(points.gps_time) if 'gps_time' in points.point_format.dimension_names else None
                for p in np.flatnonzero(good):
                    p = int(p)  # laspy's scaled views require a Python scalar index.
                    x, y, z = float(xs[p]), float(ys[p]), float(zs[p])
                    choices = []
                    for idx in grid.get((math.floor(x / 64), math.floor(y / 64)), []):
                        s = assignment[idx]
                        dx, dy = (x - s['mx']) * s['scale'], (y - s['my']) * s['scale']
                        along = dx * s['tx'] + dy * s['ty']
                        across = dx * s['ty'] - dy * s['tx']
                        if abs(along) <= s['half_length_m'] and abs(across) <= s['half_width_m']:
                            choices.append((abs(across), idx, along, across))
                    if not choices:
                        continue
                    choices.sort()
                    # Do not assign ambiguous points at adjoining carriageways/hairpins.
                    if len(choices) > 1 and choices[1][0] - choices[0][0] < .5:
                        continue
                    _, idx, along, across = choices[0]
                    # Other batches remain in the nearest-road/ambiguity test. Batching
                    # must never steal samples from a neighboring carriageway or hairpin.
                    idx = active.get(assignment[idx]['id'])
                    if idx is None:
                        continue
                    seen[idx] += 1
                    if adjusted and gps_values is not None:
                        gps = float(gps_values[p])
                        # LAS adjusted standard GPS time, not week time. Dates are approximate to seconds.
                        utc = gps + 1000000000 + 315964800 - 18
                        if 946684800 < utc < time.time() + 86400:
                            clocks[idx] = (min(clocks.get(idx, (utc, utc))[0], utc), max(clocks.get(idx, (utc, utc))[1], utc))
                    if idx not in reservoirs:
                        reservoirs[idx] = np.empty((limit, 4), dtype=np.float64)
                    slot = seen[idx] - 1 if seen[idx] <= limit else rng.randrange(seen[idx])
                    if slot < limit:
                        reservoirs[idx][slot] = [along, across, z, int(strips[p])]
    with open(output_path, 'w', encoding='utf-8', newline='\n') as output:
        for idx, section in enumerate(sections):
            samples = reservoirs[idx][:min(limit, seen[idx])].tolist() if idx in reservoirs else []
            output.write(json.dumps({'section_id': section['id'], 'samples': samples, 'total_suitable_points': seen[idx],
                                     'gps_utc_range': clocks.get(idx)}, allow_nan=False, separators=(',', ':')) + '\n')
            if output.tell() > manifest['max_output_bytes']:
                raise ValueError('LiDAR sample output budget reached')
    print(json.dumps({'decoded_points': total, 'unsuitable_returns': discarded, 'sections': len(sections)}))


if __name__ == '__main__':
    try:
        if len(sys.argv) == 2 and sys.argv[1] == '--probe':
            import laspy
            if not laspy.LazBackend.detect_available():
                raise RuntimeError('No LAZ decoding backend installed')
            print('LAS/LAZ decoder ready')
        elif len(sys.argv) == 3:
            run(sys.argv[1], sys.argv[2])
        else:
            raise ValueError('Usage: lidar-decode.py manifest.json samples.jsonl | --probe')
    except Exception as error:
        # No external URLs, credentials, or raw provider responses in errors.
        print('LiDAR decoder: ' + type(error).__name__ + ': ' + str(error)[:180], file=sys.stderr)
        sys.exit(1)
