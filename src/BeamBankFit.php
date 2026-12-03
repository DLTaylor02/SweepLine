<?php
declare(strict_types=1);
namespace SweepLine;

/** Robust local model z = intercept + grade*along + bank*right + crown*abs(right). */
final class BeamBankFit
{
    public static function config(): array {return require SWEEPLINE_ROOT.'/config/banking.php';}
    private static function median(array $v): float {sort($v,SORT_NUMERIC);$n=count($v);return $n%2?$v[intdiv($n,2)]:($v[$n/2-1]+$v[$n/2])/2;}
    private static function solve(array $a,array $b): ?array
    {
        for($i=0;$i<4;$i++){
            $pivot=$i;for($j=$i+1;$j<4;$j++)if(abs($a[$j][$i])>abs($a[$pivot][$i]))$pivot=$j;
            if(abs($a[$pivot][$i])<1e-9)return null;
            [$a[$i],$a[$pivot]]=[$a[$pivot],$a[$i]];[$b[$i],$b[$pivot]]=[$b[$pivot],$b[$i]];
            $d=$a[$i][$i];for($k=$i;$k<4;$k++)$a[$i][$k]/=$d;$b[$i]/=$d;
            for($j=0;$j<4;$j++)if($j!==$i){$d=$a[$j][$i];for($k=$i;$k<4;$k++)$a[$j][$k]-=$d*$a[$i][$k];$b[$j]-=$d*$b[$i];}
        }
        return count(array_filter($b,static fn($v)=>!is_finite($v)))?null:$b;
    }
    private static function model(array $points,float $shift=0.): ?array
    {
        $weights=array_fill(0,count($points),1.);$z0=self::median(array_column($points,2));$fit=null;
        for($iteration=0;$iteration<5;$iteration++){
            $a=array_fill(0,4,array_fill(0,4,0.));$b=array_fill(0,4,0.);
            foreach($points as $i=>$p){$v=[1.,$p[0],$p[1]-$shift,abs($p[1]-$shift)];$w=$weights[$i];
                for($j=0;$j<4;$j++){$b[$j]+=$w*$v[$j]*($p[2]-$z0);for($k=0;$k<4;$k++)$a[$j][$k]+=$w*$v[$j]*$v[$k];}}
            $fit=self::solve($a,$b);if($fit===null)return null;$errors=[];
            foreach($points as $p)$errors[]=$p[2]-$z0-$fit[0]-$fit[1]*$p[0]-$fit[2]*($p[1]-$shift)-$fit[3]*abs($p[1]-$shift);
            if(!is_finite($fit[0]+$z0)||array_filter($errors,static fn($v)=>!is_finite($v)))return null;
            $center=self::median($errors);$sigma=max(.005,1.4826*self::median(array_map(static fn($e)=>abs($e-$center),$errors)));
            foreach($errors as $i=>$e)$weights[$i]=min(1.,1.5*$sigma/max(1e-9,abs($e-$center)));
        }
        return ['intercept_m'=>$fit[0]+$z0,'grade'=>$fit[1],'slope'=>$fit[2],'crown'=>$fit[3],'sigma_m'=>$sigma,'errors'=>$errors];
    }
    /** Input points have already been restricted to mapped pavement interiors and suitable returns. */
    public static function estimate(array $points,float $width,array $provenance=[],?array $config=null,?int $assessedAt=null): array
    {
        $c=$config??self::config();$now=$assessedAt??time();$half=max(0.,$width/2-$c['alignment_margin_m']);$half=min($half,$width*$c['interior_fraction']/2);
        $points=array_values(array_filter($points,static fn($p)=>count($p)>=3&&is_finite((float)$p[0])&&is_finite((float)$p[1])&&is_finite((float)$p[2])&&abs($p[0])<=$c['window_m']/2&&abs($p[1])<=$half));
        $result=['kind'=>'lidar-estimated','source'=>$provenance,'assessed_utc'=>gmdate('c',$now),'status'=>'rejected','reasons'=>[],'point_count'=>count($points),'inner_width_m'=>2*$half];
        if(count($points)<$c['min_points']||$half<1.){$result['reasons'][]='insufficient_pavement_points';return $result;}
        $fit=self::model($points);if($fit===null){$result['reasons'][]='degenerate_cross_section';return $result;}
        $inliers=[];foreach($points as $i=>$p)if(abs($fit['errors'][$i])<=max(.025,3*$fit['sigma_m']))$inliers[]=$p;
        if(count($inliers)<$c['min_points']){$result['reasons'][]='insufficient_inliers';return $result;}
        $refit=self::model($inliers);if($refit===null){$result['reasons'][]='insufficient_inliers';return $result;}$fit=$refit;
        $bins=[];$alongBins=[];$left=0;$right=0;$sumsq=0.;$den=0.;$stripIds=[];
        foreach($inliers as $i=>$p){$bin=max(0,min(7,(int)floor(($p[1]+$half)/(2*$half)*8)));$bins[$bin]=true;$alongBins[max(0,min(3,(int)floor(($p[0]+$c['window_m']/2)/$c['window_m']*4)))]=true;
            $left+=(int)($p[1]<-.25);$right+=(int)($p[1]>.25);$sumsq+=$fit['errors'][$i]**2;$den+=$p[1]**2;if(isset($p[3]))$stripIds[(string)$p[3]]=true;}
        $residual=sqrt($sumsq/max(1,count($inliers)));$coverage=count($bins)/8;$density=count($inliers)/max(1,$half*2*$c['window_m']);
        $sensitivity=0.;foreach([-$c['alignment_probe_m'],$c['alignment_probe_m']] as $shift){$m=self::model($inliers,$shift);if($m===null){$sensitivity=null;break;}$delta=abs($m['slope']-$fit['slope']);if(!is_finite($delta)){$sensitivity=null;break;}$sensitivity=max($sensitivity,$delta);}
        // This includes a conservative systematic floor; it is NOT a calibrated confidence interval.
        $uncertainty=$sensitivity===null?null:max($c['systematic_slope_floor'],2*$residual/sqrt(max(1.,$den)))+$sensitivity;
        $reasons=[];
        // Independent flight strips must agree where both actually span the pavement.
        $strips=[];foreach($inliers as $p)if(isset($p[3]))$strips[(string)$p[3]][]=$p;
        foreach($strips as $strip)if(count($strip)>=24&&min(array_column($strip,1))<-$half*.6&&max(array_column($strip,1))>$half*.6){
            $m=self::model($strip);if($m&&(abs($m['slope']-$fit['slope'])>.01||abs($m['intercept_m']-$fit['intercept_m'])>.05))$reasons[]='flight_strip_disagreement';
        }
        if(count($inliers)<$c['min_points']||min($left,$right)<12||$density<$c['min_density_m2'])$reasons[]='sparse_pavement_coverage';
        if($coverage<$c['min_coverage']||count($alongBins)<3||!isset($bins[0],$bins[7]))$reasons[]='incomplete_cross_road_coverage';
        if(count($inliers)/count($points)<.7)$reasons[]='too_many_outliers';
        if($residual>$c['max_residual_m'])$reasons[]='rough_or_non_pavement_surface';
        if(abs($fit['crown'])>$c['max_crown'])$reasons[]='crowned_cross_section_not_representable';
        if(abs($fit['slope'])>$c['max_bank'])$reasons[]='implausible_cross_slope';
        if(abs($fit['grade'])>.35)$reasons[]='implausible_longitudinal_grade';
        if($sensitivity===null)$reasons[]='alignment_probe_failed';
        elseif($sensitivity>$c['max_alignment_sensitivity'])$reasons[]='alignment_sensitive';
        if($uncertainty===null||$uncertainty>$c['max_uncertainty'])$reasons[]='slope_uncertainty_too_large';
        if(($provenance['vertical_units']??null)!=='metres')$reasons[]='unverified_vertical_units';
        $date=$provenance['collected_end']??null;$stamp=is_string($date)?strtotime($date):false;$age=$stamp!==false?max(0.,($now-$stamp)/31557600):null;
        if($age===null)$reasons[]='unknown_collection_date';
        if($stamp!==false&&$stamp>$now+86400)$reasons[]='future_collection_date';
        if($age!==null&&$age>20)$reasons[]='stale_collection';
        if(isset($provenance['reconstructed_at'])&&(!$date||strtotime($date)<strtotime($provenance['reconstructed_at'])))$reasons[]='predates_known_reconstruction';
        $score=100-25*min(1.,$residual/$c['max_residual_m'])-15*min(1.,($uncertainty??$c['max_uncertainty'])/$c['max_uncertainty'])-10*(1-$coverage)-min(20.,($age??20)*1.2)-10*min(1.,($sensitivity??$c['max_alignment_sensitivity'])/$c['max_alignment_sensitivity']);
        if($score<$c['min_score'])$reasons[]='quality_score_below_threshold';
        unset($fit['errors']);return array_replace($result,$fit,['status'=>$reasons?'rejected':'accepted','reasons'=>$reasons,'coverage'=>$coverage,'density_m2'=>$density,'inlier_count'=>count($inliers),'outlier_count'=>count($points)-count($inliers),'residual_m'=>$residual,'uncertainty_ratio'=>$uncertainty,'alignment_sensitivity_ratio'=>$sensitivity,'source_strip_count'=>count($stripIds),'quality_score'=>round(max(0.,$score),1),'quality_note'=>'Heuristic quality score and conservative uncertainty estimate, not a calibrated probability or surveyed accuracy.']);
    }
}
