<?php
(function()use($db):void{
    $q=$db->query("SELECT ST_AsGeoJSON(ST_Transform(ST_GeomFromText('LINESTRING(-100 40,-99.998 40)',4326),32614),9)");
    $line=json_decode($q->fetchColumn(),true,32,JSON_THROW_ON_ERROR)['coordinates'];
    $plan=['points'=>$line,'sources'=>[['points'=>$line,'highway'=>'secondary','direction'=>0,'tags'=>['width'=>'8','surface'=>'asphalt']]],'bounds'=>[$line[0][0]-100,$line[0][1]-100,$line[1][0]+100,$line[1][1]+100],'epsg'=>32614];
    $project=static function($points)use($db):array{$q=$db->prepare('SELECT ST_AsGeoJSON(ST_Transform(ST_SetSRID(ST_GeomFromGeoJSON(?),32614),3857),9)');$q->execute([json_encode(['type'=>'MultiPoint','coordinates'=>$points],JSON_THROW_ON_ERROR)]);return json_decode($q->fetchColumn(),true,32,JSON_THROW_ON_ERROR)['coordinates'];};
    $sections=\SweepLine\BeamLidar::sections($plan,$project);
    check(count($sections)>=8&&abs($sections[0]['lat']-40)<.00001&&$sections[0]['lon']> -100,'Native PostGIS supplies correctly projected, metre-spaced banking sections');
    check(abs($sections[0]['scale']-cos(deg2rad(40)))<1e-6&&abs($sections[0]['width_m']-8)<1e-6,'Mercator ground-distance scale and lane width remain independent');
    $plan['sources'][0]['tags']['surface']='gravel';$unpaved=\SweepLine\BeamLidar::sections($plan,$project);check($unpaved[0]['excluded']==='mapped_unpaved_surface','Mapped unpaved road is excluded before LiDAR acquisition');
})();
