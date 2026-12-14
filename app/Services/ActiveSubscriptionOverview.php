<?php
namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ActiveSubscriptionOverview
{
    public function build(Collection $subscriptions,?string $month=null): array
    {
        $months=[];
        foreach($subscriptions as $sub){
            for($date=CarbonImmutable::parse($sub->start_date)->startOfMonth();$date<=$sub->end_date;$date=$date->addMonth())$months[$date->format('Y-m')]=$date;
        }
        $month??=$subscriptions->max('start_date')?->format('Y-m')??today()->format('Y-m');
        $start=CarbonImmutable::parse($month.'-01');$end=$start->endOfMonth();
        $months[$month]=$start;krsort($months);
        $selected=$subscriptions->filter(fn($sub)=>$sub->start_date<=$end && $sub->end_date>=$start)->values();
        $dates=[];
        foreach($selected as $sub){
            $days=$sub->schedules->where('is_enabled',true)->pluck('day_of_week')->all();
            for($date=$start->max(CarbonImmutable::parse($sub->start_date));$date<=$end->min(CarbonImmutable::parse($sub->end_date));$date=$date->addDay()){
                if(in_array($date->dayOfWeek,$days))$dates[$date->toDateString()]=true;
            }
        }
        $groups=$selected->groupBy(fn($sub)=>json_encode([$sub->start_date->toDateString(),$sub->end_date->toDateString(),$sub->monthly_price,$sub->pickup_location,$sub->dropoff_location,
            $sub->schedules->where('is_enabled',true)->sortBy('day_of_week')->map(fn($slot)=>[$slot->day_of_week,substr($slot->pickup_time,0,5),substr($slot->return_time,0,5)])->values()->all()]));
        return ['month'=>$month,'months'=>$months,'subscriptions'=>$selected,'groups'=>$groups,
            'count'=>$selected->count(),'students'=>$selected->unique('student_id')->count(),'monthly_value'=>$selected->sum('monthly_price'),
            'pending'=>$selected->filter(fn($sub)=>$sub->payment?->status!=='paid')->count(),'service_days'=>count($dates)];
    }
}
