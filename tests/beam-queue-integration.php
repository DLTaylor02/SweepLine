<?php
(function()use($db,$administrator):void{
    $db->beginTransaction();$jobs=new \SweepLine\BeamJobs($db);$prefix=bin2hex(random_bytes(12));$ids=[];
    try{
        $base=(int)$db->query("SELECT count(*) FROM beamng_exports WHERE status='running' OR (status='queued' AND cancel_requested=false)")->fetchColumn();
        $insert=$db->prepare("INSERT INTO beamng_exports(id,user_id,fingerprint,name,payload,status,created_at) VALUES (?,?,?,'Queue fixture','{}'::jsonb,?,'1900-01-01'::timestamptz)");
        for($i=0;$i<21;$i++){$ids[]=$prefix.sprintf('%08x',$i);$insert->execute([$ids[$i],$administrator['id'],'queue-'.$ids[$i],$i===0?'running':'queued']);}
        $running=$jobs->status((int)$administrator['id'],$ids[0]);$second=$jobs->status((int)$administrator['id'],$ids[1]);$third=$jobs->status((int)$administrator['id'],$ids[2]);
        check($running['queue_position']===1&&$running['queue_total']===$base+21,'Running export is first and included in total queue count');
        check($third['queue_position']===$second['queue_position']+1,'Equal-time queued exports retain deterministic worker ID order');
        $jobs->cancel($ids[1],(int)$administrator['id']);$updated=$jobs->status((int)$administrator['id'],$ids[2]);
        check($updated['queue_position']===$second['queue_position']&&$updated['queue_total']===$base+20,'Cancelled waiting export is removed from live queue positions');
        $cancelled=$jobs->status((int)$administrator['id'],$ids[1]);check($cancelled['queue_position']===null,'Terminal exports have no active queue position');
        $db->prepare("UPDATE beamng_exports SET status='complete',expires_at=now()+interval '30 minutes' WHERE id=?")->execute([$ids[0]]);
        check($jobs->status((int)$administrator['id'],$ids[2])['queue_total']===$base+19,'Completed exports are excluded from the active queue total');
    }finally{$db->rollBack();}
})();

(function()use($db,$administrator,$customFavorite):void{
    $user=(int)$administrator['id'];$input=['favorite_id'=>$customFavorite['id']];
    $root=sys_get_temp_dir().'/sl-beam-reuse-'.bin2hex(random_bytes(6));
    $jobs=new \SweepLine\BeamJobs($db,null,$root);$ids=[];
    try{
        // Exceed both of the former queue limits before submitting through the normal API method.
        $insert=$db->prepare("INSERT INTO beamng_exports(id,user_id,fingerprint,name,payload) VALUES (?,?,'fixture','Queue fixture','{}')");
        for($i=0;$i<21;$i++){$id=bin2hex(random_bytes(16));$insert->execute([$id,$user]);$ids[]=$id;}
        $first=$jobs->create($user,$input);$id=$first['id'];$ids[]=$id;
        check($first['status']==='queued'&&$first['queue_total']>=22,'New BeamNG requests are admitted beyond both former queue limits');
        check($jobs->create($user,$input)['id']===$id,'Identical queued requests reuse their job');
        mkdir($root.'/'.$id,0700,true);
        $file=$root.'/'.$id.'/map.zip';$zip=new ZipArchive();
        $zip->open($file,ZipArchive::CREATE);$zip->addFromString('test.txt','Queue fixture');$zip->close();
        $finish=$db->prepare("UPDATE beamng_exports SET status='complete',report=jsonb_build_object('sweepline_version',?::text),expires_at=now()+interval '23 hours' WHERE id=?");
        $finish->execute([\SweepLine\Version::number(),$id]);
        $expires=$jobs->status($user,$id)['expires_at'];
        $again=$jobs->create($user,$input);
        check($again['id']===$id&&isset($again['download_url'])&&$again['expires_at']===$expires,'Matching same-version export returns its download with the original expiry');
        $reverse=$jobs->create($user,$input+['orientation'=>'reverse']);$ids[]=$reverse['id'];
        check($reverse['id']!==$id,'Reversed orientation is a different map');
        $finish->execute(['0.1.0',$id]);
        $new=$jobs->create($user,$input);$ids[]=$new['id'];
        check($new['id']!==$id&&$new['status']==='queued','A map built by another version is not reused');
        $jobs->cancel($new['id'],$user);
        $finish->execute([\SweepLine\Version::number(),$id]);
        $db->prepare("UPDATE beamng_exports SET expires_at=now()-interval '1 second' WHERE id=?")->execute([$id]);
        $expired=$jobs->create($user,$input);$ids[]=$expired['id'];
        check($expired['id']!==$id&&!isset($jobs->status($user,$id)['download_url']),'Expired exports cannot be reused or downloaded');
        $jobs->cancel($expired['id'],$user);
        $finish->execute([\SweepLine\Version::number(),$id]);unlink($file);
        $missing=$jobs->create($user,$input);$ids[]=$missing['id'];
        check($missing['id']!==$id&&!isset($jobs->status($user,$id)['download_url']),'A missing ZIP falls back to generation');
    }finally{
        if(isset($file)&&is_file($file))unlink($file);
        if(isset($file)&&is_dir(dirname($file)))rmdir(dirname($file));
        if(is_dir($root))rmdir($root);
        $delete=$db->prepare('DELETE FROM beamng_exports WHERE id=?');
        foreach($ids as $id)$delete->execute([$id]);
    }
})();
