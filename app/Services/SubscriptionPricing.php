<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** AI5 inference and economic screening, entirely local PHP. Never takes a client price. */
class SubscriptionPricing
{
    private array $model;
    private array $policy;
    private array $references;
    private array $vehicles;
    private ?array $districtLabels=null;

    public function __construct()
    {
        require_once base_path('ai/php/predict.php');
        $load = fn ($path) => json_decode(file_get_contents(base_path('ai/'.$path)), true, 512, JSON_THROW_ON_ERROR);
        $this->model = $load('models/student_price_model.json');
        $this->policy = $load('sources/policy.json');
        $this->references = $load('data/route_references.json');
        $this->vehicles = $load('sources/vehicles.json');
    }

    public function profiles(): array { return $this->vehicles; }

    public function profileName(string $id): string
    {
        return match ($id) {
            'hiace_35_petrol'=>'Toyota Hiace 3.5 Petrol', 'hiace_28_diesel'=>'Toyota Hiace 2.8 Diesel',
            'coaster_27_petrol'=>'Toyota Coaster 2.7 Petrol', 'coaster_28_diesel'=>'Toyota Coaster 2.8 Diesel',
            'staria_35_petrol'=>'Hyundai Staria 3.5 Petrol', 'staria_22_diesel'=>'Hyundai Staria 2.2 Diesel',
            default=>$id,
        };
    }

    public function destinations(): array
    {
        return ['NU_MAIN_WEST_GATE'=>['جامعة نجران — الحرم الرئيسي','Najran University — main campus'],
            'NU_BUILDING_39'=>['جامعة نجران — مبنى 39','Najran University — Building 39']];
    }

    public function districts(): array
    {
        return $this->districtLabels ??= collect($this->references)->filter(fn ($r)=>($r['eligible']??false) && $r['status']==='routed')
            ->unique('district_id')->sortBy('district_ar')->mapWithKeys(fn ($r)=>[$r['district_id']=>[
                'ar'=>$r['district_ar'],
                // Districts are proper names, never translated literally.
                'en'=>$r['district_id']==='OSM-11870738392' ? 'Al Mukhayyam' : $r['district_ar'],
            ]])->all();
    }

    /** Canonical driver service districts; one option per district name. */
    public function driverDistrictOptions(): array
    {
        $options=[];$seen=[];
        foreach($this->districts() as $names){
            $key=preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}\s]/u','',str_replace(['أ','إ','آ','ى'],['ا','ا','ا','ي'],$names['ar']));
            if(isset($seen[$key]))continue;
            $seen[$key]=true;$options[$names['ar']]=$names;
        }
        return $options;
    }

    public static function message(string $ar, string $en): string
    {
        // Bilingual validation remains understandable with the existing client-side language switch.
        return $ar.' / '.$en;
    }

    public function inputs(array $input): array
    {
        if (($input['schedule_mode']??null)==='shared') {
            $shared=Validator::make($input,['shared_pickup'=>['required','date_format:H:i'],'shared_return'=>['required','date_format:H:i']])->validate();
            foreach (array_keys(is_array($input['days']??null)?$input['days']:[]) as $day) {
                if (!is_array($input['days'][$day])) continue;
                $input['days'][$day]['pickup']=$shared['shared_pickup'];
                $input['days'][$day]['return']=$shared['shared_return'];
            }
        }
        $data = Validator::make($input, [
            'district_id'=>['required',Rule::in(array_keys($this->districts()))],
            'destination_id'=>['required',Rule::in(array_keys($this->destinations()))],
            'pickup_arrangement'=>['required',Rule::in(['home','meeting_point'])],
            'distance_km'=>['nullable','numeric','gt:0','max:200'],
            'start_date'=>['required','date_format:Y-m-d','after_or_equal:today','before:2031-01-01'],
            'end_date'=>['required','date_format:Y-m-d','after_or_equal:start_date','before:2031-01-01'],
            'days'=>['required','array','min:1','max:7'],
            'days.*'=>['array'],
            'days.*.enabled'=>['nullable','boolean'],
            'days.*.pickup'=>['nullable','date_format:H:i'],
            'days.*.return'=>['nullable','date_format:H:i'],
        ])->validate();
        if (CarbonImmutable::parse($data['end_date'])->diffInDays(CarbonImmutable::parse($data['start_date']), true)>config('subscription_pricing.maximum_period_days',366)) {
            $this->fail('end_date','اختر فترة لا تتجاوز سنة.','Choose a service period of at most one year.');
        }
        $days=[];
        foreach ($data['days'] as $i=>$day) {
            if (!ctype_digit((string)$i) || (int)$i>6) $this->fail('days','اليوم غير صحيح.','Invalid weekday.');
            if (empty($day['enabled'])) continue;
            if (empty($day['pickup']) || empty($day['return']) || $day['return']<=$day['pickup']) {
                $this->fail('days','حدد وقت الذهاب والعودة لكل يوم خدمة.','Set departure and a later return for every service day.');
            }
            $days[(int)$i]=['enabled'=>true,'pickup'=>$day['pickup'],'return'=>$day['return']];
        }
        if (!$days) $this->fail('days','اختر أيام الخدمة المتفق عليها.','Select the contracted service days.');
        ksort($days); $data['days']=$days;
        if (isset($data['distance_km'])) $data['distance_km']=(float)$data['distance_km'];
        else unset($data['distance_km']);
        return $data;
    }

    public function vehicleData(array $data): array
    {
        $id=$data['pricing_profile_id']??'';
        if (!isset($this->vehicles[$id])) $this->fail('pricing_profile_id','اختر فئة المركبة والمحرك المطابقة للاستمارة.','Select the registered vehicle and engine profile.');
        $v=$this->vehicles[$id];
        if (($data['vehicle_seats']??0)<1 || $data['vehicle_seats']>$v['passenger_seats']) {
            $this->fail('vehicle_seats','عدد مقاعد الركاب يتجاوز سعة الفئة المختارة؛ لا يشمل السائق.','Passenger seats exceed this profile capacity; exclude the driver seat.');
        }
        return ['pricing_profile_id'=>$id,'model'=>$this->profileName($id),'type'=>$v['family']==='coaster'?'bus':'van','seats'=>(int)$data['vehicle_seats']];
    }

    public function quote(Driver $driver, array $input): array
    {
        return $this->calculateQuote($driver,$input,true);
    }

    /** Informational search price only; it never authorizes a booking. */
    public function estimateForSearch(Driver $driver,array $input): array
    {
        return $this->calculateQuote($driver,$input,false);
    }

    private function calculateQuote(Driver $driver,array $input,bool $checkAvailability): array
    {
        if (!config('subscription_pricing.enabled',true)) $this->fail('pricing','التسعير الآلي متوقف مؤقتًا.','AI pricing is temporarily disabled.');
        $v=$driver->vehicle;
        if (!$v || !isset($this->vehicles[$v->pricing_profile_id??''])) {
            $this->fail('pricing','لا يمكن تسعير هذه المركبة حتى يحدد السائق فئتها ومحركها من صفحة مركبتي.','The driver must configure the supported vehicle/engine profile in My Vehicle before pricing.');
        }
        if($checkAvailability)$this->availability($driver,$input['days']);
        $r=$input+['vehicle_profile_id'=>$v->pricing_profile_id,'passenger_seats'=>(int)$v->seats];
        $start=CarbonImmutable::parse($r['start_date']); $end=CarbonImmutable::parse($r['end_date']);
        $months=[];
        for ($cursor=$start->startOfMonth();$cursor<=$end;$cursor=$cursor->addMonth()) {
            $part=$r; $part['start_date']=$cursor->max($start)->toDateString();
            $part['end_date']=$cursor->endOfMonth()->min($end)->toDateString();
            try { $months[]=ai5Quote($part,$this->policy,$this->model,$this->references,$this->vehicles); }
            catch (\RuntimeException $e) {
                if ($e->getMessage()==='no_service_dates') continue;
                $this->runtimeError($e->getMessage());
            }
        }
        if (!$months) $this->runtimeError('no_service_dates');
        $minimumOutbound=(int)ceil($months[0]['calculation_context']['reference']['outbound_drive_minutes']);
        foreach ($input['days'] as $day) {
            $minutes=fn($time)=>(int)substr($time,0,2)*60+(int)substr($time,3,2);
            if ($minutes($day['return'])-$minutes($day['pickup'])<$minimumOutbound) {
                $this->fail('days','موعد العودة يسبق إمكانية الوصول: زمن الذهاب المرجعي '.$minimumOutbound.' دقيقة على الأقل. اختر وقت عودة لاحقًا.','Return is earlier than possible arrival: the reference outbound drive alone takes at least '.$minimumOutbound.' minutes. Choose a later return time.');
            }
        }
        // A multi-month agreement has ONE AI-derived base rate, the maximum monthly prediction.
        // Each calendar month keeps its actual day proration; no silent monthly repricing.
        $base=max(array_column($months,'monthly_price_halalas'));
        $key=$this->serviceKey($driver,$input);
        $locked=Subscription::where('driver_id',$driver->id)->where('pricing_service_key',$key)
            ->whereIn('status',['accepted','active','completed'])->oldest('id')->first();
        if ($locked) $base=(int)round($locked->monthly_price*100);
        $due=0; $minimum=0;
        foreach ($months as &$month) {
            $amount=ai5Prorate($base,$month['service_days'],$month['nominal_service_days']);
            $required=$month['calculation_context']['costs']['required_period_halalas'];
            $n=(int)ceil($required/max(1,$amount));
            if ($n>$v->seats) $this->fail('pricing','السعر المتوقع لا يغطي تكلفة هذا المسار ضمن سعة المركبة. اختر مركبة مناسبة أو خدمة مختلفة.','This predicted price cannot cover the route within vehicle capacity. Choose a suitable vehicle or different service.');
            $month['contract_monthly_halalas']=$base; $month['contract_period_halalas']=$amount;
            $month['contract_minimum_students']=$n;
            $minimum=max($minimum,$n); $due+=$amount;
        }
        unset($month);
        return ['monthly_price_sar'=>$base/100,'period_amount_sar'=>$due/100,'minimum_students'=>$minimum,
            'passenger_capacity'=>(int)$v->seats,'model_version'=>$locked?->pricing_snapshot['model_version']??$this->model['version'],
            'policy_version'=>$this->policy['version'],'input_snapshot'=>$r,'months'=>$months,
            'service_key'=>$key,'vehicle_fingerprint'=>$this->vehicleFingerprint($driver),
            'price_locked_from_subscription'=>$locked?->id,'calculated_at'=>now()->toIso8601String(),
            'live_publishable'=>false,'enrollment_required_before_acceptance'=>false,'driver_bears_under_enrollment_risk'=>true];
    }

    public function token(Driver $driver,array $input,array $quote): string
    {
        return Crypt::encryptString(json_encode(['driver_id'=>$driver->id,'input'=>$input,'quote'=>$quote,
            'expires_at'=>now()->addMinutes(config('subscription_pricing.quote_ttl_minutes',30))->timestamp],JSON_THROW_ON_ERROR));
    }

    public function approvedQuote(Driver $driver,array $input,string $token): array
    {
        try { $p=json_decode(Crypt::decryptString($token),true,512,JSON_THROW_ON_ERROR); }
        catch (\Throwable) { $this->fail('pricing','راجع السعر مجددًا قبل إرسال الطلب.','Review the price again before sending.'); }
        if ($p['driver_id']!==$driver->id || $p['expires_at']<now()->timestamp || $p['input']!=$input
            || $p['quote']['vehicle_fingerprint']!==$this->vehicleFingerprint($driver)) {
            $this->fail('pricing','تغيرت التفاصيل أو انتهت صلاحية عرض السعر؛ اضغط مراجعة السعر.','Details changed or the quote expired; review the price again.');
        }
        $this->availability($driver,$input['days']);
        $existing=Subscription::where('driver_id',$driver->id)->where('pricing_service_key',$p['quote']['service_key'])
            ->whereIn('status',['accepted','active','completed'])->oldest('id')->first();
        if ($existing && (int)round($existing->monthly_price*100)!==(int)round($p['quote']['monthly_price_sar']*100)) {
            $this->fail('pricing','اعتمد سعر موحد لهذه الخدمة؛ راجع السعر مجددًا.','A price has been locked for this service; review it again.');
        }
        return $p['quote'];
    }

    public function serviceKey(Driver $driver,array $input): string
    {
        unset($input['distance_km']); // Screening input, never a lever to change the group-equivalent price.
        ksort($input['days']);
        foreach ($input['days'] as &$day) ksort($day);
        unset($day); ksort($input);
        return hash('sha256',json_encode([$driver->id,$driver->vehicle->pricing_profile_id,(int)$driver->vehicle->seats,$input],JSON_THROW_ON_ERROR));
    }

    public function vehicleFingerprint(Driver $driver): string
    {
        return hash('sha256',json_encode($driver->vehicle?->getAttributes(),JSON_THROW_ON_ERROR));
    }

    public function availability(Driver $driver,array $days): void
    {
        if (!$driver->is_available) $this->fail('driver','السائق غير متاح الآن.','Driver is currently unavailable.');
        if ($driver->availabilities->isEmpty()) $this->fail('days','لم يحدد السائق مواعيد رحلاته بعد.','This driver has not set trip times yet.');
        foreach ($days as $i=>$day) {
            $slot=$driver->availabilities->firstWhere('day_of_week',(int)$i);
            if (!$slot?->is_available || !$slot->start_time || !$slot->end_time
                || $day['pickup']!==substr($slot->start_time,0,5) || $day['return']!==substr($slot->end_time,0,5)) {
                $this->fail('days','أيام الطلب أو مواعيد الذهاب والعودة لا تطابق رحلة السائق. اختر مواعيد رحلته المعروضة أو سائقًا آخر.','Requested days or departure/return times do not match the driver’s trip. Choose the displayed trip times or another driver.');
            }
        }
    }

    /** Called with driver row locked: conservative daily seat limit, including legacy subscriptions. */
    public function assertCapacity(Driver $driver,Subscription $candidate): int
    {
        $remaining=$this->availableSeats($driver,$candidate);
        if ($remaining<1) $this->fail('capacity','اكتملت المقاعد في أحد أيام الخدمة؛ لا يمكن قبول الطلب.','Seats are full on a service day; this request cannot be accepted.');
        return $remaining;
    }

    public function availableSeatsForService(Driver $driver,array $input): int
    {
        $candidate=new Subscription(['start_date'=>$input['start_date'],'end_date'=>$input['end_date']]);
        $candidate->setRelation('schedules',collect($input['days'])->map(fn($day,$i)=>new \App\Models\SubscriptionSchedule(['day_of_week'=>(int)$i,'is_enabled'=>true]))->values());
        return $this->availableSeats($driver,$candidate);
    }

    private function availableSeats(Driver $driver,Subscription $candidate): int
    {
        $remaining=(int)$driver->vehicle->seats;
        $active=Subscription::with('schedules')->where('driver_id',$driver->id)->when($candidate->id,fn($q)=>$q->whereKeyNot($candidate->id))
            ->whereIn('status',['accepted','active'])->where('start_date','<=',$candidate->end_date)
            ->where('end_date','>=',$candidate->start_date)->get();
        $candidate->loadMissing('schedules');
        $emergencies=\App\Models\DriverUnavailabilityReport::where(fn($q)=>$q->where('driver_id',$driver->id)->orWhere('backup_driver_id',$driver->id))
            ->whereBetween('unavailable_date',[$candidate->start_date->toDateString(),$candidate->end_date->toDateString()])->get();
        for ($d=CarbonImmutable::parse($candidate->start_date);$d<=$candidate->end_date;$d=$d->addDay()) {
            $day=($d->dayOfWeek); $slot=$candidate->schedules->firstWhere('day_of_week',$day);
            if (!$slot?->is_enabled) continue;
            $used=$active->filter(fn($s)=>$s->start_date<=$d && $s->end_date>=$d &&
                ($s->schedules->isEmpty() || $s->schedules->contains(fn($x)=>$x->day_of_week===$day && $x->is_enabled)))->count();
            $coverage=$emergencies->isEmpty()?0:app(EmergencyReplacement::class)->coverageSeats($driver,$candidate,$d,$emergencies);
            $remaining=min($remaining,(int)$driver->vehicle->seats-$used-$coverage);
        }
        return max(0,$remaining);
    }

    /** Exact normalized district aliases, never infer coverage from a city-wide free-text description. */
    public function servesDistrict(Driver $driver,string $districtId): bool
    {
        $ref=collect($this->references)->firstWhere('district_id',$districtId);
        if (!$ref) return false;
        $normalize=function(string $text): string {
            $text=mb_strtolower($text);
            $text=preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',$text);
            $text=str_replace(['أ','إ','آ','ى'],['ا','ا','ا','ي'],$text);
            $text=preg_replace('/\b(district|neighbourhood|neighborhood|al|ad|the)\b|(?:^|\s)حي(?:\s|$)/u',' ',$text);
            return preg_replace('/[^\p{L}\p{N}]/u','',$text);
        };
        $aliases=[$ref['district_ar'],$ref['name']??'',$ref['name_en']??'',
            $this->districts()[$districtId]['en']??''];
        $known=['OSM-11870738392'=>['Al Mukhayyam','Al Mukhayam'],
            'OSM-11871652713'=>['Ad Diyafah','Al Diyafah'],
            'OSM-4213220389'=>['Al Mishaliyah','Al Mishaliah'],
            'OSM-12944396182'=>['Al Jamiah','Al Jamia']];
        $aliases=array_filter(array_map($normalize,array_merge($aliases,$known[$districtId]??[])));
        foreach(preg_split('/[,،;؛\/|\n]+/u',$driver->service_area??'') as $area) {
            if (in_array($normalize($area),$aliases,true)) return true;
        }
        return false;
    }

    public function assertServiceMatch(Driver $driver,array $input): int
    {
        if (!$this->servesDistrict($driver,$input['district_id'])) {
            $this->fail('driver','الحي المختار خارج منطقة خدمة هذا السائق.','The selected district is outside this driver’s service area.');
        }
        if ($driver->availabilities->isEmpty()) {
            $this->fail('days','لم يحدد السائق جدول توفر يمكن مطابقته مع طلبك بعد.','This driver has not configured a schedule that can be matched to your request yet.');
        }
        $this->availability($driver,$input['days']);
        $candidate=new Subscription(['start_date'=>$input['start_date'],'end_date'=>$input['end_date'], 'dropoff_location'=>$this->destinations()[$input['destination_id']][1]??'', 'pricing_snapshot'=>['input_snapshot'=>$input]]);
        $candidate->setRelation('schedules',collect($input['days'])->map(fn($day,$i)=>new \App\Models\SubscriptionSchedule([
            'day_of_week'=>(int)$i,'pickup_time'=>$day['pickup'],'return_time'=>$day['return'],'is_enabled'=>true]))->values());
        return $this->assertCapacity($driver,$candidate);
    }

    public function validateSearchReference(array $input): void
    {
        $ref=collect($this->references)->first(fn($r)=>$r['district_id']===$input['district_id'] && $r['destination_id']===$input['destination_id']);
        if (!$ref || !($ref['eligible']??false) || $ref['status']!=='routed') $this->runtimeError('missing_verified_reference');
        if (isset($input['distance_km']) && abs($input['distance_km']-$ref['outbound_km'])>max($this->policy['distance_screen_min_km'],$ref['outbound_km']*$this->policy['distance_screen_fraction'])) $this->runtimeError('submitted_distance_needs_review');
    }

    private function runtimeError(string $code): never
    {
        [$field,$ar,$en]=match (true) {
            $code==='submitted_distance_needs_review'=>['distance_km','المسافة المدخلة بعيدة عن مرجع الحي. تحقق منها أو اتركها فارغة لاستخدام المرجع.','The entered distance differs substantially from the district reference. Check it or leave it blank to use the reference.'],
            in_array($code,['route_not_supported','missing_verified_reference'])=>['destination_id','لا يتوفر مرجع مسافة موثوق لهذا الحي والوجهة؛ لا يمكن إنشاء سعر.','No verified district/destination reference is available; pricing is unavailable.'],
            str_starts_with($code,'outside_training_domain')=>['pricing','تفاصيل هذه الخدمة خارج النطاق الذي دُرب عليه النموذج؛ لا يمكن اعتماد سعر.','This service is outside the model training domain; no price can be approved.'],
            $code==='no_service_dates'=>['days','الفترة المختارة لا تحتوي أيام الخدمة المحددة.','The selected period contains no scheduled service days.'],
            default=>['pricing','تعذر حساب السعر بهذه البيانات. راجع الفترة والجدول وفئة المركبة.','Pricing failed for these inputs. Check the dates, schedule and vehicle profile.'],
        };
        $this->fail($field,$ar,$en);
    }

    private function fail(string $field,string $ar,string $en): never
    {
        throw ValidationException::withMessages([$field=>self::message($ar,$en)]);
    }
}
