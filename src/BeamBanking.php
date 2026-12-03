<?php
declare(strict_types=1);
namespace SweepLine;

/** Export-local evidence comparison and conservative application of planar banking. */
final class BeamBanking
{
    /** Compact, distinct explanations; one unknown section can have several limitations. */
    public static function details(array $report): array
    {
        $acquisition=$report['acquisition']??[];$limited=in_array($acquisition['status']??'',['limited','unavailable'],true);$metadata=false;$counts=['acquisition_limited'=>0,'metadata_unverified'=>0,'crown_unsupported'=>0];
        foreach($acquisition['projects']??[] as $p)if(empty($p['source']['vertical_units'])||(($p['status']??'')!=='analyzed'&&!isset($p['source']['collected_end'])))$metadata=true;
        foreach($report['tracks']??[] as $track)foreach($track['sections']??[] as $s){
            if(($s['status']??'')==='accepted')continue;
            $flags=[];foreach($s['acquisition_issues']??[] as $issue)if(($issue['code']??'')==='acquisition_limited'){$flags['acquisition_limited']=true;$limited=true;}
            foreach($s['rejections']??[] as $e)foreach($e['reasons']??[] as $reason){
                if(in_array($reason,['unverified_vertical_units','unknown_collection_date','missing_source_provenance'],true)){$flags['metadata_unverified']=true;$metadata=true;}
                if($reason==='crowned_cross_section_not_representable')$flags['crown_unsupported']=true;
            }
            foreach($flags as $code=>$_)$counts[$code]++;
        }
        $out=[];
        if($limited)$out[]=['code'=>'acquisition_limited','label'=>'Acquisition limited','sections'=>$counts['acquisition_limited'],'message'=>'Some LiDAR acquisition or analysis could not finish within the resource limits, or the provider was unavailable. Completed batches were retained; incomplete batches did not supply banking.'];
        if($metadata)$out[]=['code'=>'metadata_unverified','label'=>'Metadata unverified','sections'=>$counts['metadata_unverified'],'message'=>'Collection dates or vertical units could not be verified consistently for some evidence. That evidence was not used; this does not establish that the measured road surface is poor.'];
        if($counts['crown_unsupported'])$out[]=['code'=>'crown_unsupported','label'=>'Crown unsupported','sections'=>$counts['crown_unsupported'],'message'=>$counts['crown_unsupported'].' unknown sections have a substantial road crown that the current single-plane road mesh cannot reproduce. Those sections retain their existing cross section.'];
        return $out;
    }
    public static function summary(array $report,?array $details=null): string
    {
        $selected=(int)($report['selected_sections']??0);$total=(int)($report['total_sections']??0);$nodes=(int)($report['applied_nodes']??0);
        if(($report['acquisition']['status']??'')==='disabled')return 'Banking is disabled; existing cross sections retained.';
        if(!$nodes){$labels=array_column($details??self::details($report),'label');return 'Banking not applied: '.($labels?strtolower(implode('; ',$labels)):'no accepted applicable evidence').'. Existing cross sections retained.';}
        return 'Banking: '.$selected.' of '.$total.' sections have accepted evidence; '.$nodes.' road nodes use bounded banking transitions. Remaining sections retain their existing cross section.';
    }
    /** Imagery is an exclusion check, never a cross-slope source or proof of asphalt. */
    public static function imagery(array $section,array $bounds,BeamRaster $raster): array
    {
        $bad=0;$count=0;$step=$raster->side/$raster->size;[$dx,$dy]=$section['tangent'];$half=$section['half_width_m'];
        foreach([-6.,0.,6.] as $along)foreach([-1.,-.5,0.,.5,1.] as $fraction){$right=$fraction*$half;$x=$section['point'][0]-$bounds[0]+$dx*$along+$dy*$right;$y=$section['point'][1]-$bounds[1]+$dy*$along-$dx*$right;
            if($x<0||$y<0||$x>=$raster->side||$y>=$raster->side)return ['status'=>'unknown','reason'=>'pavement_imagery_outside_map'];
            [$r,$g,$b]=$raster->rgb(min($raster->size-1,(int)floor($x/$step)),min($raster->size-1,(int)floor($y/$step)));$count++;
            if(($g>$r*1.18&&$g>$b*1.18&&$g-$r>12)||($b>$r*1.6&&$b>$g*1.4&&$r+$g+$b>120))$bad++;
        }
        return ['status'=>$bad/$count>.2?'rejected':'screened','reason'=>$bad/$count>.2?'imagery_suggests_vegetation_or_water_in_pavement':null,'non_pavement_fraction'=>$bad/$count,'note'=>'Neutral/dark pixels do not prove pavement or surveyed alignment. Fit and perturbation tests still apply.'];
    }
    /** Other verified providers can submit the same measured quality/provenance contract. */
    public static function choose(array $evidence,?array $config=null): array
    {
        $c=$config??BeamBankFit::config();$usable=[];$rejections=[];
        foreach($evidence as $e){
            if(!is_array($e)||!is_array($e['source']??null)){$rejections[]=['reasons'=>['invalid_evidence_contract']];continue;}
            $reasons=$e['reasons']??[];$source=$e['source']??[];
            if(!in_array($e['kind']??'', ['lidar-estimated','measured','design-derived'],true))$reasons[]='unsupported_evidence_kind';
            if(($source['condition']??'existing')==='proposed')$reasons[]='proposed_design_not_existing_condition';
            if(($e['kind']??'')==='design-derived'&&($source['condition']??'')!=='verified-as-built')$reasons[]='unverified_as_built_condition';
            foreach(['slope','uncertainty_ratio','quality_score','coverage','residual_m'] as $field)if(!isset($e[$field])||!is_numeric($e[$field])||!is_finite((float)$e[$field])){$reasons[]='missing_quality_measurements';$e[$field]=null;}
            if(in_array('missing_quality_measurements',$reasons,true)){$e['reasons']=array_values(array_unique($reasons));$rejections[]=$e;continue;}
            if(($e['coverage']??0)<$c['min_coverage']||($e['coverage']??2)>1||($e['uncertainty_ratio']??-1)<0||($e['uncertainty_ratio']??INF)>$c['max_uncertainty']||abs($e['slope']??INF)>$c['max_bank']||($e['residual_m']??-1)<0||($e['residual_m']??INF)>$c['max_residual_m']||($e['quality_score']??0)<$c['min_score']||($e['quality_score']??101)>100)$reasons[]='quality_requirements_not_met';
            if(!is_string($source['id']??null)||$source['id']===''||!is_string($source['collected_end']??null)||strtotime($source['collected_end'])===false)$reasons[]='missing_source_provenance';
            $date=is_string($source['collected_end']??null)?strtotime($source['collected_end']):false;
            if($date!==false&&($date>time()+86400||time()-$date>20*31557600))$reasons[]='source_date_not_eligible';
            if($date!==false&&isset($source['reconstructed_at'])&&$date<strtotime($source['reconstructed_at']))$reasons[]='predates_known_reconstruction';
            if(($e['status']??'')!=='accepted'||$reasons){$e['reasons']=array_values(array_unique($reasons?:['provider_rejected']));$rejections[]=$e;continue;}
            $usable[]=$e;
        }
        usort($usable,static fn($a,$b)=>($b['quality_score']<=>$a['quality_score'])?:strcmp($b['source']['collected_end']??'',$a['source']['collected_end']??'')?:strcmp($a['source']['id']??'',$b['source']['id']??''));
        foreach($usable as $i=>$a)foreach(array_slice($usable,$i+1) as $b){
            $difference=abs($a['slope']-$b['slope']);$threshold=max(.012,$a['uncertainty_ratio']+$b['uncertainty_ratio']);
            if($difference>$threshold)return ['status'=>'unknown','reason'=>'sources_disagree','winner'=>null,'disagreement_ratio'=>$difference,'evidence'=>$usable,'rejections'=>$rejections];
        }
        return ['status'=>$usable?'accepted':'unknown','reason'=>$usable?null:'no_trustworthy_evidence','winner'=>$usable[0]??null,'evidence'=>$usable,'rejections'=>$rejections];
    }
    public static function emptyReport(string $reason='not_requested'): array
    {
        return ['status'=>'unknown','reason'=>$reason,'tracks'=>[],'applied_nodes'=>0,'selected_sections'=>0,'total_sections'=>0,'confidence_note'=>'Quality scores are heuristic, not calibrated probabilities. Unknown cross sections retain the existing default.'];
    }
    /** Keep at-grade joins and estimated structures flat; never bank bridges from ground points. */
    public static function apply(array $road,array $profiles,array $sections,array $bounds,array $spans=[],array $junctions=[],?array $config=null): array
    {
        $c=$config??BeamBankFit::config();$chain=[0.];for($i=1;$i<count($road);$i++)$chain[]=$chain[$i-1]+hypot($road[$i][0]-$road[$i-1][0],$road[$i][1]-$road[$i-1][1]);
        $samples=[];$decisions=[];$selected=0;$grid=[];
        foreach($sections as $s){
            $decision=self::choose($s['evidence']??[],$c);if(!empty($s['excluded'])){$decision['status']='unknown';$decision['reason']=$s['excluded'];$decision['winner']=null;}$decision['station_m']=$s['station_m'];$decision['point']=$s['point'];
            $record=$decision;if($record['winner'])$record['evidence']=array_values(array_filter($record['evidence'],static fn($e)=>$e['source']['id']!==$record['winner']['source']['id']));
            if(isset($s['imagery']))$record['imagery']=$s['imagery'];
            if(isset($s['acquisition_issues']))$record['acquisition_issues']=$s['acquisition_issues'];$decisions[]=$record;
            if($decision['status']==='accepted')$selected++;
            $samples[]=$s+['decision'=>$decision];
        }
        usort($samples,static fn($a,$b)=>$a['station_m']<=>$b['station_m']);
        foreach($samples as $id=>$s)$grid[(int)floor($s['point'][0]/32).':'.(int)floor($s['point'][1]/32)][]=$id;
        $values=[];$eligible=[];$reasons=[];$observed=[];$winners=[];
        foreach($road as $i=>$point){
            $best=INF;$sample=null;
            $gx=(int)floor(($point[0]+$bounds[0])/32);$gy=(int)floor(($point[1]+$bounds[1])/32);
            for($x=-1;$x<=1;$x++)for($y=-1;$y<=1;$y++)foreach($grid[($gx+$x).':'.($gy+$y)]??[] as $id){$s=$samples[$id];$d=hypot($point[0]+$bounds[0]-$s['point'][0],$point[1]+$bounds[1]-$s['point'][1]);if($d<$best){$best=$d;$sample=$s;}}
            $value=0.;$reason='no_trustworthy_evidence';
            if($sample&&$best<=$c['section_m']*.8&&$sample['decision']['status']==='accepted'){
                $a=$road[max(0,$i-1)];$b=$road[min(count($road)-1,$i+1)];$dx=$b[0]-$a[0];$dy=$b[1]-$a[1];$length=hypot($dx,$dy)?:1.;$tx=$sample['tangent'][0];$ty=$sample['tangent'][1];$dot=($dx*$tx+$dy*$ty)/$length;
                $lateral=abs(($point[0]+$bounds[0]-$sample['point'][0])*$ty-($point[1]+$bounds[1]-$sample['point'][1])*$tx);
                if(abs($dot)<.98||$lateral>1.)$reason='export_alignment_differs_from_evidence';
                else{$value=$sample['decision']['winner']['slope']*($dot<0?-1:1);$reason='supported';}
            }
            foreach($spans as $span)if($chain[$i]>=$span['start_m']-$c['structure_transition_m']&&$chain[$i]<=$span['end_m']+$c['structure_transition_m']){$value=0.;$reason='structure_or_approach_requires_deck_evidence';break;}
            foreach($junctions as $p)if(hypot($point[0]+$bounds[0]-$p[0],$point[1]+$bounds[1]-$p[1])<$c['junction_transition_m']){$value=0.;$reason='junction_or_merge';break;}
            if(isset($profiles[$i]['section_override'])){$value=0.;$reason='protected_existing_section';}
            $observed[]=$value;$values[]=$value;$eligible[]=$reason==='supported';$winners[]=$sample['decision']['winner']??null;$reasons[$reason]=($reasons[$reason]??0)+1;
        }
        // Limit roll-rate by reducing supported values toward unknown/default sections;
        // never propagate a nonzero measurement through an unknown span.
        for($pass=0;$pass<2;$pass++){
            $indices=$pass?array_reverse(array_keys($road)):array_keys($road);
            foreach($indices as $i){$j=$i+($pass?1:-1);if(!isset($values[$j])||!$eligible[$i])continue;$delta=$c['max_roll_change_per_m']*abs($chain[$i]-$chain[$j]);
                $cap=$values[$i]*$values[$j]<0?max(0.,$delta-abs($values[$j])):abs($values[$j])+$delta;
                $values[$i]=($values[$i]<0?-1:1)*min(abs($values[$i]),$cap);
            }
        }
        $applied=0;$maximum=0.;$adjusted=0.;
        foreach($profiles as $i=>&$p)if($eligible[$i]&&abs($values[$i])>1e-7){$p['cross_grade']=$values[$i];$p['banking_kind']=$winners[$i]['kind'];$p['banking_source_id']=$winners[$i]['source']['id']??null;$p['banking_observed_ratio']=$observed[$i];$p['banking_transition']=abs($values[$i]-$observed[$i])>1e-7;$applied++;$maximum=max($maximum,abs($values[$i]));$adjusted=max($adjusted,abs($values[$i]-$observed[$i]));}unset($p);
        return ['profiles'=>$profiles,'report'=>['selected_sections'=>$selected,'total_sections'=>count($sections),'applied_nodes'=>$applied,'maximum_applied_ratio'=>$maximum,'maximum_transition_adjustment_ratio'=>$adjusted,'node_reasons'=>$reasons,'sections'=>$decisions,'crown'=>'Crowned sections remain unknown; the current ribbon has one planar cross section.','contexts'=>'Bridges, tunnels, their approaches and at-grade junctions retain existing cross sections.']];
    }
}
