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
        if(microtime(true)-$this->started>$this->limits['max_seconds'])throw new \RuntimeException('Banking analysis time budget reached.');
    }
    private function get(string $url,string $file,int $max,callable $progress): array
    {
        if(!str_starts_with($url,self::ROOT)&&!str_starts_with($url,self::INDEX.'?')&&$url!==self::CATALOG)throw new \RuntimeException('Unsupported LiDAR provider URL.');
        $this->checkpoint($progress);$max=min($max,$this->limits['max_download_bytes']-$this->bytes);
        if($max<=0||++$this->requests>$this->limits['max_requests'])throw new \RuntimeException('Banking acquisition budget reached.');
        try{($this->download??[Download::class,'file'])($url,$file,$max,null,function()use($progress){$this->checkpoint($progress);},min(45,max(1,(int)($this->limits['max_seconds']-(microtime(true)-$this->started)))));}
        catch(\Throwable $e){$this->bytes+=$max;throw $e;}
        $size=filesize($file);$this->bytes+=$size;if($size>$max)throw new \RuntimeException('LiDAR response exceeds acquisition budget.');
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
    public static function metadata(string $name,array $records): array
    {
        $matches=[];$core=preg_replace('/_LAS_\d{4}$/','',preg_replace('/^USGS_LPC_/','',$name));
        foreach($records as $record){$r=$record['attributes']??$record;$work=$r['workunit']??'';if($core===$work)$matches[]=$r;}
        $source=['id'=>'usgs-ept:'.$name,'provider'=>'USGS 3DEP public EPT mirror','category'=>'airborne-lidar','condition'=>'existing','license'=>'US Government public domain','collection_date_basis'=>null,'vertical_units'=>null,'reconstructed_at'=>null];
        if(count($matches)===1){$r=$matches[0];foreach(['collect_start'=>'collected_start','collect_end'=>'collected_end'] as $from=>$to)if(is_numeric($r[$from]??null))$source[$to]=gmdate('Y-m-d',(int)($r[$from]/1000));
            $source['collection_date_basis']='USGS work-unit collection dates';$source['quality_level']=$r['ql']??null;$source['vertical_crs']=$r['vert_crs']??null;$source['metadata_url']=$r['metadata_link']??null;
            $vertical=strtolower((string)($r['vert_crs']??''));if(str_contains($vertical,'5703')||preg_match('/\b(metre|meter)s?\b/',$vertical))$source['vertical_units']='metres';
        }
        return $source;
    }
    public function acquire(array $sections,string $dir,callable $progress): array
    {
        $c=$this->limits;$report=['provider'=>'USGS 3DEP public EPT mirror','status'=>'complete','projects'=>[],'rejections'=>[],'fresh_downloads'=>true];
        $selected=array_values(array_filter($sections,static fn($s)=>!$s['excluded']&&$s['half_width_m']>=1.));if(!$selected)return ['sections'=>$sections,'acquisition'=>$report];
        $progress('Banking evidence: discovering public USGS LiDAR coverage');
        $catalog=$dir.'/banking-catalog.json';$catalogMeta=$this->get(self::CATALOG,$catalog,16777216,$progress);$report['catalog']=$catalogMeta;
        $west=min(array_column($selected,'lon'));$east=max(array_column($selected,'lon'));$south=min(array_column($selected,'lat'));$north=max(array_column($selected,'lat'));
        $index=$dir.'/banking-index.json';$records=[];
        try{$this->get(self::INDEX.'?'.http_build_query(['f'=>'json','where'=>'1=1','geometry'=>implode(',',[$west-.001,$south-.001,$east+.001,$north+.001]),'geometryType'=>'esriGeometryEnvelope','inSR'=>4326,'outFields'=>'project,workunit,collect_start,collect_end,ql,vert_crs,metadata_link','returnGeometry'=>'false','resultRecordCount'=>100]),$index,2097152,$progress);$records=json_decode(file_get_contents($index),true,64,JSON_THROW_ON_ERROR)['features']??[];}
        catch(JobCancelled $e){throw $e;}catch(\Throwable $e){$report['rejections'][]='USGS collection metadata unavailable; unverified dates/units will not be accepted.';}
        $projects=[];
        $featureIndex=0;foreach(self::features($catalog) as $feature){if(++$featureIndex%50===0)$this->checkpoint($progress);$name=$feature['properties']['name']??'';if(!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,179}$/D',$name))continue;
            $coordinates=$feature['geometry']['coordinates']??[];$xy=[];$visit=static function($v)use(&$visit,&$xy){if(isset($v[0],$v[1])&&is_numeric($v[0])&&is_numeric($v[1]))$xy[]=[$v[0],$v[1]];else foreach($v as $child)if(is_array($child))$visit($child);};$visit($coordinates);if(!$xy)continue;
            $x=array_column($xy,0);$y=array_column($xy,1);if(max($x)<$west||min($x)>$east||max($y)<$south||min($y)>$north)continue;
            $eligible=array_values(array_filter($selected,static fn($s)=>self::coverage($feature['geometry'],$s)));if(!$eligible)continue;
            $source=self::metadata($name,$records);$projects[]=['name'=>$name,'source'=>$source,'sections'=>$eligible];
        }
        usort($projects,static fn($a,$b)=>strcmp($b['source']['collected_end']??'',$a['source']['collected_end']??'')?:strcmp($a['name'],$b['name']));
        if(count($projects)>$c['max_projects'])$report['rejections'][]='Project acquisition budget reached; remaining overlapping surveys were not acquired.';
        foreach(array_slice($projects,0,$c['max_projects']) as $project){$files=[];$projectReport=['name'=>$project['name'],'source'=>$project['source'],'status'=>'unknown'];
            try{
                $this->checkpoint($progress);$base=self::ROOT.rawurlencode($project['name']).'/';$metaPath=$dir.'/banking-ept.json';$metaHash=$this->get($base.'ept.json',$metaPath,131072,$progress);$meta=json_decode(file_get_contents($metaPath),true,64,JSON_THROW_ON_ERROR);
                if(($meta['dataType']??'')!=='laszip'||($meta['hierarchyType']??'')!=='json'||(string)($meta['srs']['horizontal']??'')!=='3857'||count($meta['bounds']??[])!==6)throw new \RuntimeException('Unsupported EPT encoding or coordinate system.');
                $covered=array_values(array_filter($project['sections'],static fn($s)=>self::overlaps($meta['bounds'],[$s])));if(!$covered)continue;
                $hierarchies=['0-0-0-0'];$seen=[];$nodes=[];
                while($hierarchies){$key=array_pop($hierarchies);if(isset($seen[$key]))throw new \RuntimeException('Repeated EPT hierarchy reference.');$seen[$key]=true;
                    $h=$dir.'/banking-hierarchy.json';$this->get($base.'ept-hierarchy/'.$key.'.json',$h,2097152,$progress);$tree=json_decode(file_get_contents($h),true,64,JSON_THROW_ON_ERROR);
                    foreach($tree as $node=>$count){$box=self::nodeBounds($meta['bounds'],$node);if(!self::overlaps($box,$covered))continue;
                        if($count===-1){if($node===$key)throw new \RuntimeException('Circular EPT hierarchy.');$hierarchies[]=$node;}
                        elseif(is_int($count)&&$count>0){if($count>2000000||count($nodes)>=$c['max_nodes'])throw new \RuntimeException('LiDAR node/point budget reached.');$nodes[$node]=$count;}
                    }
                    if(count($seen)+count($hierarchies)>$c['max_nodes'])throw new \RuntimeException('LiDAR hierarchy budget reached.');
                }
                ksort($nodes);$artifacts=[];$nodeIndex=0;
                foreach($nodes as $key=>$count){$progress('Banking evidence: downloading corridor LiDAR node '.(++$nodeIndex).' of '.count($nodes));$file=$dir.'/banking-node-'.count($files).'.laz';
                    // A failed request reserves its upper byte bound before one bounded retry.
                    try{$hash=$this->get($base.'ept-data/'.$key.'.laz',$file,$c['max_node_bytes'],$progress);}
                    catch(DownloadFailure $e){if(!$e->retryable)throw $e;$this->checkpoint($progress);$hash=$this->get($base.'ept-data/'.$key.'.laz',$file,$c['max_node_bytes'],$progress);}
                    $files[]=$file;$artifacts[]=['node'=>$key,'point_count'=>$count]+$hash;
                }
                $manifest=['sections'=>$covered,'files'=>$files,'sample_limit'=>$c['max_samples_per_section'],'max_seconds'=>max(1,(int)($c['max_seconds']-(microtime(true)-$this->started))),'max_points'=>$c['max_decoded_points'],'max_output_bytes'=>$c['max_output_bytes']];
                $input=$dir.'/banking-decode.json';$output=$dir.'/banking-samples.jsonl';file_put_contents($input,json_encode($manifest,JSON_THROW_ON_ERROR));
                $progress('Banking evidence: decoding pavement cross sections');
                $python=getenv('BEAMNG_LIDAR_PYTHON')?:(is_file(SWEEPLINE_ROOT.'/vendor/lidar-tools/bin/python')?SWEEPLINE_ROOT.'/vendor/lidar-tools/bin/python':'python3');
                if($this->decode)($this->decode)($input,$output,$progress);else BeamSources::run([$python,SWEEPLINE_ROOT.'/bin/lidar-decode.py',$input,$output],fn()=>$this->checkpoint($progress),$manifest['max_seconds'],'LiDAR point decoding');
                if(!is_file($output)||filesize($output)>$c['max_output_bytes'])throw new \RuntimeException('LiDAR decoder produced an invalid sample file.');
                $pending=[];$stream=fopen($output,'rb');try{while(($line=fgets($stream,1048577))!==false){$this->checkpoint($progress);$sample=json_decode($line,true,32,JSON_THROW_ON_ERROR);$i=$sample['section_id']??-1;if(!isset($sections[$i])||isset($pending[$i])||count($sample['samples']??[])>$c['max_samples_per_section'])throw new \RuntimeException('Invalid LiDAR section samples.');
                    $source=$project['source'];$source['ept_url']=$base.'ept.json';$source['ept_sha256']=$metaHash['sha256'];$source['fetched_utc']=gmdate('c');$source['gps_utc_range']=$sample['gps_utc_range']??null;
                    // GPS is a per-point collection date check, never a substitute for CRS/unit metadata.
                    if(isset($source['gps_utc_range'][1])){$gpsDate=gmdate('Y-m-d',(int)$source['gps_utc_range'][1]);if(!isset($source['collected_end'])){$source['collected_end']=$gpsDate;$source['collection_date_basis']='LAS adjusted GPS time';}elseif(abs(strtotime($gpsDate)-strtotime($source['collected_end']))>366*86400)$source['collected_end']=null;}
                    $pending[$i]=BeamBankFit::estimate($sample['samples'],$sections[$i]['width_m'],$source,$c);
                }}finally{fclose($stream);}
                if(count($pending)!==count($covered))throw new \RuntimeException('LiDAR decoder omitted section records.');
                foreach($pending as $i=>$evidence)$sections[$i]['evidence'][]=$evidence;unset($pending);
                $projectReport+=['metadata'=>$metaHash,'nodes'=>$artifacts,'full_resolution'=>true];$projectReport['status']='analyzed';
            }catch(JobCancelled $e){throw $e;}catch(\Throwable $e){$projectReport['reason']=substr($e->getMessage(),0,300);$report['status']='limited';}
            finally{foreach($files as $file)if(is_file($file))unlink($file);foreach(['banking-decode.json','banking-samples.jsonl'] as $file)if(is_file($dir.'/'.$file))unlink($dir.'/'.$file);}
            $report['projects'][]=$projectReport;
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
