<?php
use SweepLine\{BeamGroundMesh,BeamPolygon,BeamRaster,BeamRoadGround,BeamTerrainContact};

(function(): void {
    $n = 40;
    $raster = new BeamRaster($n, 400., str_repeat(pack('g', 10.), $n * $n), str_repeat(chr(100), $n * $n * 3));
    $layers = str_repeat("\0", $n * $n);
    $layers[9 * $n + 16] = "\2";
    $makeRoad = static fn($y,$z,$reverse=false) => ['road'=>$reverse?[[380.,$y,$z],[20.,$y,$z]]:[[20.,$y,$z],[380.,$y,$z]],
        'profiles'=>array_fill(0,2,['width_m'=>8.]),'spans'=>[]];
    $main = $makeRoad(88., 10.05);
    $return = $makeRoad(100., 10.05, true);
    $noop = static fn($m) => null;
    $xmls = [];
    $put = static function($file,$xml) use (&$xmls): void { $xmls[$file] = $xml; };
    $run = static fn($roads,$ground,$ownership) => BeamRoadGround::write($roads,$ground,0.,$ownership,$layers,'stock','fixture','/levels/test/',$put,$noop,64.);
    $fit = $run([$main,$return],$raster,$layers);
    check($fit['files'] === [] && $fit['layers'] === $layers && $fit['report']['native_cells_retained'] > 0, 'A fitting sub-cell median and both shoulders retain native materials and collision terrain');

    $rough = clone $raster;
    $rough->put(16, 9, 9.5);
    $localized = $run([$main,$return],$rough,$layers);
    check($localized['layers'][9*$n+16] === "\xff" && $localized['layers'][9*$n+4] === $layers[9*$n+4]
        && $localized['report']['replacement_cells'] < $localized['report']['native_cells_retained'], 'A median defect replaces only failing cells and their local transition');

    $return = $makeRoad(100., 11.05, true);
    $xmls = [];
    $refined = $run([$main,$return],$raster,$layers);
    $matches = [];
    $heights = [];
    $shared = true;
    $smooth = false;
    $hasTileSeam = false;
    $noPavementOverlap = true;
    foreach ($xmls as $file=>$xml) {
        preg_match('/id="positions-array"[^>]*>([^<]*)</',$xml,$positions);
        preg_match('/id="normals-array"[^>]*>([^<]*)</',$xml,$normalValues);
        $normals = array_chunk(array_map('floatval',preg_split('/\s+/',trim($normalValues[1]))),3);
        $verts = array_chunk(array_map('floatval',preg_split('/\s+/',trim($positions[1]))),3);
        foreach ($verts as $i=>$p) {
            $id = BeamGroundMesh::key($p);
            if (isset($matches[$id])) {
                [$prevZ,$prevNormal,$prevFile] = $matches[$id];
                $shared = $shared && abs($p[2]-$prevZ)<1e-6 && max(array_map(static fn($a,$b)=>abs($a-$b),$normals[$i],$prevNormal))<1e-6;
                if ($prevFile !== $file && abs($p[0]-160.)<1e-6) $hasTileSeam = true;
            }
            $matches[$id] = [$p[2],$normals[$i],$file];
            if ($i % 3 === 1 && $normals[$i] !== $normals[$i-1]) $smooth = true;
        }
        foreach (array_chunk($verts,3) as $tri) {
            $center = array_sum(array_column($tri,1))/3;
            $x = array_sum(array_column($tri,0))/3;
            if ($x > 20. && $x < 380. && (($center > 84. && $center < 92.) || ($center > 96. && $center < 104.))) $noPavementOverlap = false;
            for ($y=92;$y<=96;$y++) {
                $weights = BeamTerrainContact::weights([169.,$y],$tri);
                if ($weights && min($weights)>=-1e-8) $heights[$y][] = array_sum(array_map(static fn($w,$p)=>$w*$p[2],$weights,$tri));
            }
        }
    }
    $flatAcross = count($heights)===5;
    foreach ($heights as $y=>$samples) foreach ($samples as $height) $flatAcross = $flatAcross && abs($height-(10.+.25*($y-92)))<.003;
    check($flatAcross && $noPavementOverlap && $refined['report']['replacement_cells']>0, 'Sub-cell gap joins both road edges with a smooth collision grade and no ground over pavement');
    check($shared && $hasTileSeam && $smooth, 'Soft vertex normals and heights agree across materials and mesh tiles');

    $main['spans'] = [['start_m'=>80.,'end_m'=>220.]];
    $return['spans'] = [['start_m'=>140.,'end_m'=>280.,'clearance_m'=>5.]];
    $ownership = $layers;
    $ownership[9*$n+10] = "\xff";
    $structure = $run([$main,$return],$raster,$ownership);
    check($structure['layers'][9*$n+10] === "\xff" && $structure['layers'][9*$n+17] === $layers[9*$n+17]
        && $structure['report']['existing_hole_cells_skipped']>0, 'Grade-separated spans do not raise the median and tunnel ground keeps its own cells');

    $thin = [[[0.,0.],[0.01,0.],[0.01,10.],[0.,10.]],[[0.01,0.],[10.,0.],[10.,10.],[0.01,10.]]];
    $triangles = BeamGroundMesh::triangulate($thin,[],static fn($p)=>$p[0]*.25);
    check(count($triangles)===2 && abs(array_sum(array_map(static fn($t)=>BeamPolygon::cross(...$t)/2,$triangles))-100.)<1e-8,
        'Dissolving an artificial clipping cut removes its thin triangles without losing ground area');
    $station = [4.,0.];
    $withGrade = BeamGroundMesh::triangulate($thin,[],static fn($p)=>$p===$station?-.2:0.,[BeamGroundMesh::key($station)=>$station]);
    check(in_array([4.,0.,-.2],array_merge(...$withGrade),true)
        && abs(array_sum(array_map(static fn($t)=>BeamPolygon::cross(...$t)/2,$withGrade))-100.)<1e-8,
        'A grade change on a straight pavement edge remains a mesh vertex after clipping cuts are dissolved');
})();
