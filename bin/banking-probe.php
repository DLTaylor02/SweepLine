#!/usr/bin/env php
<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
use SweepLine\{BeamLidar,BeamBankFit,BeamBanking};
// Explicit offline/live diagnostic locations; never production road-specific rules.
if(count($argv)!==2){fwrite(STDERR,"Usage: php bin/banking-probe.php reference.json\nSee docs/banking.md for the input format.\n");exit(2);}
$input=json_decode(file_get_contents($argv[1]),true,32,JSON_THROW_ON_ERROR);
$c=BeamBankFit::config();$sections=[];
foreach($input['sections']??[] as $i=>$s){
    [$lon,$lat]=$s['center'];if(!is_numeric($lon)||!is_numeric($lat)||$lon< -125||$lon> -66||$lat<24||$lat>50)throw new InvalidArgumentException('Diagnostic coordinates must be in the continental US.');
    [$mx,$my]=BeamLidar::mercator((float)$lon,(float)$lat);$angle=deg2rad((float)$s['bearing_deg']);$width=(float)$s['width_m'];if($width<3||$width>20)throw new InvalidArgumentException('Diagnostic pavement width must be 3-20 metres.');
    $sections[]=['id'=>$i,'track'=>'diagnostic','station_m'=>$i*20.,'point'=>[$mx,$my],'tangent'=>[sin($angle),cos($angle)],'width_m'=>$width,'excluded'=>null,'evidence'=>[],
        'mx'=>$mx,'my'=>$my,'tx'=>sin($angle),'ty'=>cos($angle),'scale'=>cos(deg2rad($lat)),'lon'=>$lon,'lat'=>$lat,'half_length_m'=>$c['window_m']/2,'half_width_m'=>min($width*$c['interior_fraction']/2,$width/2-$c['alignment_margin_m'])];
}
if(!$sections||count($sections)>$c['max_sections'])throw new InvalidArgumentException('Provide a bounded nonempty sections list.');
$dir=sys_get_temp_dir().'/sweepline-bank-'.bin2hex(random_bytes(8));if(!mkdir($dir,0700))throw new RuntimeException('Cannot create diagnostic workspace.');
try{
    $data=(new BeamLidar())->acquire($sections,$dir,static function($m){if($m!==null)fwrite(STDERR,$m."\n");});
    foreach($data['sections'] as $i=>&$s){$s['selection']=BeamBanking::choose($s['evidence']);if(isset($input['sections'][$i]['reference_ratio'])){
        $reference=$input['sections'][$i];$winner=$s['selection']['winner'];$s['independent_reference']=['source'=>$reference['reference_url']??null,'kind'=>$reference['reference_kind']??'unspecified','ratio'=>$reference['reference_ratio'],'difference_ratio'=>$winner?$winner['slope']-$reference['reference_ratio']:null,'note'=>'Comparison with a record is not proof of unchanged current conditions or calibrated accuracy.'];
    }}unset($s);
    echo json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
}finally{foreach(scandir($dir) as $name)if($name!=='.'&&$name!=='..'&&is_file($dir.'/'.$name))unlink($dir.'/'.$name);rmdir($dir);}
