<?php
(function():void{
    $config=\SweepLine\BeamBankFit::config();$dir=sys_get_temp_dir().'/sl-bank-acquire-'.bin2hex(random_bytes(6));mkdir($dir,0700);
    $section=['id'=>0,'track'=>'primary','station_m'=>10.,'point'=>[50.,50.],'tangent'=>[1.,0.],'width_m'=>8.,'excluded'=>null,'evidence'=>[],'mx'=>50.,'my'=>50.,'tx'=>1.,'ty'=>0.,'scale'=>1.,'lon'=>-100.,'lat'=>40.,'half_length_m'=>8.,'half_width_m'=>2.8];
    $requests=[];$points=[];for($u=-7.;$u<=7.;$u+=.5)for($v=-2.7;$v<=2.7;$v+=.3)$points[]=[$u,$v,100+.03*$u+.06*$v,1];
    // Explicit synthetic provider responses; production has no fixture-data fallback.
    $download=static function($url,$path,$max,$post,$progress,$timeout)use(&$requests):void{
        $requests[]=$url;$name='USGS_LPC_Offline_2020_LAS_2021';
        if($url===\SweepLine\BeamLidar::CATALOG){
            $geometry=['type'=>'Polygon','coordinates'=>[[[-101,39],[-99,39],[-99,41],[-101,41],[-101,39]]]];
            $body=['type'=>'FeatureCollection','features'=>[['type'=>'Feature','properties'=>['name'=>$name],'geometry'=>$geometry]]];
        }
        elseif(str_starts_with($url,\SweepLine\BeamLidar::INDEX))$body=['features'=>[['attributes'=>['workunit'=>'Offline_2020','vert_crs'=>'5703','collect_start'=>1577836800000,'collect_end'=>1580515200000]]]];
        elseif(str_ends_with($url,'/ept.json'))$body=['dataType'=>'laszip','hierarchyType'=>'json','srs'=>['horizontal'=>'3857'],'bounds'=>[0,0,0,128,128,128]];
        elseif(str_contains($url,'/ept-hierarchy/'))$body=['0-0-0-0'=>4,'2-1-1-0'=>100,'2-3-3-0'=>100];
        else{$body='test-only-injected-node';}
        file_put_contents($path,is_array($body)?json_encode($body,JSON_THROW_ON_ERROR):$body);$progress(null);
    };
    $decode=static function($input,$output,$progress)use($points):void{$manifest=json_decode(file_get_contents($input),true,32,JSON_THROW_ON_ERROR);if(count($manifest['files'])!==2)throw new RuntimeException('Incorrect EPT corridor filter');file_put_contents($output,json_encode(['section_id'=>0,'samples'=>$points],JSON_THROW_ON_ERROR)."\n");$progress(null);};
    try{
        $data=(new \SweepLine\BeamLidar($download,$decode))->acquire([$section],$dir,fn($m)=>null);
        check($data['acquisition']['projects'][0]['status']==='analyzed'&&$data['sections'][0]['evidence'][0]['status']==='accepted','Bounded EPT acquisition reaches fitted section evidence');
        check(!array_filter($requests,fn($u)=>str_contains($u,'2-3-3-0'))&&count($data['acquisition']['projects'][0]['nodes'])===2,'Only intersecting octree nodes, including required ancestors, are fetched');
        check(glob($dir.'/*.laz')===[],'Compressed LiDAR tiles are discarded after analysis');
        $before=count($requests);(new \SweepLine\BeamLidar($download,$decode))->acquire([$section],$dir,fn($m)=>null);check(count($requests)===$before*2,'New banking acquisition downloads fresh data rather than reusing source files');
        $small=array_replace($config,['max_nodes'=>1]);$limited=(new \SweepLine\BeamLidar($download,$decode,$small))->acquire([$section],$dir,fn($m)=>null);
        check($limited['acquisition']['status']==='limited'&&!$limited['sections'][0]['evidence'],'Incomplete budget-limited surveys never publish partial banking evidence');
        $cancelled=false;try{(new \SweepLine\BeamLidar($download,$decode))->acquire([$section],$dir,static function($m){throw new \SweepLine\JobCancelled('cancel');});}catch(\SweepLine\JobCancelled $e){$cancelled=true;}check($cancelled,'Cancellation propagates through banking acquisition');
        $badDecode=static function($input,$output,$progress)use($points):void{file_put_contents($output,json_encode(['section_id'=>0,'samples'=>$points])."\ninvalid-json\n");};
        $bad=(new \SweepLine\BeamLidar($download,$badDecode))->acquire([$section],$dir,fn($m)=>null);check(!$bad['sections'][0]['evidence']&&$bad['acquisition']['status']==='limited','Malformed decoder output cannot publish earlier partial section decisions');
    }finally{foreach(scandir($dir) as $name)if($name!=='.'&&$name!=='..'&&is_file($dir.'/'.$name))unlink($dir.'/'.$name);rmdir($dir);}
})();
