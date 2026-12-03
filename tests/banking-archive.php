<?php
require_once __DIR__.'/scene-archive.php';
(function():void{
    $n=64;$side=256.;$raster=new \SweepLine\BeamRaster($n,$side,str_repeat(pack('g',100),$n*$n),str_repeat(chr(80),3*$n*$n));
    $source=['points'=>[[24.,128.],[232.,128.]],'tags'=>['lanes'=>'2','width'=>'8','surface'=>'asphalt'],'highway'=>'secondary','direction'=>0];
    $plan=['terrain_style'=>'aerial','name'=>'Offline Banking Fixture','alternate_names'=>[],'resolution'=>$n,'padding_miles'=>.1,'epsg'=>32614,'bounds'=>[0.,0.,256.,256.],'points'=>$source['points'],'sources'=>[$source],'center'=>[-99.,40.],'oneway'=>false];
    $e=['status'=>'accepted','kind'=>'lidar-estimated','slope'=>.06,'crown'=>0.,'grade'=>0.,'uncertainty_ratio'=>.004,'coverage'=>1.,'residual_m'=>.01,'quality_score'=>90.,'reasons'=>[],'source'=>['id'=>'offline:known-plane','condition'=>'existing','collected_end'=>gmdate('Y-m-d')]];
    $sections=[];for($x=34.;$x<232;$x+=20)$sections[]=['track'=>'primary','station_m'=>$x-24,'point'=>[$x,128.],'tangent'=>[1.,0.],'evidence'=>[$e]];
    $narrow=[];for($u=-7.;$u<=7.;$u+=.5)foreach([-.35,-.3,.3,.35] as $v)$narrow[]=[$u,$v,100+.03*$u+.06*$v];
    $sections[count($sections)-1]['evidence']=[\SweepLine\BeamBankFit::estimate($narrow,8.,['id'=>'offline:narrow','vertical_units'=>'metres','collected_end'=>'2025-01-01'])];
    $plan['banking_data']=['sections'=>$sections,'acquisition'=>['status'=>'offline-test-fixture']];
    $file=tempnam(sys_get_temp_dir(),'sl-bank-archive-');
    try{
        $report=\SweepLine\BeamMap::build($plan,$raster,str_repeat('e',32),$file,fn($m)=>null,new \SweepLine\BeamCompute(dirname($file),static fn()=>null,1));
        $zip=new ZipArchive();$zip->open($file);$base='levels/sweepline_eeeeeeeeeeeeeeee/';
        $log=$zip->getFromName('build.log');$log=json_decode(substr($log,strpos($log,'{')),true,512,JSON_THROW_ON_ERROR);
        check($report['banking']['status']==='applied'&&$report['banking']['applied_nodes']>0,'Complete BeamNG ZIP applies confidence-gated banking');
        $profiles=$log['generated_geometry']['primary']['profiles'];$points=$log['generated_geometry']['primary']['points'];
        check(abs($profiles[5]['cross_grade']-.06)<1e-9&&$profiles[5]['banking_kind']==='lidar-estimated','Build log records actual applied slope, evidence kind and source');
        check(isset($log['inputs']['banking_data'])&&$report['banking']['tracks']['primary']['sections'][0]['winner']['source']['id']==='offline:known-plane','ZIP preserves per-section selected source and acquisition provenance');
        $last=$report['banking']['tracks']['primary']['sections'][count($sections)-1];
        check($last['winner']===null&&in_array('alignment_probe_failed',$last['rejections'][0]['reasons'],true),'Full ZIP completes while preserving rejected singular-fit diagnostics');
        $objects=array_map(fn($line)=>json_decode($line,true,512,JSON_THROW_ON_ERROR),explode("\n",trim(slSceneText($zip,$base))));
        $surfaces=array_values(array_filter($objects,fn($o)=>($o['name']??'')==='road_surface'));
        check(count($surfaces)===1&&$surfaces[0]['collisionType']==='Visible Mesh Final'&&$surfaces[0]['decalType']==='Visible Mesh Final','Banked road uses existing collidable/decal-capable COLLADA pavement');
        $xml=simplexml_load_string($zip->getFromName($base.'art/roads/primary.dae'),SimpleXMLElement::class,LIBXML_NONET);
        $arrays=$xml->xpath('//*[local-name()="float_array" and @id="positions-array"]');$v=array_map('floatval',preg_split('/\s+/',trim((string)$arrays[0])));$z=[];for($i=2;$i<count($v);$i+=3)$z[]=$v[$i];
        check(max($z)-min($z)>.4,'Serialized pavement vertices physically contain the accepted bank');
        $start=$log['generated_geometry']['spawn_start'];$finish=$log['generated_geometry']['spawn_finish'];check($start['position'][2]>$finish['position'][2],'Serialized endpoint spawns retain their banked lane height');
        $zip->close();
    }finally{unlink($file);}
})();
