"""Actual LAS/LAZ I/O regression with synthetic geometry and class/return flags."""
import json
from pathlib import Path
import subprocess
import sys
import tempfile
import laspy
import numpy as np

root = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix='sl-lidar-decoder-') as tmp:
    directory = Path(tmp)
    header = laspy.LasHeader(point_format=6, version='1.4')
    header.scales = [.001, .001, .001]
    cloud = laspy.LasData(header)
    xyz = [(50 + u, 50 - v, 100 + .12*u + .06*v) for u in np.arange(-7, 7.1, .5) for v in np.arange(-2.7, 2.71, .3)]
    # Trees and withheld/synthetic/overlap/oblique/multiple-return points are distinct cases.
    good_count = len(xyz)
    xyz.extend([(50, 50, 105)] * 6)
    cloud.x, cloud.y, cloud.z = np.array(xyz).T
    cloud.classification = np.full(len(xyz), 2, dtype=np.uint8)
    cloud.return_number = np.ones(len(xyz), dtype=np.uint8)
    cloud.number_of_returns = np.ones(len(xyz), dtype=np.uint8)
    cloud.classification[good_count] = 5
    cloud.withheld[good_count + 1] = 1
    cloud.synthetic[good_count + 2] = 1
    cloud.overlap[good_count + 3] = 1
    cloud.scan_angle[good_count + 4] = 6000
    cloud.number_of_returns[good_count + 5] = 2
    laz = directory / 'fixture.laz'
    cloud.write(laz)
    manifest = {'sections': [{'id': 0, 'mx': 50, 'my': 50, 'scale': 1, 'tx': 1, 'ty': 0, 'half_width_m': 2.8, 'half_length_m': 8}],
                'files': [str(laz)], 'sample_limit': 1024, 'max_seconds': 10, 'max_points': 10000, 'max_output_bytes': 1048576}
    config, output = directory / 'input.json', directory / 'output.jsonl'
    config.write_text(json.dumps(manifest))
    subprocess.run([sys.executable, str(root / 'bin/lidar-decode.py'), str(config), str(output)], check=True, timeout=20, capture_output=True)
    result = json.loads(output.read_text())
    assert result['total_suitable_points'] == good_count
    assert len(result['samples']) == good_count
    assert max(abs(z - (100 + .12*u + .06*v)) for u, v, z, strip in result['samples']) < .0011
    # A neighboring carriageway/hairpin outside this batch still competes for points.
    neighbor = dict(manifest['sections'][0], id=1)
    manifest['assignment_sections'] = manifest['sections'] + [neighbor]
    config.write_text(json.dumps(manifest))
    subprocess.run([sys.executable, str(root / 'bin/lidar-decode.py'), str(config), str(output)], check=True, timeout=20, capture_output=True)
    assert json.loads(output.read_text())['total_suitable_points'] == 0
    del manifest['assignment_sections']
    manifest['max_points'] = 1
    config.write_text(json.dumps(manifest))
    failure = subprocess.run([sys.executable, str(root / 'bin/lidar-decode.py'), str(config), str(output)], capture_output=True, timeout=20)
    assert failure.returncode != 0 and b'point budget' in failure.stderr
print('PASS native LAZ decoder: exact slopes, unsuitable returns, cross-batch ambiguity and point budget')
