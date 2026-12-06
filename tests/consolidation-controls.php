<?php
// Exercise the real consolidation pipeline with deterministic source-node query results.
final class ConsolidationControlStatement extends PDOStatement {
    private int $at=0;
    public function __construct(private array $rows=[],private mixed $column=false){}
    public function execute(?array $params=null):bool{$this->at=0;return true;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $orientation=PDO::FETCH_ORI_NEXT,int $offset=0):mixed{return $this->rows[$this->at++]??false;}
    public function fetchColumn(int $column=0):mixed{return $this->column;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->rows;}
}
final class ConsolidationControlDatabase extends PDO {
    public array $queries=[];
    public function __construct(public array $nodes,public array $candidates=[]){}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        $this->queries[]=$query;
        if(str_contains($query,'SELECT zip,place,state'))return new ConsolidationControlStatement([['zip'=>'12345','lon'=>-100.,'lat'=>40.]]);
        if(str_contains($query,'ST_NPoints(c.geom'))return new ConsolidationControlStatement(array_map(static fn($r)=>['id'=>$r['id'],'point_count'=>count(json_decode($r['geometry'],true)['coordinates'])],$this->candidates));
        if(str_contains($query,'SELECT c.*,s.score'))return new ConsolidationControlStatement($this->candidates);
        if(str_contains($query,'WITH target AS'))return new ConsolidationControlStatement([],true);
        if(str_contains($query,'SELECT DISTINCT n.job_id'))return new ConsolidationControlStatement($this->nodes);
        if(str_contains($query,'SELECT md5'))return new ConsolidationControlStatement([],'fixture-geometry-key');
        return new ConsolidationControlStatement();
    }
}
(function():void{
    $points=[[-100.,40.],[-99.95,40.],[-99.90,40.],[-99.8,40.]];
    $member=['id'=>1,'name'=>'Synthetic continuous road','length_m'=>\SweepLine\Geometry::length($points),'surface_status'=>'paved','speed_mph'=>45.,'highway'=>'primary','mandatory_stops'=>0,'uncertain_controls'=>0,'travel_direction'=>0,'geometry'=>['type'=>'LineString','coordinates'=>$points]];
    $other=array_replace($member,['id'=>2,'name'=>'Synthetic route reference']);
    $group=\SweepLine\RoadOverlap::groups([$member,$other])[0];
    $rows=[];foreach([0,3] as $i)$rows[]=['job_id'=>5,'osm_id'=>100+$i,'lon'=>$points[$i][0],'lat'=>$points[$i][1],'tags'=>'{}'];
    // A full source way can contain controls outside the selected candidate geometry.
    $rows[]=['job_id'=>5,'osm_id'=>999,'lon'=>-99.8,'lat'=>40.1,'tags'=>'{"highway":"stop","stop":"all"}'];
    $db=new ConsolidationControlDatabase($rows);$road=(new \SweepLine\RoadConsolidator($db))->combine($group,'open');
    check($road['mandatory_stops']===0&&$road['uncertain_controls']===0,'Unmatched consolidation vertices do not invent uncertain stops');
    check($road['metrics']['unmatched_geometry_vertices']===2&&$road['metrics']['control_node_coverage']===.5,'Consolidation retains missing node coverage separately from mapped controls');
    $p=\SweepLine\Validation::search(['zip'=>'12345','profile'=>'open','min_length_miles'=>5,'max_stops'=>1]);
    check(\SweepLine\RoadDiagnostics::reasons($road,$p)===[],'Long continuous road with zero mapped controls survives default stop limit after consolidation');
    $complete=$road['metrics'];$complete['control_node_coverage']=1.;
    check($road['confidence']<\SweepLine\Scorer::score($complete,'open')['confidence'],'Missing source associations reduce confidence without penalizing stop eligibility');
    $rows[0]['tags']='{"highway":"traffic_signals"}';$rows[1]['tags']='{"highway":"stop","stop":"all"}';
    // Duplicate regional copies of the same physical node must not duplicate controls.
    $rows[]=$rows[0];$db=new ConsolidationControlDatabase($rows);
    $controlled=(new \SweepLine\RoadConsolidator($db))->combine($group,'open');
    check($controlled['mandatory_stops']===2&&$controlled['uncertain_controls']===0,'Real on-road controls remain counted once despite overlapping source copies');
    $why=\SweepLine\RoadDiagnostics::reasons($controlled,$p);
    check(count($why)===1&&str_contains($why[0],'2 stops + 0 uncertain; maximum 1'),'Stop rejection reports actual combined counts and requested limit');
    $extension=[...$points,[-99.75,40.]];
    $long=array_replace($member,['id'=>3,'mandatory_stops'=>1,'uncertain_controls'=>3,'length_m'=>\SweepLine\Geometry::length($extension),'geometry'=>['type'=>'LineString','coordinates'=>$extension]]);
    $encode=static function($r):array{
        $r+=['metrics'=>\SweepLine\Geometry::metrics($r['geometry']['coordinates']),'score'=>80.,'confidence'=>.9,'dimensions'=>[],'alternate_names'=>[]];
        foreach(['geometry','metrics','dimensions','alternate_names'] as $key)$r[$key]=json_encode($r[$key],JSON_THROW_ON_ERROR);
        return $r;
    };
    $db=new ConsolidationControlDatabase([],array_map($encode,[$long,$member,$other]));$trace=[];
    $found=(new \SweepLine\Api($db))->search(['zip'=>'12345','profile'=>'open','min_length_miles'=>5,'max_stops'=>1],null,static function($event,$data)use(&$trace){$trace[$event][]=$data;})['results'];
    check(count($found)===1&&$found[0]['member_ids']===[1,2]&&abs($found[0]['length_m']-$member['length_m'])<1,'Real API filters controlled extensions before grouping and retains one qualifying core result with aliases');
    check(($trace['candidate_filter'][0]['id']??null)===3&&count($trace['group'][0]['members'])===2,'API trace separates source exclusions from actual consolidated members');
    $onlyShort=(new \SweepLine\Api($db))->search(['zip'=>'12345','profile'=>'open','min_length_miles'=>25,'max_stops'=>10]);
    check($onlyShort['results']===[],'Individually short candidates cannot be combined to bypass minimum length');
    $db=new ConsolidationControlDatabase($rows,array_map($encode,[$member,$other]));
    check((new \SweepLine\Api($db))->search(['zip'=>'12345','profile'=>'open','max_stops'=>1])['results']===[],'Combined result is checked again against actual mapped controls');
})();
