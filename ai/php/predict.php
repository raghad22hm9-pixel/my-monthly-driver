<?php
declare(strict_types=1);
// Callable backend library. Direct execution is CLI only, never an HTTP price endpoint.
function ai5Money(float $v): int { return (int)round($v*100,0,PHP_ROUND_HALF_UP); }
function ai5Prorate(int $value,int $days,int $total): int {
    $n=$value*$days;return intdiv($n,$total)+(int)(2*($n%$total)>=$total);
}
function ai5Calendar(array $r): array {
    $tz=new DateTimeZone('Asia/Riyadh');$dates=[];
    foreach (['start_date','end_date'] as $key) {
        if (!is_string($r[$key]??null)) throw new RuntimeException('invalid_dates');
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$r[$key],$tz);
        if (!$d||$d->format('Y-m-d')!==$r[$key]) throw new RuntimeException('invalid_dates');$dates[]=$d;
    }
    [$start,$end]=$dates;
    if ($start>$end||$start->format('Y-m')!==$end->format('Y-m')||(int)$start->format('Y')<2026||(int)$start->format('Y')>2030) throw new RuntimeException('one_month_in_2026_2030_required');
    if (!is_array($r['days']??null)||!$r['days']) throw new RuntimeException('weekly_schedule_required');
    $active=[];
    foreach ($r['days'] as $key=>$slot) {
        if (!in_array((string)$key,array_map('strval',range(0,6)),true)||!is_array($slot)) throw new RuntimeException('invalid_weekday');
        if (array_key_exists('enabled',$slot)&&!is_bool($slot['enabled'])) throw new RuntimeException('invalid_checkbox');
        if (!($slot['enabled']??true)) continue;
        foreach (['pickup','return'] as $k) if (!is_string($slot[$k]??null)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$slot[$k])) throw new RuntimeException('invalid_time');
        if ($slot['pickup']>=$slot['return']) throw new RuntimeException('return_before_pickup');$active[(string)$key]=$slot;
    }
    if (!$active) throw new RuntimeException('no_service_days');
    $full=[];$service=[];
    for ($d=$start->modify('first day of this month');$d<=$start->modify('last day of this month');$d=$d->modify('+1 day')) {
        if (!isset($active[$d->format('w')])) continue;$iso=$d->format('Y-m-d');$full[]=$iso;
        if ($d>=$start&&$d<=$end) $service[]=$iso;
    }
    $excluded=array_key_exists('excluded_dates',$r)?$r['excluded_dates']:[];
    if (!is_array($excluded)||!array_is_list($excluded)) throw new RuntimeException('invalid_excluded_dates');
    foreach ($excluded as $v) if (!is_string($v)||!in_array($v,$service,true)) throw new RuntimeException('invalid_excluded_dates');
    if (count(array_unique($excluded))!==count($excluded)) throw new RuntimeException('invalid_excluded_dates');
    $service=array_values(array_diff($service,$excluded));if (!$service) throw new RuntimeException('no_service_dates');
    $peak=0;foreach ($active as $slot) foreach (['pickup','return'] as $k) {
        $h=(int)substr($slot[$k],0,2);if (($h>=6&&$h<9)||($h>=13&&$h<17)) $peak++;
    }
    return ['service_dates'=>$service,'service_days'=>count($service),'nominal_days'=>count($full),'weekdays'=>count($active),'peak_fraction'=>$peak/(2*count($active))];
}
function ai5Context(array $r,array $p,array $refs,array $vehicles): array {
    $allowed=['district_id','destination_id','vehicle_profile_id','passenger_seats','pickup_arrangement','start_date','end_date','days','excluded_dates','distance_km'];
    if (array_diff(array_keys($r),$allowed)) throw new RuntimeException('unknown_input_fields');
    if (!isset($vehicles[$r['vehicle_profile_id']??''])) throw new RuntimeException('unsupported_vehicle_profile');
    $v=$vehicles[$r['vehicle_profile_id']];$seats=$r['passenger_seats']??null;
    if (!is_int($seats)||$seats<1||$seats>$v['passenger_seats']) throw new RuntimeException('invalid_passenger_seats');
    $matches=array_values(array_filter($refs,fn($x)=>$x['district_id']===($r['district_id']??null)&&$x['destination_id']===($r['destination_id']??null)));
    if (count($matches)!==1) throw new RuntimeException('route_not_supported');$ref=$matches[0];
    if ($ref['status']!=='routed'||!($ref['eligible']??false)) throw new RuntimeException('missing_verified_reference');
    if (!in_array($r['pickup_arrangement']??null,['home','meeting_point'],true)) throw new RuntimeException('invalid_pickup_arrangement');
    $check=['status'=>'reference_only'];
    if (array_key_exists('distance_km',$r)) {
        $x=$r['distance_km'];if ((!is_float($x)&&!is_int($x))||!is_finite((float)$x)||$x<=0||$x>200) throw new RuntimeException('invalid_submitted_distance');
        $tol=max($p['distance_screen_min_km'],$ref['outbound_km']*$p['distance_screen_fraction']);
        if (abs($x-$ref['outbound_km'])>$tol) throw new RuntimeException('submitted_distance_needs_review');
        $check=['status'=>'plausible_not_home_route_verified','submitted_km'=>$x,'tolerance_km'=>$tol];
    }
    $cal=ai5Calendar($r);$home=$r['pickup_arrangement']==='home';
    $km=($ref['outbound_km']+$ref['return_km'])*(1+$p['additional_operating_distance_fraction']);
    $drive=($ref['outbound_drive_minutes']+$ref['return_drive_minutes'])*(1+$p['additional_operating_distance_fraction']);
    $minutes=$drive+($home?$p['home_pickup_minutes_daily']:$p['meeting_pickup_minutes_daily']);
    $fuelPrice=$p['fuel_prices_sar_litre'][$v['fuel']];$fuelPerKm=$v['estimated_litres_per_100km']/100*$fuelPrice*$p['fuel_operating_multiplier'];
    $fuel=ai5Money($km*$cal['nominal_days']*$fuelPerKm);
    $maintenance=ai5Money($km*$cal['nominal_days']*$v['maintenance_sar_km']);
    $allocation=ai5Money($v['allocated_vehicle_sar_month']*$cal['weekdays']/5);
    $labour=ai5Money($minutes/60*$cal['nominal_days']*$p['driver_sar_hour']);
    $operating=$fuel+$maintenance+$allocation+$labour;
    $reserve=(int)round($operating*$p['reserve_fraction'],0,PHP_ROUND_HALF_UP);$profit=(int)round($operating*$p['profit_fraction_of_operating_cost'],0,PHP_ROUND_HALF_UP);
    $required=$operating+$reserve+$profit;
    $features=['log_outbound_km'=>log($ref['outbound_km']),'log_drive_minutes'=>log($ref['outbound_drive_minutes']+$ref['return_drive_minutes']),
        'log_weekdays'=>log($cal['weekdays']),'peak_fraction'=>$cal['peak_fraction'],'home_pickup'=>(float)$home,
        'latitude'=>$ref['latitude'],'longitude'=>$ref['longitude'],'building39'=>(float)($ref['destination_id']==='NU_BUILDING_39'),
        'log_fuel_per_km'=>log($fuelPerKm),'log_required_per_seat'=>log($required/100/$seats),'log_passenger_capacity'=>log($seats),
        'coaster'=>(float)($v['family']==='coaster'),'staria'=>(float)($v['family']==='staria')];
    return ['features'=>$features,'reference'=>$ref,'vehicle'=>$v,'calendar'=>$cal,'distance_validation'=>$check,
        'costs'=>['fuel_halalas'=>$fuel,'maintenance_halalas'=>$maintenance,'vehicle_allocation_halalas'=>$allocation,
            'driver_compensation_halalas'=>$labour,'operating_halalas'=>$operating,'reserve_halalas'=>$reserve,'profit_halalas'=>$profit,
            'required_monthly_halalas'=>$required,'required_period_halalas'=>ai5Prorate($required,$cal['service_days'],$cal['nominal_days'])],
        'assumptions'=>['fuel_price_sar_litre'=>$fuelPrice,'estimated_litres_per_100km'=>$v['estimated_litres_per_100km'],
            'consumption_officially_verified'=>false,'estimated_daily_operating_km'=>$km,'estimated_daily_work_minutes'=>$minutes,
            'measured_backbone_daily_km'=>$ref['outbound_km']+$ref['return_km'],'cost_policy_version'=>$p['version']]];
}
function ai5RawPredict(array $features,array $model): float {
    if (array_keys($features)!==$model['features']) throw new RuntimeException('model_contract_mismatch');$xs=array_values($features);
    foreach ($model['features'] as $i=>$k) {
        [$lo,$hi]=$model['training_ranges'][$k];$x=$xs[$i];
        if (!is_finite((float)$x)||$x<$lo-1e-10||$x>$hi+1e-10) throw new RuntimeException('outside_training_domain:'.$k);
    }
    if ($model['kind']==='log_linear') {$value=$model['intercept'];foreach ($xs as $i=>$x) $value+=$x*$model['coefficients'][$i];}
    else {
        $values=[];
        foreach ($model['trees'] as $tree) {
            $node=0;
            while ($tree['left'][$node]!==-1) {
                $x=unpack('f',pack('f',$xs[$tree['feature'][$node]]))[1];
                $node=$x<=$tree['threshold'][$node]?$tree['left'][$node]:$tree['right'][$node];
            }
            $values[]=$tree['value'][$node];
        }
        $value=array_sum($values)/count($values);
    }
    $result=exp($value);if (!is_finite($result)||$result<=0) throw new RuntimeException('invalid_prediction');return $result;
}
function ai5Quote(array $r,array $p,array $model,array $refs,array $vehicles): array {
    $c=ai5Context($r,$p,$refs,$vehicles);$raw=ai5RawPredict($c['features'],$model);$step=$p['rounding_step_sar'];
    $monthly=max(1,(int)round($raw/$step,0,PHP_ROUND_HALF_UP))*$step*100;$cal=$c['calendar'];$due=ai5Prorate($monthly,$cal['service_days'],$cal['nominal_days']);
    $required=$c['costs']['required_period_halalas'];$minimum=intdiv($required+$due-1,$due);$feasible=$minimum<=$r['passenger_seats'];
    return ['decision'=>$feasible?'feasible_estimate':'not_feasible_at_predicted_price','raw_monthly_price_sar'=>$raw,
        'monthly_price_halalas'=>$monthly,'monthly_price_sar'=>$monthly/100,'period_amount_halalas'=>$due,'period_amount_sar'=>$due/100,
        'minimum_students'=>$minimum,'passenger_capacity'=>$r['passenger_seats'],'can_publish_experimental'=>$feasible,
        'live_publishable'=>false,'actual_enrollment_verified'=>false,'enrollment_required_before_acceptance'=>false,
        'driver_bears_under_enrollment_risk'=>true,'currency'=>'SAR','model_version'=>$model['version'],'policy_version'=>$p['version'],
        'service_days'=>$cal['service_days'],'nominal_service_days'=>$cal['nominal_days'],'calculation_context'=>$c,
        'input_snapshot'=>$r,'policy_snapshot'=>$p,'calculated_at'=>gmdate('c')];
}
if (realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    if (PHP_SAPI!=='cli') { http_response_code(404);exit; }
    $root=dirname(__DIR__);$load=fn($f)=>json_decode(file_get_contents($root.'/'.$f),true,512,JSON_THROW_ON_ERROR);
    $model=$load('models/student_price_model.json');$policy=$load('sources/policy.json');$refs=$load('data/route_references.json');$vehicles=$load('sources/vehicles.json');
    $stream=isset($argv[1])?fopen($argv[1],'rb'):STDIN;
    while (($line=fgets($stream))!==false) {
        if (!trim($line)) continue;
        try {$x=json_decode($line,true,512,JSON_THROW_ON_ERROR);$out=ai5Quote($x['request']??$x,$x['policy']??$policy,$model,$refs,$vehicles);}
        catch (Throwable $e) {$out=['error'=>$e->getMessage()];}
        echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
    }
}
