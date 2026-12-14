<?php
namespace App\Services;

use App\Models\{Driver,Subscription};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DriverSchedule
{
    public function validate(array $input): array
    {
        $data=Validator::make($input,[
            'schedule_mode'=>['nullable','in:shared,per_day'],
            'days'=>['required','array','max:7'],'days.*'=>['array'],'days.*.enabled'=>['nullable','boolean'],
            'shared_departure'=>['required_if:schedule_mode,shared','nullable','date_format:H:i'],
            'shared_return'=>['required_if:schedule_mode,shared','nullable','date_format:H:i'],
        ],[
            'date_format'=>SubscriptionPricing::message('أدخل تاريخًا أو وقتًا صحيحًا في الحقل المحدد.','Enter a valid date or time in the highlighted field.'),
            'days.required'=>SubscriptionPricing::message('اختر يوم خدمة واحدًا على الأقل.','Select at least one service day.'),
            'shared_departure.required_if'=>SubscriptionPricing::message('حدد موعد الذهاب.','Set the departure time.'),
            'shared_return.required_if'=>SubscriptionPricing::message('حدد موعد العودة.','Set the return time.'),
        ])->validate();
        $rules=[];$days=[];
        foreach($data['days'] as $i=>$row){
            if(!ctype_digit((string)$i)||(int)$i>6) throw ValidationException::withMessages(['days'=>SubscriptionPricing::message('اليوم غير صحيح.','Invalid weekday.')]);
            if(empty($row['enabled'])) continue;
            if(($data['schedule_mode']??'per_day')==='shared'){
                $row['start']=$data['shared_departure'];$row['end']=$data['shared_return'];
            }else $row=$input['days'][$i];
            $days[$i]=$row;
            $rules["days.$i.start"]=['required','date_format:H:i'];
            $rules["days.$i.end"]=['required','date_format:H:i',"after:days.$i.start"];
        }
        if(!$days) throw ValidationException::withMessages(['days'=>SubscriptionPricing::message('اختر يوم خدمة واحدًا على الأقل.','Select at least one service day.')]);
        Validator::make(['days'=>$days],$rules,[
            'required'=>SubscriptionPricing::message('حدد موعد الذهاب والعودة لكل يوم مختار.','Set departure and return times for every selected day.'),
            'date_format'=>SubscriptionPricing::message('أدخل وقتًا صحيحًا.','Enter a valid time.'),
            'after'=>SubscriptionPricing::message('موعد العودة يجب أن يكون بعد الذهاب.','Return time must be after departure.'),
        ])->validate();
        $data['days']=$days;
        return $data;
    }

    public function protectAgreements(Driver $driver,array $data): void
    {
        app(EmergencyReplacement::class)->protectCoverageTimes($driver,$data);
        $agreements=$driver->subscriptions()->with('schedules')->whereIn('status',['accepted','active'])->whereDate('end_date','>=',today())->get();
        foreach($agreements as $sub){
            foreach($sub->schedules->where('is_enabled',true) as $slot){
                $row=$data['days'][$slot->day_of_week]??null;
                $departure=substr($slot->pickup_time,0,5);
                $return=substr($slot->return_time,0,5);
                if ($row && $row['start']===$departure && $row['end']===$return) continue;
                throw ValidationException::withMessages(['days'=>SubscriptionPricing::message(
                    'التعديل لا يغطي المواعيد المتفق عليها لاشتراك شهر '.$sub->start_date->copy()->locale('ar')->translatedFormat('F').'. احتفظ بالمواعيد المتفق عليها.',
                    'The change excludes agreed times for the '.$sub->start_date->format('F').' subscription. Keep the agreed schedule.')]);
            }
        }
    }

    public function countDays($start,$end,array $weekdays): int
    {
        $start=CarbonImmutable::parse($start);$end=CarbonImmutable::parse($end);
        if($end<$start) return 0;
        $days=(int)$start->diffInDays($end)+1;$count=intdiv($days,7)*count(array_unique($weekdays));
        for($offset=0;$offset<$days%7;$offset++){
            if(in_array($start->addDays(intdiv($days,7)*7+$offset)->dayOfWeek,$weekdays,true))$count++;
        }
        return $count;
    }

    public function subscriptionDays(Subscription $sub): int
    {
        return $this->countDays($sub->start_date,$sub->end_date,$sub->schedules->where('is_enabled',true)->pluck('day_of_week')->map(fn($v)=>(int)$v)->unique()->values()->all());
    }
}
