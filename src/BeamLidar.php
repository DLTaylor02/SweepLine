<?php
declare(strict_types=1);
namespace SweepLine;
use PDO;

/** Free USGS 3DEP EPT mirror. Only intersecting octree nodes, never a whole project. */
final class BeamLidar
{
    public const CATALOG='https://usgs.entwine.io/boundaries/resources.geojson';
    public const ROOT='https://s3-us-west-2.amazonaws.com/usgs-lidar-public/';
    public const INDEX='https://index.nationalmap.gov/arcgis/rest/services/3DEPElevationIndex/MapServer/8/query';
    private array $limits;
    private int $bytes=0;
    private int $requests=0;
    private float $started;
    public function __construct(private ?\Closure $download=null,private ?\Closure $decode=null,?array $limits=null)
    {$this->limits=$limits??BeamBankFit::config();$this->started=microtime(true);}
    private function checkpoint(callable $progress): void
    {
        $progress(null);
        if(microtime(true)-$this->started>$this->limits['max_seconds'])throw new BeamLidarLimit('Banking analysis time budget reached.','time_budget',false,true);
    }
    private function get(string $url,string $file,int $max,callable $progress): array
    {
        if(!str_starts_with($url,self::ROOT)&&!str_starts_with($url,self::INDEX.'?')&&$url!==self::CATALOG)throw new \RuntimeException('Unsupported LiDAR provider URL.');
        $this->checkpoint($progress);$max=min($max,$this->limits['max_download_bytes']-$this->bytes);
        if($max<=0)throw new BeamLidarLimit('Banking download allowance reached.','download_budget',false,true);
        if($this->requests>=$this->limits['max_requests'])throw new BeamLidarLimit('Banking request allowance reached.','request_budget',false,true);
        $this->requests++;
        try{($this->download??[Download::class,'file'])($url,$file,$max,null,function()use($progress){$this->checkpoint($progress);},min(45,max(1,(int)($this->limits['max_seconds']-(microtime(true)-$this->started)))));}
        catch(\Throwable $e){$this->bytes+=$max;throw $e;}
        clearstatcache(true,$file);$size=filesize($file);$this->bytes+=$size;if($size>$max)throw new \RuntimeException('LiDAR response exceeds acquisition budget.');
        return ['bytes'=>$size,'sha256'=>hash_file('sha256',$file)];
    }
    /** Stream the catalog one feature at a time; decoded nationwide geometry never resides in PHP. */
    public static function features(string $file): \Generator
    {
        $h=fopen($file,'rb');if(!$h)throw new \RuntimeException('Cannot read LiDAR catalog.');
        try{
            $head=fread($h,4096);if(!preg_match('/"features"\s*:\s*\[/',$head,$match,PREG_OFFSET_CAPTURE))throw new \RuntimeException('Invalid LiDAR catalog.');
            fseek($h,$match[0][1]+strlen($match[0][0]));$depth=0;$quoted=false;$escape=false;$object='';
            while(!feof($h)){$block=fread($h,65536);for($i=0,$n=strlen($block);$i<$n;$i++){
                $ch=$block[$i];if(!$depth){if($ch===']')return;if($ch!=='{')continue;$depth=1;$object='{';continue;}
                $object.=$ch;if(strlen($object)>1048576)throw new \RuntimeException('LiDAR coverage feature is too large.');
                if($quoted){if($escape)$escape=false;elseif($ch==='\\')$escape=true;elseif($ch==='"')$quoted=false;continue;}
                if($ch==='"')$quoted=true;elseif($ch==='{')$depth++;elseif($ch==='}'&&--$depth===0){yield json_decode($object,true,64,JSON_THROW_ON_ERROR);$object='';}
            }}
            throw new \RuntimeException('Incomplete LiDAR catalog.');
        }finally{fclose($h);}
    }
    public static function mercator(float $lon,float $lat): array
    {return [6378137*deg2rad($lon),6378137*log(tan(M_PI/4+deg2rad($lat)/2))];}
    public static function geographic(float $x,float $y): array
    {return [rad2deg($x/6378137),rad2deg(2*atan(exp($y/6378137))-M_PI/2)];}
    public static function coverage(array $geometry,array $section): bool
    {
        $polygons=($geometry['type']??'')==='Polygon'?[$geometry['coordinates']]:($geometry['coordinates']??[]);
        foreach($polygons as $rings){if(!$rings||!BeamPolygon::inside([$section['lon'],$section['lat']],$rings[0]))continue;$hole=false;foreach(array_slice($rings,1) as $ring)if(BeamPolygon::inside([$section['lon'],$section['lat']],$ring)){$hole=true;break;}if(!$hole)return true;}
        return false;
    }
    public static function sections(array $plan,callable $project,?array $config=null): array
    {
        $c=$config??BeamBankFit::config();$out=[];$all=[];
        $tracks=[['name'=>'primary','points'=>$plan['points'],'sources'=>$plan['sources'],'bridges'=>$plan['bridges']??[],'tunnels'=>$plan['tunnels']??[]],...($plan['carriageways']??[])];
        foreach($tracks as $track){$points=$track['points'];$chain=[0.];for($i=1;$i<count($points);$i++)$chain[]=$chain[$i-1]+hypot($points[$i][0]-$points[$i-1][0],$points[$i][1]-$points[$i-1][1]);
            $length=end($chain);$at=1;
            for($station=$c['section_m']/2;$station<$length;$station+=$c['section_m']){
                while($at<count($chain)-1&&$chain[$at]<$station)$at++;
                $a=$points[$at-1];$b=$points[$at];$segment=max(.001,$chain[$at]-$chain[$at-1]);$t=($station-$chain[$at-1])/$segment;$p=[$a[0]+($b[0]-$a[0])*$t,$a[1]+($b[1]-$a[1])*$t];$dx=($b[0]-$a[0])/$segment;$dy=($b[1]-$a[1])/$segment;
                $profile=BeamLanes::profiles([$p],$track['sources'],$plan['bounds'])[0];$reason=null;$nearest=INF;$surface=null;
                foreach($track['sources'] as $source)for($j=1;$j<count($source['points']);$j++){$distance=BeamLanes::distance($p,$source['points'][$j-1],$source['points'][$j])[0];if($distance<$nearest){$nearest=$distance;$surface=$source['tags']['surface']??null;}}
                if(Surface::classify([$surface])==='unpaved')$reason='mapped_unpaved_surface';
                foreach(array_merge($track['bridges']??[],$track['tunnels']??[]) as $span)if($station>=$span['start_m']-$c['structure_transition_m']&&$station<=$span['end_m']+$c['structure_transition_m'])$reason='structure_requires_deck_evidence';
                $id=count($all);$all[]=['id'=>$id,'track'=>$track['name'],'station_m'=>$station,'point'=>$p,'tangent'=>[$dx,$dy],'width_m'=>$profile['width_m'],'excluded'=>$reason,'evidence'=>[]];
                $out[]=$p;$out[]=[$p[0]+$dx,$p[1]+$dy];
                if(count($all)>$c['max_sections'])throw new \RuntimeException('Banking section budget exceeded; the existing flat cross section is retained.');
            }
        }
        if(!$out)return [];$mercator=$project($out);
        foreach($all as $i=>&$s){[$mx,$my]=$mercator[$i*2];[$x,$y]=$mercator[$i*2+1];$length=hypot($x-$mx,$y-$my)?:1.;[$lon,$lat]=self::geographic($mx,$my);
            $s+=['mx'=>$mx,'my'=>$my,'tx'=>($x-$mx)/$length,'ty'=>($y-$my)/$length,'scale'=>cos(deg2rad($lat)),'lon'=>$lon,'lat'=>$lat,'half_length_m'=>$c['window_m']/2,'half_width_m'=>min($s['width_m']*$c['interior_fraction']/2,max(0.,$s['width_m']/2-$c['alignment_margin_m']))];
        }unset($s);return $all;
    }
    /** Intersection of an EPT octree XY box with at least one small pavement corridor window. */
    public static function overlaps(array $bounds,array $sections): bool
    {
        foreach($sections as $s){$r=($s['half_length_m']+$s['half_width_m'])/$s['scale'];if($s['mx']+$r>=$bounds[0]&&$s['mx']-$r<=$bounds[3]&&$s['my']+$r>=$bounds[1]&&$s['my']-$r<=$bounds[4])return true;}return false;
    }
    public static function nodeBounds(array $root,string $key): array
    {
        if(!preg_match('/^(\d{1,2})-(\d+)-(\d+)-(\d+)$/D',$key,$m)||($depth=(int)$m[1])>24)throw new \RuntimeException('Invalid EPT node key.');
        $size=2**$depth;$out=[];for($i=0;$i<3;$i++){if((int)$m[$i+2]>=$size)throw new \RuntimeException('EPT node outside octree.');$step=($root[$i+3]-$root[$i])/$size;$out[$i]=$root[$i]+(int)$m[$i+2]*$step;$out[$i+3]=$out[$i]+$step;}ksort($out);return array_values($out);
    }
    /** Normalize documented mirror wrappers only; never fuzzy-match a neighboring work unit. */
    public static function workunit(string $name): string
    {return preg_replace('/_LAS_\d{4}$/i','',preg_replace('/^USGS_LPC_/i','',trim($name)));}

    public static function metadata(string $name,array $records): array
    {
        $matches=[];$core=strtolower(self::workunit($name));
        foreach($records as $record){$r=$record['attributes']??$record;if(strtolower(self::workunit((string)($r['workunit']??'')))!==$core)continue;
            // Spatial metadata can contain several identical footprint rows for one survey.
            $identity=[];foreach(['project','workunit','collect_start','collect_end','ql','vert_crs'] as $field)$identity[$field]=is_string($r[$field]??null)?strtolower(trim($r[$field])):($r[$field]??null);
            foreach(['collect_start','collect_end'] as $field)if(is_numeric($identity[$field]))$identity[$field]=(float)$identity[$field];
            $identity['workunit']=$core;$matches[json_encode($identity,JSON_THROW_ON_ERROR)]=$r;
        }
        $source=['id'=>'usgs-ept:'.$name,'provider'=>'USGS 3DEP public EPT mirror','category'=>'airborne-lidar','condition'=>'existing','license'=>'US Government public domain','collection_date_basis'=>null,'vertical_units'=>null,'reconstructed_at'=>null,
            'metadata_match'=>['status'=>count($matches)===1?'matched':($matches?'conflicting':'not_found'),'workunit'=>self::workunit($name),'distinct_records'=>count($matches)]];
        if(count($matches)===1){$r=reset($matches);foreach(['collect_start'=>'collected_start','collect_end'=>'collected_end'] as $from=>$to)if(is_numeric($r[$from]??null)&&$r[$from]>0)$source[$to]=gmdate('Y-m-d',(int)($r[$from]/1000));
            if(isset($source['collected_end']))$source['collection_date_basis']='USGS work-unit collection dates';
            $source['quality_level']=$r['ql']??null;$source['vertical_crs']=$r['vert_crs']??null;$source['metadata_url']=$r['metadata_link']??null;
            $vertical=strtolower(trim((string)($r['vert_crs']??'')));
            if(preg_match('/^(?:epsg\s*:\s*)?5703$/D',$vertical)||preg_match('/\b(metre|meter)s?\b/',$vertical)){$source['vertical_units']='metres';$source['vertical_units_basis']='USGS work-unit vertical CRS';}
        }
        return $source;
    }

    /** Paginate the index; an empty/error/truncated response is not verified metadata. */
    private function index(array $query,string $dir,callable $progress,array &$report,string $kind): array
    {
        $records=[];$offset=0;
        for($page=0;$page<$this->limits['max_metadata_pages'];$page++){
            $entry=['kind'=>$kind,'offset'=>$offset];
            try{
                $hash=$this->get(self::INDEX.'?'.http_build_query($query+['f'=>'json','outFields'=>'project,workunit,collect_start,collect_end,ql,vert_crs,metadata_link','returnGeometry'=>'false','orderByFields'=>'OBJECTID','resultRecordCount'=>100,'resultOffset'=>$offset]),$dir.'/banking-index.json',2097152,$progress);
                $data=json_decode(file_get_contents($dir.'/banking-index.json'),true,64,JSON_THROW_ON_ERROR);
                if(isset($data['error'])||!is_array($data['features']??null))throw new \RuntimeException('USGS metadata query did not return valid records.');
                $entry+=$hash+['records'=>count($data['features']),'truncated'=>!empty($data['exceededTransferLimit'])];$report['metadata_queries'][]=$entry;
                $records=array_merge($records,$data['features']);
                if(empty($data['exceededTransferLimit']))return $records;
                if(!$data['features'])throw new \RuntimeException('USGS metadata pagination returned no further records.');
                $offset+=count($data['features']);
            }catch(JobCancelled $e){throw $e;}catch(\Throwable $e){$report['metadata_queries'][]=$entry+['error'=>substr($e->getMessage(),0,200)];return $records;}
        }
        $report['rejections'][]='Metadata pagination allowance reached; unresolved work units remain unverified.';
        return $records;
    }

    /** Full-resolution planning for ONE batch, including every intersecting ancestor node. */
    private function nodes(string $base,array $bounds,array $batch,string $dir,array &$hierarchyFiles,array &$files,callable $progress): array
    {
        $c=$this->limits;$pending=['0-0-0-0'];$seen=[];$nodes=[];$points=0;
        while($pending){$this->checkpoint($progress);$key=array_pop($pending);if(isset($seen[$key]))throw new \RuntimeException('Repeated EPT hierarchy reference.');$seen[$key]=true;
            if(!isset($hierarchyFiles[$key])){
                $file=$dir.'/banking-hierarchy-'.$key.'.json';$files[$file]=true;
                $this->get($base.'ept-hierarchy/'.$key.'.json',$file,2097152,$progress);$hierarchyFiles[$key]=$file;
            }
            $tree=json_decode(file_get_contents($hierarchyFiles[$key]),true,64,JSON_THROW_ON_ERROR);
            if(!is_array($tree))throw new \RuntimeException('Invalid EPT hierarchy.');
            foreach($tree as $node=>$count){$box=self::nodeBounds($bounds,$node);if(!self::overlaps($box,$batch))continue;
                if($count===-1){if($node===$key)throw new \RuntimeException('Circular EPT hierarchy.');$pending[]=$node;}
                elseif(is_int($count)&&$count>0&&!isset($nodes[$node])){
                    if($count>2000000)throw new BeamLidarLimit('A LiDAR node exceeds the 2,000,000-point decoding limit.','node_points');
                    if(count($nodes)>=$c['max_nodes'])throw new BeamLidarLimit('LiDAR batch node allowance reached.','batch_nodes',true);
                    if($points+$count>$c['max_decoded_points'])throw new BeamLidarLimit('LiDAR batch decoded-point allowance reached.','batch_points',true);
                    $nodes[$node]=$count;$points+=$count;
                }elseif(!is_int($count)||$count< -1)throw new \RuntimeException('Invalid EPT hierarchy point count.');
            }
            if(count($seen)+count($pending)>$c['max_nodes'])throw new BeamLidarLimit('LiDAR batch hierarchy allowance reached.','batch_hierarchy',true);
        }
        ksort($nodes);return $nodes;
    }

    /** Validate the entire batch output before publishing any of that batch's estimates. */
    private function fit(array $batch,array $assignment,array $files,array $source,string $dir,callable $progress): array
    {
        $c=$this->limits;$input=$dir.'/banking-decode.json';$output=$dir.'/banking-samples.jsonl';
        if(is_file($output))unlink($output);
        $manifest=['sections'=>$batch,'assignment_sections'=>$assignment,'files'=>$files,'sample_limit'=>$c['max_samples_per_section'],'max_seconds'=>max(1,(int)($c['max_seconds']-(microtime(true)-$this->started))),'max_points'=>$c['max_decoded_points'],'max_output_bytes'=>$c['max_output_bytes']];
        file_put_contents($input,json_encode($manifest,JSON_THROW_ON_ERROR));
        $python=getenv('BEAMNG_LIDAR_PYTHON')?:(is_file(SWEEPLINE_ROOT.'/vendor/lidar-tools/bin/python')?SWEEPLINE_ROOT.'/vendor/lidar-tools/bin/python':'python3');
        if($this->decode)($this->decode)($input,$output,$progress);else BeamSources::run([$python,SWEEPLINE_ROOT.'/bin/lidar-decode.py',$input,$output],fn()=>$this->checkpoint($progress),$manifest['max_seconds'],'LiDAR point decoding');
        clearstatcache(true,$output);if(!is_file($output)||filesize($output)>$c['max_output_bytes'])throw new \RuntimeException('LiDAR decoder produced an invalid sample file.');
        $allowed=array_column($batch,null,'id');$pending=[];$stream=fopen($output,'rb');if(!$stream)throw new \RuntimeException('Cannot read LiDAR samples.');
        try{while(($line=fgets($stream,1048577))!==false){$this->checkpoint($progress);$sample=json_decode($line,true,32,JSON_THROW_ON_ERROR);$i=$sample['section_id']??null;
            if(!is_int($i)||!isset($allowed[$i])||isset($pending[$i])||!is_array($sample['samples']??null)||count($sample['samples'])>$c['max_samples_per_section'])throw new \RuntimeException('Invalid LiDAR section samples.');
            $provenance=$source;$provenance['gps_utc_range']=$sample['gps_utc_range']??null;
            // GPS is a per-point collection date check, never a substitute for CRS/unit metadata.
            if(isset($provenance['gps_utc_range'][1])&&is_numeric($provenance['gps_utc_range'][1])){
                $gpsDate=gmdate('Y-m-d',(int)$provenance['gps_utc_range'][1]);
                if(!isset($provenance['collected_end'])){$provenance['collected_end']=$gpsDate;$provenance['collection_date_basis']='LAS adjusted GPS time';}
                elseif(abs(strtotime($gpsDate)-strtotime($provenance['collected_end']))>366*86400){$provenance['collected_end']=null;$provenance['collection_date_basis']='USGS and LAS dates conflict';}
            }
            $pending[$i]=BeamBankFit::estimate($sample['samples'],$allowed[$i]['width_m'],$provenance,$c);
        }}finally{fclose($stream);}
        if(count($pending)!==count($batch))throw new \RuntimeException('LiDAR decoder omitted section records.');
        return $pending;
    }

    public function acquire(array $sections,string $dir,callable $progress): array
    {
        $c=$this->limits;$report=['provider'=>'USGS 3DEP public EPT mirror','status'=>'complete','projects'=>[],'rejections'=>[],'metadata_queries'=>[],'fresh_downloads'=>true];
        $selected=array_values(array_filter($sections,static fn($s)=>!$s['excluded']&&$s['half_width_m']>=1.));if(!$selected)return ['sections'=>$sections,'acquisition'=>$report];
        $progress('Banking evidence: discovering public USGS LiDAR coverage');
        $catalog=$dir.'/banking-catalog.json';$report['catalog']=$this->get(self::CATALOG,$catalog,16777216,$progress);
        $west=min(array_column($selected,'lon'));$east=max(array_column($selected,'lon'));$south=min(array_column($selected,'lat'));$north=max(array_column($selected,'lat'));
        $records=$this->index(['where'=>'1=1','geometry'=>implode(',',[$west-.001,$south-.001,$east+.001,$north+.001]),'geometryType'=>'esriGeometryEnvelope','inSR'=>4326],$dir,$progress,$report,'corridor');
        $projects=[];$featureIndex=0;
        foreach(self::features($catalog) as $feature){if(++$featureIndex%50===0)$this->checkpoint($progress);$name=$feature['properties']['name']??'';if(!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,179}$/D',$name))continue;
            $coordinates=$feature['geometry']['coordinates']??[];$xy=[];$visit=static function($v)use(&$visit,&$xy){if(isset($v[0],$v[1])&&is_numeric($v[0])&&is_numeric($v[1]))$xy[]=[$v[0],$v[1]];else foreach($v as $child)if(is_array($child))$visit($child);};$visit($coordinates);if(!$xy)continue;
            $x=array_column($xy,0);$y=array_column($xy,1);if(max($x)<$west||min($x)>$east||max($y)<$south||min($y)>$north)continue;
            $eligible=array_filter($selected,static fn($s)=>self::coverage($feature['geometry'],$s));if(!$eligible)continue;
            $core=strtolower(self::workunit($name));
            if(isset($projects[$core])){
                $projects[$core]['aliases'][]=$name;
                foreach($eligible as $s)$projects[$core]['sections'][$s['id']]=$s;
                // Unprefixed and USGS_LPC_/LAS wrappers identify the same work unit, not independent evidence.
                if(strcmp($name,$projects[$core]['name'])<0)$projects[$core]['name']=$name;
            }else $projects[$core]=['name'=>$name,'aliases'=>[$name],'sections'=>array_column($eligible,null,'id')];
        }
        $unresolved=[];foreach($projects as $p){$source=self::metadata($p['name'],$records);if(!isset($source['collected_end'])||!$source['vertical_units'])$unresolved[]=self::workunit($p['name']);}
        if(count($unresolved)>$c['max_metadata_names'])$report['rejections'][]='Work-unit metadata lookup allowance reached; remaining unresolved sources stay unverified.';
        foreach(array_chunk(array_slice($unresolved,0,$c['max_metadata_names']),8) as $names){
            $progress('Banking evidence: verifying exact USGS work-unit metadata');
            $where='UPPER(workunit) IN ('.implode(',',array_map(static fn($name)=>"'".strtoupper($name)."'",$names)).')';
            $records=array_merge($records,$this->index(['where'=>$where],$dir,$progress,$report,'exact-workunit'));
        }
        foreach($projects as &$p){$p['source']=self::metadata($p['name'],$records);ksort($p['sections']);$p['sections']=array_values($p['sections']);}unset($p);
        $projects=array_values($projects);usort($projects,static fn($a,$b)=>strcmp($b['source']['collected_end']??'',$a['source']['collected_end']??'')?:strcmp($a['name'],$b['name']));
        if(count($projects)>$c['max_projects']){$report['status']='limited';$report['rejections'][]='Project acquisition budget reached; remaining overlapping surveys were not acquired.';}
        $globalLimit=null;
        foreach(array_slice($projects,0,$c['max_projects']) as $project){
            $files=[];$hierarchyFiles=[];$nodeFiles=[];$artifacts=[];
            $projectReport=['name'=>$project['name'],'aliases'=>$project['aliases'],'alias_attempts'=>[],'source'=>$project['source'],'status'=>'unknown','full_resolution'=>false,'batches'=>[],'sections_total'=>count($project['sections']),'sections_completed'=>0,'batches_completed'=>0];
            try{
                if($globalLimit)throw $globalLimit;
                $this->checkpoint($progress);$aliases=array_values(array_unique([$project['name'],...$project['aliases']]));
                foreach($aliases as $aliasIndex=>$alias){
                    try{
                        $base=self::ROOT.rawurlencode($alias).'/';$metaPath=$dir.'/banking-ept.json';$metaHash=$this->get($base.'ept.json',$metaPath,131072,$progress);$meta=json_decode(file_get_contents($metaPath),true,64,JSON_THROW_ON_ERROR);
                        if(($meta['dataType']??'')!=='laszip'||($meta['hierarchyType']??'')!=='json'||(string)($meta['srs']['horizontal']??'')!=='3857'||count($meta['bounds']??[])!==6)throw new \RuntimeException('Unsupported EPT encoding or coordinate system.');
                        $projectReport['alias_attempts'][]=['name'=>$alias,'status'=>'selected'];$project['name']=$alias;$project['source']=self::metadata($alias,$records);
                        $projectReport['name']=$alias;$projectReport['source']=$project['source'];break;
                    }catch(JobCancelled|BeamLidarLimit $e){throw $e;}catch(\Throwable $e){
                        $projectReport['alias_attempts'][]=['name'=>$alias,'status'=>'unavailable','reason'=>substr($e->getMessage(),0,200)];
                        if($aliasIndex===count($aliases)-1)throw $e;
                    }
                }
                $covered=array_values(array_filter($project['sections'],static fn($s)=>self::overlaps($meta['bounds'],[$s])));
                $queue=array_chunk($covered,max(1,$c['batch_sections']));$attempt=0;
                $projectReport['metadata']=$metaHash;$projectReport['sections_total']=count($covered);
                while($queue){
                    if($attempt>=$c['max_batches'])throw new BeamLidarLimit('LiDAR batch attempt allowance reached.','batch_attempts');
                    $batch=array_shift($queue);$entry=['id'=>++$attempt,'section_ids'=>array_column($batch,'id'),'status'=>'unknown'];
                    $label='Banking evidence: '.$project['name'].' batch '.$attempt.' ('.$projectReport['sections_completed'].' of '.count($covered).' sections assessed)';
                    try{
                        $progress($label.' · planning full-resolution corridor');
                        $nodes=$this->nodes($base,$meta['bounds'],$batch,$dir,$hierarchyFiles,$files,$progress);$entry['node_count']=count($nodes);$entry['indexed_points']=array_sum($nodes);
                        $batchFiles=[];$nodeIndex=0;
                        foreach($nodes as $key=>$count){$this->checkpoint($progress);$nodeIndex++;
                            if(!isset($nodeFiles[$key])){
                                $progress($label.' · downloading node '.$nodeIndex.' of '.count($nodes));$file=$dir.'/banking-node-'.$key.'.laz';$files[$file]=true;
                                try{$hash=$this->get($base.'ept-data/'.$key.'.laz',$file,$c['max_node_bytes'],$progress);}
                                catch(DownloadFailure $e){if(!$e->retryable)throw $e;$this->checkpoint($progress);$hash=$this->get($base.'ept-data/'.$key.'.laz',$file,$c['max_node_bytes'],$progress);}
                                $nodeFiles[$key]=$file;$artifacts[]=['node'=>$key,'point_count'=>$count]+$hash;
                            }
                            $batchFiles[]=$nodeFiles[$key];
                        }
                        $source=$project['source']+['ept_url'=>$base.'ept.json','ept_sha256'=>$metaHash['sha256'],'fetched_utc'=>gmdate('c')];$source['batch_id']=$attempt;
                        $progress($label.' · decoding and fitting pavement');
                        $pending=$this->fit($batch,$selected,$batchFiles,$source,$dir,$progress);
                        foreach($pending as $i=>$evidence)$sections[$i]['evidence'][]=$evidence;
                        $projectReport['sections_completed']+=count($pending);$projectReport['batches_completed']++;
                        $entry['status']='analyzed';$entry['full_resolution']=true;
                        unset($pending);
                    }catch(JobCancelled $e){throw $e;}catch(\Throwable $e){
                        if($e instanceof BeamLidarLimit&&$e->splittable&&count($batch)>1){
                            $at=intdiv(count($batch),2);array_unshift($queue,array_slice($batch,0,$at),array_slice($batch,$at));$entry['status']='split';$entry['reason_code']=$e->reason;
                        }else{
                            $entry['reason']=substr($e->getMessage(),0,300);$entry['reason_code']=$e instanceof BeamLidarLimit?$e->reason:'provider_or_processing_error';
                            $projectReport['reason']=$entry['reason'];$projectReport['reason_code']=$entry['reason_code'];$report['status']='limited';
                            if($e instanceof BeamLidarLimit&&$e->global){$projectReport['batches'][]=$entry;throw $e;}
                            foreach($batch as $s)$sections[$s['id']]['acquisition_issues'][]=['code'=>'acquisition_limited','reason_code'=>$entry['reason_code'],'reason'=>$entry['reason'],'source_id'=>$project['source']['id']];
                        }
                    }
                    $projectReport['batches'][]=$entry;
                }
                $projectReport['status']=$projectReport['sections_completed']===count($covered)?'analyzed':($projectReport['sections_completed']?'partial':'unknown');
                $projectReport['full_resolution']=$projectReport['status']==='analyzed';
            }catch(JobCancelled $e){throw $e;}catch(\Throwable $e){
                $projectReport['reason']=substr($e->getMessage(),0,300);$projectReport['reason_code']=$e instanceof BeamLidarLimit?$e->reason:'provider_or_processing_error';
                $projectReport['status']=$projectReport['sections_completed']?'partial':'unknown';$report['status']='limited';
                $complete=[];foreach($projectReport['batches'] as $b)if($b['status']==='analyzed')foreach($b['section_ids'] as $i)$complete[$i]=true;
                foreach($project['sections'] as $s)if(!isset($complete[$s['id']]))$sections[$s['id']]['acquisition_issues'][]=['code'=>'acquisition_limited','reason_code'=>$projectReport['reason_code'],'reason'=>$projectReport['reason'],'source_id'=>$project['source']['id']];
                if($e instanceof BeamLidarLimit&&$e->global)$globalLimit=$e;
            }finally{
                foreach(array_keys($files) as $file)if(is_file($file))unlink($file);
                foreach(['banking-decode.json','banking-samples.jsonl'] as $file)if(is_file($dir.'/'.$file))unlink($dir.'/'.$file);
            }
            $projectReport['nodes']=$artifacts;$report['projects'][]=$projectReport;
        }
        if(!$projects)$report['rejections'][]='No public EPT survey coverage found in the corridor.';
        $report+=['download_bytes'=>$this->bytes,'request_count'=>$this->requests,'elapsed_seconds'=>round(microtime(true)-$this->started,2),'limits'=>$c];
        return ['sections'=>$sections,'acquisition'=>$report];
    }
    public static function fetch(PDO $db,array $plan,string $dir,callable $progress,?BeamRaster $raster=null): array
    {
        if(getenv('BEAMNG_BANKING')==='0')return ['sections'=>[],'acquisition'=>['status'=>'disabled']];
        try{
            $project=static function(array $points)use($db,$plan):array{$q=$db->prepare('SELECT ST_AsGeoJSON(ST_Transform(ST_SetSRID(ST_GeomFromGeoJSON(?),?),3857),9)');$q->execute([json_encode(['type'=>'MultiPoint','coordinates'=>$points],JSON_THROW_ON_ERROR),$plan['epsg']]);return json_decode($q->fetchColumn(),true,32,JSON_THROW_ON_ERROR)['coordinates'];};
            $sections=self::sections($plan,$project);
            if($raster)foreach($sections as &$section){$section['imagery']=BeamBanking::imagery($section,$plan['bounds'],$raster);if($section['imagery']['status']!=='screened')$section['excluded']??=$section['imagery']['reason'];}unset($section);
            $python=getenv('BEAMNG_LIDAR_PYTHON')?:(is_file(SWEEPLINE_ROOT.'/vendor/lidar-tools/bin/python')?SWEEPLINE_ROOT.'/vendor/lidar-tools/bin/python':'python3');
            try{BeamSources::run([$python,SWEEPLINE_ROOT.'/bin/lidar-decode.py','--probe'],static fn()=>$progress(null),20);}catch(JobCancelled $e){throw $e;}catch(\Throwable $e){throw new \RuntimeException('LiDAR LAZ decoder unavailable. Rerun sudo ./setup.sh to install its CLI dependencies.');}
            return (new self())->acquire($sections,$dir,$progress);
        }catch(JobCancelled $e){throw $e;}catch(\Throwable $e){return ['sections'=>$sections??[],'acquisition'=>['status'=>'unavailable','reason'=>substr($e->getMessage(),0,300)]];}
    }
}
