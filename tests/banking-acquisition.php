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
        check($limited['acquisition']['status']==='limited'&&!$limited['sections'][0]['evidence'],'An incomplete single-section batch never publishes partial-resolution evidence');
        $cancelled=false;try{(new \SweepLine\BeamLidar($download,$decode))->acquire([$section],$dir,static function($m){throw new \SweepLine\JobCancelled('cancel');});}catch(\SweepLine\JobCancelled $e){$cancelled=true;}check($cancelled,'Cancellation propagates through banking acquisition');
        $badDecode=static function($input,$output,$progress)use($points):void{file_put_contents($output,json_encode(['section_id'=>0,'samples'=>$points])."\ninvalid-json\n");};
        $bad=(new \SweepLine\BeamLidar($download,$badDecode))->acquire([$section],$dir,fn($m)=>null);check(!$bad['sections'][0]['evidence']&&$bad['acquisition']['status']==='limited','Malformed decoder output cannot publish partial decisions from that batch');

        $many=[];foreach([50.,82.,114.] as $i=>$mx)$many[]=array_replace($section,['id'=>$i,'mx'=>$mx,'point'=>[$mx,50.],'station_m'=>10.+$i*32]);
        $mode='normal';$calls=[];
        $batchDownload=static function($url,$path,$max,$post,$progress,$timeout)use(&$mode,&$calls):void{
            $calls[]=$url;$attributes=['workunit'=>'Offline_2020','vert_crs'=>'5703','collect_start'=>1577836800000,'collect_end'=>1580515200000];
            if($url===\SweepLine\BeamLidar::CATALOG){
                $feature=['type'=>'Feature','properties'=>['name'=>'USGS_LPC_Offline_2020_LAS_2021'],'geometry'=>['type'=>'Polygon','coordinates'=>[[[-101,39],[-99,39],[-99,41],[-101,41],[-101,39]]]]];
                $features=[$feature];if(str_starts_with($mode,'alias')){$feature['properties']['name']='Offline_2020';$features[]=$feature;}
                $body=['type'=>'FeatureCollection','features'=>$features];
            }elseif(str_starts_with($url,\SweepLine\BeamLidar::INDEX)){
                parse_str((string)parse_url($url,PHP_URL_QUERY),$query);
                $target=str_contains($query['where']??'','UPPER(workunit)');
                $body=['features'=>($mode==='missing-spatial'&&!$target)?[]:[['attributes'=>$attributes]]];
                if($mode==='paged'&&empty($query['resultOffset']))$body=['features'=>[['attributes'=>['workunit'=>'Unrelated_2020']]],'exceededTransferLimit'=>true];
            }elseif(str_ends_with($url,'/ept.json')){
                if($mode==='alias-fallback'&&str_contains($url,'/Offline_2020/'))throw new \SweepLine\DownloadFailure('Data provider HTTP 404',false);
                $body=['dataType'=>'laszip','hierarchyType'=>'json','srs'=>['horizontal'=>'3857'],'bounds'=>[0,0,0,128,128,128]];
            }
            elseif(str_contains($url,'/ept-hierarchy/'))$body=['0-0-0-0'=>4,'2-1-1-0'=>1000,'2-2-1-0'=>1000,'2-3-1-0'=>1000,'2-3-3-0'=>1000];
            else $body='test-only-injected-node';
            file_put_contents($path,is_array($body)?json_encode($body,JSON_THROW_ON_ERROR):$body);$progress(null);
        };
        $batchDecode=static function($input,$output,$progress)use($points):void{
            $manifest=json_decode(file_get_contents($input),true,32,JSON_THROW_ON_ERROR);$lines=[];
            if(count($manifest['assignment_sections'])!==3)throw new RuntimeException('Missing neighboring road assignment context');
            foreach($manifest['sections'] as $s)$lines[]=json_encode(['section_id'=>$s['id'],'samples'=>$points],JSON_THROW_ON_ERROR);
            file_put_contents($output,implode("\n",$lines)."\n");$progress(null);
        };
        $split=(new \SweepLine\BeamLidar($batchDownload,$batchDecode,array_replace($config,['max_nodes'=>2])))->acquire($many,$dir,fn($m)=>null);
        check($split['acquisition']['status']==='complete'&&$split['acquisition']['projects'][0]['sections_completed']===3&&count(array_filter($split['sections'],fn($s)=>($s['evidence'][0]['status']??'')==='accepted'))===3,'Oversized survey splits into complete batches without losing any section');
        check(in_array('split',array_column($split['acquisition']['projects'][0]['batches'],'status'),true)&&count($split['acquisition']['projects'][0]['nodes'])===4,'Combined survey can exceed the node cap while every batch stays within it');
        check(count(array_filter($calls,fn($url)=>str_ends_with($url,'/ept-data/0-0-0-0.laz')))===1&&count(array_filter($calls,fn($url)=>str_contains($url,'/ept-hierarchy/')))===1,'Shared ancestors and hierarchy pages download once within an export');
        $pointSplit=(new \SweepLine\BeamLidar($batchDownload,$batchDecode,array_replace($config,['max_decoded_points'=>1500])))->acquire($many,$dir,fn($m)=>null);
        check($pointSplit['acquisition']['status']==='complete'&&in_array('batch_points',array_column($pointSplit['acquisition']['projects'][0]['batches'],'reason_code'),true),'Decoded-point planning splits batches before downloading an oversized point set');

        $partialDecode=static function($input,$output,$progress)use($batchDecode):void{
            $manifest=json_decode(file_get_contents($input),true,32,JSON_THROW_ON_ERROR);
            if($manifest['sections'][0]['id']===1){file_put_contents($output,"invalid-json\n");return;}
            $batchDecode($input,$output,$progress);
        };
        $partial=(new \SweepLine\BeamLidar($batchDownload,$partialDecode,array_replace($config,['batch_sections'=>1])))->acquire($many,$dir,fn($m)=>null);
        check($partial['acquisition']['projects'][0]['status']==='partial'&&$partial['acquisition']['projects'][0]['sections_completed']===2&&$partial['sections'][0]['evidence']&&!$partial['sections'][1]['evidence']&&$partial['sections'][2]['evidence'],'A failed middle batch preserves both earlier and later complete measurements');
        check(($partial['sections'][1]['acquisition_issues'][0]['code']??'')==='acquisition_limited','Incomplete sections carry a distinct acquisition issue into road analysis');
        $foreignDecode=static function($input,$output,$progress)use($points):void{file_put_contents($output,json_encode(['section_id'=>2,'samples'=>$points])."\n");};
        $foreign=(new \SweepLine\BeamLidar($batchDownload,$foreignDecode,array_replace($config,['batch_sections'=>1])))->acquire($many,$dir,fn($m)=>null);
        check(!$foreign['sections'][0]['evidence']&&!$foreign['sections'][1]['evidence']&&count($foreign['sections'][2]['evidence'])===1,'Decoder cannot publish samples belonging to a different batch');
        $budget=(new \SweepLine\BeamLidar($batchDownload,$batchDecode,array_replace($config,['batch_sections'=>1,'max_requests'=>6])))->acquire($many,$dir,fn($m)=>null);
        check($budget['acquisition']['status']==='limited'&&$budget['acquisition']['projects'][0]['reason_code']==='request_budget'&&$budget['sections'][0]['evidence']&&!$budget['sections'][1]['evidence']&&!$budget['sections'][2]['evidence'],'Global acquisition exhaustion retains completed batches and leaves the rest unknown');
        $cancelDecode=static function($input,$output,$progress)use($batchDecode):void{$batchDecode($input,$output,$progress);throw new \SweepLine\JobCancelled('cancel during decode');};
        $cancelled=false;try{(new \SweepLine\BeamLidar($batchDownload,$cancelDecode))->acquire($many,$dir,fn($m)=>null);}catch(\SweepLine\JobCancelled $e){$cancelled=true;}
        check($cancelled&&glob($dir.'/banking-node-*.laz')===[]&&glob($dir.'/banking-hierarchy-*.json')===[]&&!is_file($dir.'/banking-samples.jsonl'),'Mid-batch cancellation removes cached tiles, hierarchy pages and decoded samples');

        $mode='missing-spatial';$calls=[];
        $matched=(new \SweepLine\BeamLidar($batchDownload,$batchDecode))->acquire($many,$dir,fn($m)=>null);
        check($matched['sections'][0]['evidence'][0]['status']==='accepted'&&in_array('exact-workunit',array_column($matched['acquisition']['metadata_queries'],'kind'),true),'Exact work-unit query recovers metadata absent from the spatial response');
        $targetQueries=array_filter($calls,static function($url){if(!str_starts_with($url,\SweepLine\BeamLidar::INDEX))return false;parse_str((string)parse_url($url,PHP_URL_QUERY),$q);return str_contains($q['where']??'','UPPER(workunit)')&&!isset($q['geometry']);});
        check(count($targetQueries)===1,'Fallback metadata lookup targets exact work units instead of repeating the geographic query');
        $mode='paged';$paged=(new \SweepLine\BeamLidar($batchDownload,$batchDecode))->acquire($many,$dir,fn($m)=>null);
        check($paged['sections'][0]['evidence'][0]['status']==='accepted'&&count($paged['acquisition']['metadata_queries'])===2,'Spatial metadata pagination retains verified records beyond the first page');
        $mode='alias';$alias=(new \SweepLine\BeamLidar($batchDownload,$batchDecode))->acquire($many,$dir,fn($m)=>null);
        check(count($alias['acquisition']['projects'])===1&&count($alias['acquisition']['projects'][0]['aliases'])===2&&count($alias['sections'][0]['evidence'])===1,'Catalog aliases of the same work unit are acquired and compared only once');
        $mode='alias-fallback';$fallback=(new \SweepLine\BeamLidar($batchDownload,$batchDecode))->acquire($many,$dir,fn($m)=>null);
        check($fallback['acquisition']['status']==='complete'&&count($fallback['acquisition']['projects'][0]['alias_attempts'])===2&&$fallback['sections'][0]['evidence'][0]['source']['id']==='usgs-ept:USGS_LPC_Offline_2020_LAS_2021','Unavailable catalog alias can fall back to the same work unit without losing provenance or duplicating evidence');

        $provider=json_decode(file_get_contents(__DIR__.'/fixtures/lidar-workunit-index.json'),true,32,JSON_THROW_ON_ERROR);
        $actual=\SweepLine\BeamLidar::metadata('USGS_LPC_CA_NoCAL_Wildfires_B1_2018',$provider['features']);
        check($actual['vertical_units']==='metres'&&$actual['collected_start']==='2018-07-14'&&$actual['collected_end']==='2018-08-20'&&$actual['quality_level']==='QL 2','Captured USGS fallback work-unit record verifies dates and metres without using the similarly named Plumas survey');
        $duplicates=$provider['features'];$duplicate=$duplicates[1];$duplicate['attributes']['OBJECTID']=999;$duplicates[]=$duplicate;
        check(\SweepLine\BeamLidar::metadata('usgs_lpc_ca_nocal_wildfires_b1_2018',$duplicates)['metadata_match']['status']==='matched','Equivalent footprint records and case variations are not mistaken for conflicting metadata');
        $duplicates[2]['attributes']['collect_end']+=86400000;$conflict=\SweepLine\BeamLidar::metadata('CA_NoCAL_Wildfires_B1_2018',$duplicates);
        check($conflict['metadata_match']['status']==='conflicting'&&!isset($conflict['collected_end'])&&$conflict['vertical_units']===null,'Conflicting exact work-unit dates remain unverified');
        check(\SweepLine\BeamLidar::metadata('CA_NoCAL_Wildfires_B1_2018',[$provider['features'][0]])['metadata_match']['status']==='not_found','Related project names never authorize a fuzzy work-unit match');
    }finally{foreach(scandir($dir) as $name)if($name!=='.'&&$name!=='..'&&is_file($dir.'/'.$name))unlink($dir.'/'.$name);rmdir($dir);}
})();
