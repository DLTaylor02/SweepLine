<?php
declare(strict_types=1);
namespace SweepLine;

/** Keep native ground unless a local pavement contact needs sub-cell refinement. */
final class BeamRoadGround
{
    private const TILE_CELLS=16;
    private const TRIANGLE_BYTES=76;
    private const EDGE_CLEARANCE_M=0.05;
    private const MIN_NATIVE_CLEARANCE_M=0.01;
    private const MAX_NATIVE_EDGE_GAP_M=0.10;
    // Clipping nearly coincident boundaries can leave micrometre XY residuals.
    // Use the same tolerance for deciding a patch and holding its road contact.
    private const PAVEMENT_EDGE_EPSILON_M=0.00001;
    public static function write(iterable $surfaces,BeamRaster $raster,float $origin,string $layers,string $classification,string $style,string $prefix,string $path,callable $put,callable $progress,float $heightRange=0.): array
    {
        $geometry=tmpfile();if($geometry===false)throw new \RuntimeException('Cannot create private terrain refinement workspace.');
        try{
            $n=$raster->size;$step=$raster->side/$n;$blend=max(4.,min(8.,$step));$tiles=[];$count=0;$sourceId=0;$tileColumns=(int)ceil($n/self::TILE_CELLS);
            foreach($surfaces as $surface){
                $progress(null);
                if(isset($surface['triangles']))$triangles=($surface['triangles'])();
                else $triangles=BeamTerrainContact::ordinaryTriangles($surface['road'],$surface['profiles'],$surface['spans']??[],$surface['render']??null);
                foreach($triangles as $tri){
                    if(abs(BeamPolygon::cross(...$tri))<1e-8)continue;
                    $id=$count++;$flat=[];foreach($tri as $p)array_push($flat,...$p);$flat[]=$sourceId;
                    if(fwrite($geometry,pack('d9V',...$flat))!==self::TRIANGLE_BYTES)throw new \RuntimeException('Cannot write terrain refinement workspace.');
                    // Include two neighboring cells for consistent edge topology
                    // and normals across adjacent mesh tiles.
                    $xs=array_column($tri,0);$ys=array_column($tri,1);$margin=$blend+3*$step;
                    $loX=max(0,(int)floor((min($xs)-$margin)/$step));$hiX=min($n-2,(int)floor((max($xs)+$margin)/$step));
                    $loY=max(0,(int)floor((min($ys)-$margin)/$step));$hiY=min($n-2,(int)floor((max($ys)+$margin)/$step));
                    for($ty=intdiv($loY,self::TILE_CELLS);$ty<=intdiv($hiY,self::TILE_CELLS);$ty++)
                    for($tx=intdiv($loX,self::TILE_CELLS);$tx<=intdiv($hiX,self::TILE_CELLS);$tx++){
                        $key=$ty*$tileColumns+$tx;$tiles[$key]=($tiles[$key]??'').pack('V',$id);
                    }
                }unset($triangles);
                $sourceId++;
            }
            unset($surfaces,$surface,$tri,$flat);
            ksort($tiles);$files=[];$materials=[];$part=0;
            $report=['replacement_cells'=>0,'triangles'=>0,'source_pavement_triangles'=>$count,'existing_hole_cells_skipped'=>0,'edge_clearance_m'=>self::EDGE_CLEARANCE_M,'blend_width_m'=>$blend,
                'index_tile_cells'=>self::TILE_CELLS,'geometry_storage'=>'Private temporary file; compact tile-local cell index','minimum_face_batch'=>null,'maximum_face_batch'=>0,
                'inspected_cells'=>0,'required_cells'=>0,'transition_cells'=>0,'native_cells_retained'=>0,'maximum_native_edge_gap_m'=>0.,
                'selection_reasons'=>['edge_gap'=>0,'terrain_intrusion'=>0],'maximum_allowed_native_edge_gap_m'=>self::MAX_NATIVE_EDGE_GAP_M,'minimum_native_clearance_m'=>self::MIN_NATIVE_CLEARANCE_M,'pavement_edge_tolerance_m'=>self::PAVEMENT_EDGE_EPSILON_M,
                'slender_triangles'=>0,'triangles_over_45_degrees'=>0,
                'method'=>'Shared pavement contact for medians and shoulders. Keep fitting native cells; triangulate remaining gaps with joined edges, graded transitions and shared normals.'];
            $originalLayers=$layers;
            // Decide from the final shaped/quantized terrain, not road class or the
            // presence of curves/ramps elsewhere. Inspect exposed union boundaries:
            // internal pavement tessellation edges are not roadside terrain.
            $candidates=str_repeat("\0",$n*$n);$required=$candidates;$at=0;
            foreach($tiles as $tileKey=>$tileIds){
                foreach(self::cells($geometry,$tileIds,$tileKey,$tileColumns,$n,$step,$blend) as $key=>[$triangles]){
                    if(++$at%100===0)$progress(null);
                    if(($originalLayers[$key]??"\0")==="\xff"){$report['existing_hole_cells_skipped']++;continue;}
                    $candidates[$key]="\1";$report['inspected_cells']++;
                    $cell=self::cutCell(self::corners($key,$raster,$origin,$heightRange),$triangles,true);
                    $report['maximum_native_edge_gap_m']=max($report['maximum_native_edge_gap_m'],$cell['maximum_gap']);
                    foreach($cell['reasons'] as $reason)$report['selection_reasons'][$reason]++;
                    if($cell['reasons']){$required[$key]="\1";$report['required_cells']++;}
                }
            }
            unset($cell,$triangles);
            $selected=self::selection($required,$candidates,$n,max(1,(int)ceil($blend/$step)),$progress);
            $selectedCount=substr_count($selected,"\1");$report['transition_cells']=$selectedCount-$report['required_cells'];
            $report['native_cells_retained']=$report['inspected_cells']-$selectedCount;
            unset($required,$candidates);
            if(!$selectedCount)return ['files'=>[],'materials'=>[],'layers'=>$layers,'report'=>$report];
            foreach($tiles as $tileKey=>$tileIds){
                $progress(null);
                $tile=self::patch($geometry,$tileIds,$tileKey,$tileColumns,$raster,$origin,$heightRange,$blend,$selected,$layers,$report,$progress);
                $batch=self::faceBatch();
                foreach(array_chunk($tile['faces'],$batch) as $faces){
                    $report['minimum_face_batch']=min($report['minimum_face_batch']??count($faces),count($faces));$report['maximum_face_batch']=max($report['maximum_face_batch'],count($faces));
                    $ground=BeamGroundMaterials::prepare(['vertices'=>$tile['vertices'],'normals'=>$tile['normals'],'faces'=>$faces],$classification,$raster,$style,$prefix,$path,$progress);
                    $files=array_merge($files,BeamGroundMaterials::write($ground,'art/terrains/road-ground-'.$part++.'.dae',$put));
                    $materials+=$ground['materials'];unset($ground);
                }
                unset($tile);
            }
            return ['files'=>$files,'materials'=>$materials,'layers'=>$layers,'report'=>$report];
        }finally{fclose($geometry);}
    }
    /** Read one compact tile at a time; the selection pass never retains whole-map geometry. */
    private static function cells($geometry,string $tileIds,int $tileKey,int $tileColumns,int $n,float $step,float $blend,?string $selected=null,int $halo=0): \Generator
    {
        $tx=$tileKey%$tileColumns;$ty=intdiv($tileKey,$tileColumns);$cells=[];$packed='';$local=0;
        for($offset=0;$offset<strlen($tileIds);$offset+=4){
            $id=unpack('V',substr($tileIds,$offset,4))[1];
            if(fseek($geometry,$id*self::TRIANGLE_BYTES)!==0||strlen($bytes=fread($geometry,self::TRIANGLE_BYTES))!==self::TRIANGLE_BYTES)throw new \RuntimeException('Cannot read terrain refinement workspace.');
            $v=array_values(unpack('d9/Vsource',$bytes));$packed.=$bytes;$xs=[$v[0],$v[3],$v[6]];$ys=[$v[1],$v[4],$v[7]];$margin=$blend;
            $loX=max(0,$tx*self::TILE_CELLS-$halo,(int)floor((min($xs)-$margin)/$step));$hiX=min($n-2,($tx+1)*self::TILE_CELLS-1+$halo,(int)floor((max($xs)+$margin)/$step));
            $loY=max(0,$ty*self::TILE_CELLS-$halo,(int)floor((min($ys)-$margin)/$step));$hiY=min($n-2,($ty+1)*self::TILE_CELLS-1+$halo,(int)floor((max($ys)+$margin)/$step));
            $entry=pack('V',$local++);
            for($y=$loY;$y<=$hiY;$y++)for($x=$loX;$x<=$hiX;$x++){
                $key=$y*$n+$x;if($selected!==null&&$selected[$key]!=="\1")continue;$cells[$key]=($cells[$key]??'').$entry;
            }
        }
        ksort($cells);
        foreach(array_keys($cells) as $key){
            $ids=$cells[$key];unset($cells[$key]);$triangles=[];$sourceIds=[];
            foreach(unpack('V*',$ids) as $id){$v=array_values(unpack('d9/Vsource',substr($packed,$id*self::TRIANGLE_BYTES,self::TRIANGLE_BYTES)));$triangles[]=[array_slice($v,0,3),array_slice($v,3,3),array_slice($v,6,3)];$sourceIds[]=$v[9];}
            yield $key=>[$triangles,$sourceIds];
        }
    }
    private static function corners(int $key,BeamRaster $raster,float $origin,float $heightRange): array
    {
        $n=$raster->size;$step=$raster->side/$n;$x=$key%$n;$y=intdiv($key,$n);$corners=[];
        foreach([[0,0],[1,0],[1,1],[0,1]] as [$dx,$dy])$corners[]=[($x+$dx)*$step,($y+$dy)*$step,$raster->nativeVertex($x+$dx,$y+$dy,$origin,$heightRange)];
        return $corners;
    }
    private static function nativeAt(array $p,array $corners): float
    {
        [$a,$b,$c,$d]=$corners;$tx=($p[0]-$a[0])/($b[0]-$a[0]);$ty=($p[1]-$a[1])/($d[1]-$a[1]);
        return $tx>=$ty?(1-$tx)*$a[2]+($tx-$ty)*$b[2]+$ty*$c[2]:(1-$ty)*$a[2]+$tx*$c[2]+($ty-$tx)*$d[2];
    }
    private static function cutCell(array $corners,array $triangles,bool $inspect): array
    {
        $pieces=[[$corners[0],$corners[1],$corners[2]],[$corners[0],$corners[2],$corners[3]]];$intrusion=false;$gap=false;$maximum=0.;
        foreach($triangles as $cut){
            if(max(array_column($cut,0))<$corners[0][0]||min(array_column($cut,0))>$corners[2][0]||max(array_column($cut,1))<$corners[0][1]||min(array_column($cut,1))>$corners[2][1])continue;
            if(BeamPolygon::cross(...$cut)<0)$cut=array_reverse($cut);
            $next=[];foreach($pieces as $piece){
                $intersection=BeamTerrainContact::clip(array_map(static fn($p)=>array_slice($p,0,2),$piece),$cut);
                if(abs(BeamPolygon::area($intersection))>1e-8){
                    if($inspect&&!$intrusion)foreach($intersection as $p){
                        $z=0.;foreach(BeamTerrainContact::weights($p,$cut) as $k=>$w)$z+=$w*$cut[$k][2];
                        if($z-self::nativeAt($p,$corners)<self::MIN_NATIVE_CLEARANCE_M-1e-6){$intrusion=true;break;}
                    }
                    array_push($next,...BeamJunctionBoundary::subtract($piece,$cut));
                }else $next[]=$piece;
            }$pieces=$next;
        }
        if($inspect)foreach($pieces as $piece){
            if(abs(BeamPolygon::area($piece))<1e-8)continue;
            foreach($piece as $p){
                $edge=null;
                foreach($triangles as $tri)foreach([0,1,2] as $i){
                    $a=$tri[$i];$b=$tri[($i+1)%3];[$distance,$dx,$dy]=BeamLanes::distance($p,$a,$b);
                    if($distance>self::PAVEMENT_EDGE_EPSILON_M)continue;$length2=$dx*$dx+$dy*$dy;
                    $t=$length2>1e-12?max(0.,min(1.,(($p[0]-$a[0])*$dx+($p[1]-$a[1])*$dy)/$length2)):0.;
                    $z=$a[2]+$t*($b[2]-$a[2]);$edge=$edge===null?$z:min($edge,$z);
                }
                if($edge===null)continue;$clearance=$edge-self::nativeAt($p,$corners);$maximum=max($maximum,$clearance);
                if($clearance>self::MAX_NATIVE_EDGE_GAP_M+1e-6)$gap=true;
                if($clearance<self::MIN_NATIVE_CLEARANCE_M-1e-6)$intrusion=true;
            }
        }
        return ['pieces'=>$pieces,'maximum_gap'=>$maximum,'reasons'=>array_keys(array_filter(['edge_gap'=>$gap,'terrain_intrusion'=>$intrusion]))];
    }
    private static function selection(string $required,string $candidates,int $n,int $rings,callable $progress): string
    {
        $selected=$required;
        // Packed masks bound memory independently of the number of road samples.
        for($y=0;$y<$n-1;$y++){
            if($y%32===0)$progress(null);
            for($x=0;$x<$n-1;$x++)if($required[$y*$n+$x]==="\1"){
                for($iy=max(0,$y-$rings);$iy<=min($n-2,$y+$rings);$iy++)for($ix=max(0,$x-$rings);$ix<=min($n-2,$x+$rings);$ix++){
                    $key=$iy*$n+$ix;if($candidates[$key]==="\1")$selected[$key]="\1";
                }
            }
        }
        return $selected;
    }

    private static function patch($geometry,string $tileIds,int $tileKey,int $tileColumns,BeamRaster $raster,float $origin,float $heightRange,float $blend,string $selected,string &$layers,array &$report,callable $progress): array
    {
        $n = $raster->size;
        $step = $raster->side / $n;
        $left = ($tileKey % $tileColumns) * self::TILE_CELLS;
        $bottom = intdiv($tileKey, $tileColumns) * self::TILE_CELLS;
        $vertices = $faces = $normals = [];
        for ($y = $bottom; $y < min($n - 1, $bottom + self::TILE_CELLS); $y++) {
            if (str_contains(substr($selected, $y * $n + $left, min(self::TILE_CELLS, $n - 1 - $left)), "\1")) break;
        }
        if ($y >= min($n - 1, $bottom + self::TILE_CELLS)) return compact('vertices', 'faces', 'normals');

        $pieces = $seams = $stations = [];
        $cellCount = 0;
        foreach (self::cells($geometry, $tileIds, $tileKey, $tileColumns, $n, $step, $blend, $selected, 2) as $key => [$triangles]) {
            if (++$cellCount % 50 === 0) $progress(null);
            $corners = self::corners($key, $raster, $origin, $heightRange);
            $pieces[$key] = self::cutCell($corners, $triangles, false)['pieces'];
            $points = [];
            foreach ($pieces[$key] as $polygon) foreach ($polygon as $point) $points[BeamGroundMesh::key($point)] = array_slice($point, 0, 2);
            foreach ($triangles as $triangle) foreach ($triangle as $point) {
                if ($point[0] < $corners[0][0] - 1e-7 || $point[0] > $corners[2][0] + 1e-7
                    || $point[1] < $corners[0][1] - 1e-7 || $point[1] > $corners[2][1] + 1e-7) continue;
                $stations[$key][BeamGroundMesh::key($point)] = array_slice($point, 0, 2);
            }
            foreach ($points + ($stations[$key] ?? []) as $id => $point) {
                if (abs($point[0] - $corners[0][0]) <= 1e-7) $seams['x'][$key][$id] = $point;
                if (abs($point[0] - $corners[2][0]) <= 1e-7) $seams['x'][$key + 1][$id] = $point;
                if (abs($point[1] - $corners[0][1]) <= 1e-7) $seams['y'][$key][$id] = $point;
                if (abs($point[1] - $corners[2][1]) <= 1e-7) $seams['y'][$key + $n][$id] = $point;
            }
        }

        $lookup = [];
        $reach = (int) ceil($blend / $step);
        foreach (self::cells($geometry, $tileIds, $tileKey, $tileColumns, $n, $step, $blend, $selected, 1) as $key => [$triangles, $sources]) {
            if (++$cellCount % 50 === 0) $progress(null);
            $x = $key % $n;
            $y = intdiv($key, $n);
            $core = $x >= $left && $x < $left + self::TILE_CELLS && $y >= $bottom && $y < $bottom + self::TILE_CELLS;
            if ($core) {
                $layers[$key] = "\xff";
                $report['replacement_cells']++;
            }
            if (!$pieces[$key]) continue;
            $neighbors = [];
            for ($ny = max(0, $y - $reach); $ny <= min($n - 2, $y + $reach); $ny++) {
                for ($nx = max(0, $x - $reach); $nx <= min($n - 2, $x + $reach); $nx++) {
                    if ($selected[$ny * $n + $nx] !== "\1") $neighbors[] = [$nx * $step, $ny * $step];
                }
            }
            $height = static fn(array $p): float => self::patchHeight($p, $triangles, $sources, $raster, $origin, $heightRange, $blend, $neighbors);
            $edgePoints = ($seams['x'][$key] ?? []) + ($seams['x'][$key + 1] ?? []) + ($seams['y'][$key] ?? []) + ($seams['y'][$key + $n] ?? []);
            foreach (BeamGroundMesh::triangulate($pieces[$key], $edgePoints, $height, $stations[$key] ?? []) as $triangle) {
                $face = [];
                foreach ($triangle as $point) {
                    $id = BeamGroundMesh::key($point);
                    if (!isset($lookup[$id])) {
                        $lookup[$id] = count($vertices);
                        $vertices[] = $point;
                        $normals[] = [0., 0., 0.];
                    }
                    $face[] = $lookup[$id];
                }
                if (count(array_unique($face)) !== 3) continue;
                [$a, $b, $c] = array_map(static fn($id) => $vertices[$id], $face);
                $u = [$b[0] - $a[0], $b[1] - $a[1], $b[2] - $a[2]];
                $v = [$c[0] - $a[0], $c[1] - $a[1], $c[2] - $a[2]];
                $normal = [$u[1] * $v[2] - $u[2] * $v[1], $u[2] * $v[0] - $u[0] * $v[2], $u[0] * $v[1] - $u[1] * $v[0]];
                if ($normal[2] <= 1e-8) continue;
                foreach ($face as $id) for ($axis = 0; $axis < 3; $axis++) $normals[$id][$axis] += $normal[$axis];
                if (!$core) continue;
                $faces[] = $face;
                $report['triangles']++;
                $longest2 = max($u[0] ** 2 + $u[1] ** 2, $v[0] ** 2 + $v[1] ** 2, ($u[0] - $v[0]) ** 2 + ($u[1] - $v[1]) ** 2);
                $report['slender_triangles'] += (int) ($longest2 / $normal[2] > 100);
                $report['triangles_over_45_degrees'] += (int) (hypot($normal[0], $normal[1]) > $normal[2]);
            }
        }
        foreach ($normals as $id => &$normal) {
            $point = $vertices[$id];
            if (self::boundary($point, $selected, $n, $step)) $normal = self::nativeNormal($point, $raster, $origin, $heightRange);
            $length = sqrt($normal[0] ** 2 + $normal[1] ** 2 + $normal[2] ** 2);
            $normal = $length > 1e-10 ? [$normal[0] / $length, $normal[1] / $length, $normal[2] / $length] : [0., 0., 1.];
        }
        unset($normal);
        return compact('vertices', 'faces', 'normals');
    }

    private static function patchHeight(array $p,array $triangles,array $sources,BeamRaster $raster,float $origin,float $heightRange,float $blend,array $nativeCells): float
    {
        $native = $raster->nativeHeight($p[0], $p[1], $origin, $heightRange);
        $step = $raster->side / $raster->size;
        $distanceToNative = $blend;
        foreach ($nativeCells as [$x, $y]) {
            $distanceToNative = min($distanceToNative, hypot(max(0., $x - $p[0], $p[0] - $x - $step), max(0., $y - $p[1], $p[1] - $y - $step)));
        }
        // Keep the exact height of retained terrain, including tunnel-owned cells.
        if ($distanceToNative <= 1e-7) return $native;

        $nearest = [];
        $edge = null;
        foreach ($triangles as $id => $triangle) {
            $source = $sources[$id];
            for ($i = 0; $i < 3; $i++) {
                $a = $triangle[$i];
                $b = $triangle[($i + 1) % 3];
                $dx = $b[0] - $a[0];
                $dy = $b[1] - $a[1];
                $length2 = $dx * $dx + $dy * $dy;
                if ($length2 < 1e-12) continue;
                $t = max(0., min(1., (($p[0] - $a[0]) * $dx + ($p[1] - $a[1]) * $dy) / $length2));
                $vx = $a[0] + $t * $dx - $p[0];
                $vy = $a[1] + $t * $dy - $p[1];
                $distance2 = $vx * $vx + $vy * $vy;
                if ($distance2 >= $blend * $blend) continue;
                $z = $a[2] + $t * ($b[2] - $a[2]) - self::EDGE_CLEARANCE_M;
                if ($distance2 <= self::PAVEMENT_EDGE_EPSILON_M ** 2) {
                    $edge = $edge === null ? $z : min($edge, $z);
                    continue;
                }
                if ($distance2 > ($nearest[$source][0] ?? INF)) continue;
                if (isset($nearest[$source]) && $distance2 === $nearest[$source][0] && $z >= $nearest[$source][1]) continue;
                $nearest[$source] = [$distance2, $z, $vx, $vy];
            }
        }
        if ($edge !== null) return $edge;
        if (!$nearest) return $native;
        $constraints = [];
        $distanceToRoad = INF;
        $weightedHeight = $totalWeight = 0.;
        foreach ($nearest as [$d2, $z, $vx, $vy]) {
            $distance = sqrt($d2);
            // Fade the road-to-native height difference and carry the existing
            // ground slope into the join.
            $weight = (1 - $distance / $blend) ** 2 / $distance;
            $contactHeight = $raster->nativeHeight($p[0] + $vx, $p[1] + $vy, $origin, $heightRange);
            $weightedHeight += $weight * ($native + $z - $contactHeight);
            $totalWeight += $weight;
            $distanceToRoad = min($distanceToRoad, $distance);
            $constraints[] = [$distance, $z, $vx, $vy];
        }
        $target = $weightedHeight / $totalWeight;
        $influence = self::smooth(1 - $distanceToRoad / $blend);
        // Across a narrow gap, carry the cross slope between facing edges instead
        // of pulling the middle of the median back down to the old heightfield.
        if (count($constraints) >= 2) {
            usort($constraints, static fn($a,$b) => $a <=> $b);
            [$d1, $z1, $x1, $y1] = $constraints[0];
            [$d2, $z2, $x2, $y2] = $constraints[1];
            $span = $d1 + $d2;
            if ($span < $blend) {
                $opposition = -($x1 * $x2 + $y1 * $y2) / ($d1 * $d2);
                $across = self::smooth(2 * $opposition - 1) * self::smooth(2 * (1 - $span / $blend));
                $target += $across * (($z1 * $d2 + $z2 * $d1) / $span - $target);
                $influence += $across * (1 - $influence);
            }
        }
        // Even an isolated cell has a continuous transition from road to native
        // ground. Pinning its four corners alone would leave a ledge at the edge.
        $influence *= 1 - (1 - $distanceToNative / $blend) ** 2 * (1 - self::smooth($distanceToNative / ($distanceToRoad + $distanceToNative)));
        return $native + $influence * ($target - $native);
    }

    private static function smooth(float $t): float
    {
        $t = max(0., min(1., $t));
        return $t * $t * (3 - 2 * $t);
    }

    private static function nativeNormal(array $p,BeamRaster $raster,float $origin,float $heightRange): array
    {
        $step = $raster->side / $raster->size;
        $x = $p[0] / $step;
        $y = $p[1] / $step;
        $ix = (int) floor($x);
        $iy = (int) floor($y);
        $dx = $dy = 0.;
        $height = static fn($x,$y) => $raster->nativeVertex($x, $y, $origin, $heightRange);
        for ($j = 0; $j <= 1; $j++) for ($i = 0; $i <= 1; $i++) {
            $weight = ($i ? $x - $ix : 1 - $x + $ix) * ($j ? $y - $iy : 1 - $y + $iy) / (2 * $step);
            $cx = $ix + $i;
            $cy = $iy + $j;
            $dx += $weight * ($height($cx + 1, $cy) - $height($cx - 1, $cy));
            $dy += $weight * ($height($cx, $cy + 1) - $height($cx, $cy - 1));
        }
        return [-$dx, -$dy, 1.];
    }
    /** Pin shared grid edges, not the entire interior of a cell whose corners are pinned. */
    private static function boundary(array $p,string $selected,int $n,float $step): bool
    {
        $gx=$p[0]/$step;$gy=$p[1]/$step;
        if(abs($gx-round($gx))>1e-7&&abs($gy-round($gy))>1e-7)return false;
        foreach([(int)floor($gx-1e-7),(int)floor($gx+1e-7)] as $x)foreach([(int)floor($gy-1e-7),(int)floor($gy+1e-7)] as $y)
            if($x>=0&&$y>=0&&$x<$n-1&&$y<$n-1&&$selected[$y*$n+$x]!=="\1")return true;
        return false;
    }
    private static function faceBatch(): int
    {
        gc_mem_caches();
        // Account for material preparation as well as serialization before either allocates.
        return max(32,min(2000,intdiv(BeamGroundMaterials::batchSize(),4)));
    }
}
