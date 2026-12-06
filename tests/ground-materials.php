<?php
use SweepLine\{BeamGroundMaterials,BeamRaster,BeamTerrain,BeamPolygon,BeamTunnelClearance};
$nativeMat=BeamTerrain::material('native',0,'/levels/test/',16,2);
$groundMat=BeamGroundMaterials::material('ground',0,'/levels/test/','stock',8);
check($groundMat['Stages'][0]['baseColorMap']===$nativeMat['baseColorBaseTex'],'Replacement terrain shares native palette tint texture');
check($groundMat['Stages'][0]['detailMap']===$nativeMat['baseColorDetailTex']&&$groundMat['Stages'][0]['detailNormalMap']===$nativeMat['normalDetailTex'],'Replacement terrain shares native stock color and normal detail');
check($groundMat['Stages'][0]['detailBaseColorMapStrength']===$nativeMat['baseColorDetailStrength'][0]&&$groundMat['Stages'][0]['detailNormalMapStrength']===$nativeMat['normalDetailStrength'][0],'Replacement terrain retains native bounded grass detail strengths');
check($groundMat['Stages'][0]['detailMapUseUV']===1&&$groundMat['Stages'][0]['detailScale']===[0.125,0.125],'Stock mesh detail uses world-scale secondary UVs');
$aerialMat=BeamGroundMaterials::material('ground',5,'/levels/test/','aerial',8);
check(str_ends_with($aerialMat['Stages'][0]['baseColorMap'],'aerial.color.png')&&!isset($aerialMat['Stages'][0]['detailMap']),'Aerial-only terrain keeps its original fallback material');
$materialRaster=new BeamRaster(4,40,str_repeat(pack('g',0),16),str_repeat(chr(100),48));
$materialLayers=str_repeat(chr(0),16);$materialLayers[1*4+1]=chr(7);
$materialSurface=['vertices'=>[[1,11,3],[19,11,3],[19,19,3]],'faces'=>[[0,1,2]]];
$textured=BeamGroundMaterials::prepare($materialSurface,$materialLayers,$materialRaster,'stock','ground','/levels/test/',static fn($m)=>null);
check(isset($textured['materials']['ground_0'],$textured['materials']['ground_7']),'Replacement terrain follows native layer boundaries instead of reclassifying imagery');
$xml=simplexml_load_string(BeamGroundMaterials::xml($textured));$xml->registerXPathNamespace('c','http://www.collada.org/2005/11/COLLADASchema');
check(count($xml->xpath('//c:triangles/c:input[@semantic="TEXCOORD" and @set="1"]'))>0,'Terrain COLLADA exports detail UV layer independently from geographic tint UVs');
$wall=['vertices'=>[[10,10,0],[10,20,0],[10,20,10]],'faces'=>[[0,1,2]]];
$wallTextured=BeamGroundMaterials::prepare($wall,$materialLayers,$materialRaster,'stock','wall','/levels/test/',static fn($m)=>null);
check(abs(BeamPolygon::cross(...$wallTextured['detail_uv'][0]))>1,'Vertical tunnel terrain receives non-collapsed detail texture coordinates');

// Exact road prisms remove protruding replacement ground while preserving the roof.
$cutSurface=['vertices'=>[[0,0,0.2],[10,0,0.2],[10,10,0.2],[0,0,6],[10,0,6],[10,10,6]],'faces'=>[[0,1,2],[3,4,5]],'uv'=>[[[0,0],[1,0],[1,1]],[[0,0],[1,0],[1,1]]]];
$cleared=BeamTunnelClearance::clear($cutSurface,[[[0,0,0],[10,0,0],[10,10,0]]],static fn($m)=>null);
$heights=array_column($cleared['vertices'],2);
check(min($heights)<-0.049&&abs(max($heights)-6)<1e-8,'Exact tunnel cut lowers protruding floor below pavement and preserves overburden');
check($cleared['report']['corrected_pieces']>0&&count($cleared['uv'])===count($cleared['faces']),'Exact tunnel correction records work and preserves texture coordinates');

$qRaster=new BeamRaster(4,40,str_repeat(pack('g',102.123),16),str_repeat(chr(100),48));
$qExpected=round(($qRaster->cell(0,0)-100)/64*65536)*64/65536;
check(abs($qRaster->nativeHeight(15,15,100,64)-$qExpected)<1e-10,'Replacement boundaries use map-local terrain heights at serialization precision');

$chunkFixture=['vertices'=>[[0,0,0],[1,0,0],[0,1,0]],'faces'=>array_fill(0,10001,[0,1,2]),'uv'=>array_fill(0,10001,[[0,0],[1,0],[0,1]]),'detail_uv'=>array_fill(0,10001,[[0,0],[1,0],[0,1]]),'face_materials'=>array_fill(0,10001,'chunk'),'materials'=>['chunk'=>[]]];
$chunks=[];$files=BeamGroundMaterials::write($chunkFixture,'ground.dae',static function($file,$xml)use(&$chunks){$doc=simplexml_load_string($xml);$doc->registerXPathNamespace('c','http://www.collada.org/2005/11/COLLADASchema');$chunks[$file]=(int)$doc->xpath('//c:triangles')[0]['count'];});
check($files===['ground.dae','ground-1.dae']&&array_sum($chunks)===10001&&max($chunks)===10000,'Terrain serialization uses bounded mesh parts without losing collision faces');

$fallbackNative=BeamTerrain::material('fallback',5,'/levels/test/',16,2);
$fallbackMesh=BeamGroundMaterials::material('fallback',5,'/levels/test/','stock',8);
check(isset($fallbackMesh['Stages'][0]['detailMap'])&&$fallbackMesh['Stages'][0]['detailMap']===$fallbackNative['baseColorDetailTex']&&str_ends_with($fallbackMesh['Stages'][0]['baseColorMap'],'fallback.color.png'),'Stock imagery fallback retains its aerial color and gains shared neutral ground detail');
check(isset($groundMat['Stages'][0]['detailMapUseUV'],$groundMat['Stages'][0]['normalDetailMapUseUV'])&&!isset($groundMat['Stages'][0]['detailMapUV']),'Terrain materials use BeamNG documented detail UV property names');
$lowSurface=['vertices'=>[[-5,-5,-2],[15,-5,-2],[15,15,-2],[-5,15,-2]],'faces'=>[[0,1,2],[0,2,3]],'uv'=>[[[0,0],[1,0],[1,1]],[[0,0],[1,1],[0,1]]]];
$supportPavements=[['points'=>[[0,0,0],[10,0,0],[10,10,0]],'raise_floor'=>true],['points'=>[[0,0,0],[10,10,0],[0,10,0]],'raise_floor'=>true]];
$supported=BeamTunnelClearance::clear($lowSurface,$supportPavements,static fn($m)=>null);
check(max(array_column($supported['vertices'],2))>-.051&&$supported['report']['connecting_faces']>0,'Low tunnel ground reaches the road floor with connecting terrain faces');
$diagonalWall=false;foreach($supported['faces'] as $face){$tri=array_map(static fn($id)=>$supported['vertices'][$id],$face);if(abs(BeamPolygon::cross(...$tri))<1e-8){$internal=true;foreach($tri as $p)$internal=$internal&&abs($p[0]-$p[1])<1e-7&&$p[0]>0.01&&$p[0]<9.99;$diagonalWall=$diagonalWall||$internal;}}
check(!$diagonalWall,'Tunnel connecting faces never become internal walls across a pavement diagonal');
