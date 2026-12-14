<?php
namespace Database\Seeders;

use App\Models\{Driver,Notification,Payment,Student,Subscription,SubscriptionSchedule,User};
use App\Services\SubscriptionPricing;
use App\Support\DemoFleetDocuments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Hash,Storage};

/** Explicit local-only demo setup. Never called by the default database seeder. */
class DemoStudentFleetSeeder extends Seeder
{
    public const UPGRADES=[
        'driver145@ms.com'=>['staria_22_diesel','hiace_28_diesel'],
        'driver156@ms.com'=>['hiace_28_diesel','coaster_28_diesel'],
        'driver158@ms.com'=>['staria_22_diesel','coaster_28_diesel'],
        'driver212@ms.com'=>['staria_22_diesel','hiace_28_diesel'],
        'driver269@ms.com'=>['staria_22_diesel','hiace_28_diesel'],
    ];

    public function run(): void { $this->populate(); }

    public function populate(?string $month=null,bool $approvedUpgrades=false,?array $driverIds=null): array
    {
        if(!app()->environment(['local','testing']) || DB::connection()->getDriverName()!=='mysql') throw new \RuntimeException('Demo students require local/test MySQL.');
        if($month!==null && !preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/',$month)) throw new \InvalidArgumentException('Use YYYY-MM.');
        $start=$month?CarbonImmutable::parse($month.'-01'):CarbonImmutable::now()->addMonthNoOverflow()->startOfMonth();
        if($start->endOfMonth()->isPast()) throw new \InvalidArgumentException('Choose a current or future demo month.');
        $periodStart=$start->max(CarbonImmutable::today());$end=$start->endOfMonth();
        $pricing=app(SubscriptionPricing::class);$districts=AllDistrictDriverFleetSeeder::districts();
        $hash=Hash::make('12345678');$report=['month'=>$start->format('Y-m'),'students_created'=>0,'subscriptions_created'=>0,'payments_created'=>0,'upgrades'=>[],'drivers'=>[],'accounts'=>[]];
        $lock=DB::selectOne('SELECT GET_LOCK(?,0) AS acquired',['mmd_demo_student_fleet']);
        if((int)$lock->acquired!==1) throw new \RuntimeException('A demo student setup is already running.');
        try{
            DB::transaction(function() use($driverIds,$pricing,$districts,$approvedUpgrades,$periodStart,$end,$start,$hash,&$report){
                $drivers=Driver::with(['user','vehicle','availabilities'])->when($driverIds,fn($q)=>$q->whereIn('id',$driverIds))->orderBy('id')->lockForUpdate()->get();
                $next=1;
                foreach(User::where('email','like','student%@ms.com')->pluck('email') as $email) if(preg_match('/^student(\d+)@ms\.com$/',$email,$m))$next=max($next,(int)$m[1]+1);
                foreach($drivers as $driver){
                    if($approvedUpgrades && isset(self::UPGRADES[$driver->user->email])) $this->upgrade($driver,$pricing,$report);
                    if($driver->verification_status!=='approved' || !$driver->is_available || $driver->user->status!=='active') throw new \RuntimeException('Driver '.$driver->id.' is not ready.');
                    $district=collect($districts)->first(fn($d)=>$pricing->servesDistrict($driver,$d['id']));
                    if(!$district) throw new \RuntimeException('No canonical district for driver '.$driver->id);
                    $days=$driver->availabilities->filter(fn($s)=>$s->is_available&&$s->start_time&&$s->end_time)->mapWithKeys(fn($s)=>[
                        $s->day_of_week=>['enabled'=>true,'pickup'=>substr($s->start_time,0,5),'return'=>substr($s->end_time,0,5)]])->all();
                    $input=$pricing->inputs(['district_id'=>$district['id'],'destination_id'=>'NU_MAIN_WEST_GATE','pickup_arrangement'=>'home',
                        'start_date'=>$periodStart->toDateString(),'end_date'=>$end->toDateString(),'days'=>$days]);
                    $pricing->validateSearchReference($input);$quote=$pricing->quote($driver,$input);$pricing->assertServiceMatch($driver,$input);
                    $minimum=$quote['minimum_students'];
                    for($seat=1;$seat<=$minimum;$seat++){
                        $reference='DEMO-SUB-D'.$driver->id.'-'.$start->format('Ym').'-'.$seat;
                        $sub=Subscription::where('reference',$reference)->first();
                        if($sub && ($sub->driver_id!==$driver->id || $sub->status!=='active' || $sub->pricing_service_key!==$quote['service_key'])) {
                            throw new \RuntimeException('An existing demo agreement was modified; do not overwrite it.');
                        }
                        if(!$sub){
                            $candidate=new Subscription(['start_date'=>$input['start_date'],'end_date'=>$input['end_date']]);
                            $candidate->setRelation('schedules',collect($days)->map(fn($d,$i)=>new SubscriptionSchedule(['day_of_week'=>(int)$i,'is_enabled'=>true,'pickup_time'=>$d['pickup'],'return_time'=>$d['return']]))->values());
                            $pricing->assertCapacity($driver,$candidate);
                            $key='DEMO-D'.$driver->id.'-S'.$seat;
                            $student=Student::with('user')->where('university_id',$key)->first();
                            if(!$student){
                                while(User::where('email','student'.$next.'@ms.com')->orWhere('phone','+966000'.str_pad((string)$next,6,'0',STR_PAD_LEFT))->exists())$next++;
                                $user=User::create(['name'=>\App\Support\DemoAccountRefresh::studentName($next),'email'=>'student'.$next.'@ms.com',
                                    'phone'=>'+966000'.str_pad((string)$next,6,'0',STR_PAD_LEFT),'password'=>$hash,'role'=>'student','status'=>'active','location'=>$district['name']]);
                                $student=$user->student()->create(['university_id'=>$key]);$next++;$report['students_created']++;
                            }
                            if($student->user->role!=='student' || $student->user->location!==$district['name']) throw new \RuntimeException('An existing demo student was modified; do not overwrite it.');
                            $sub=$student->subscriptions()->create(['driver_id'=>$driver->id,'reference'=>$reference,'start_date'=>$input['start_date'],'end_date'=>$input['end_date'],
                                'pickup_location'=>$district['name'],'dropoff_location'=>$pricing->destinations()['NU_MAIN_WEST_GATE'][0],
                                'distance_km'=>$quote['months'][0]['calculation_context']['reference']['outbound_km'],'monthly_price'=>$quote['monthly_price_sar'],
                                'period_amount'=>$quote['period_amount_sar'],'pricing_snapshot'=>$quote,'pricing_service_key'=>$quote['service_key'],'priced_at'=>now(),
                                'status'=>'active','payment_method'=>'bank_transfer','responded_at'=>now()]);
                            foreach($days as $day=>$times)$sub->schedules()->create(['day_of_week'=>$day,'pickup_time'=>$times['pickup'],'return_time'=>$times['return'],'is_enabled'=>true]);
                            Notification::create(['user_id'=>$student->user_id,'title'=>'تم تفعيل اشتراكك التجريبي','body'=>'اشتراك تجريبي مع '.$driver->user->name.' في '.$district['name'].'. الدفع لم يتم بعد.']);
                            $report['subscriptions_created']++;
                        }
                        if(!$sub->payment()->exists()){
                            Payment::create(['subscription_id'=>$sub->id,'amount'=>$sub->period_amount??$sub->monthly_price,'method'=>'bank_transfer','status'=>'pending','reference'=>'DEMO-PAY-'.$sub->id]);
                            $report['payments_created']++;
                        }
                        $sub->loadMissing('student.user');
                        $report['accounts'][]=['email'=>$sub->student->user->email,'district'=>$district['name'],'driver_email'=>$driver->user->email,
                            'student_id'=>$sub->student_id,'subscription_id'=>$sub->id,'reference'=>$sub->reference,'monthly_price'=>$sub->monthly_price,'period_amount'=>$sub->period_amount];
                    }
                    $report['drivers'][]=['driver_id'=>$driver->id,'email'=>$driver->user->email,'district'=>$district['name'],'district_id'=>$district['id'],
                        'capacity'=>$driver->vehicle->seats,'minimum_students'=>$minimum,'sample_subscribers'=>$minimum,'monthly_price'=>$quote['monthly_price_sar'],'days'=>$days];
                    $this->command?->line('Driver '.$driver->id.': '.$minimum.' sample subscriptions / '.$driver->vehicle->seats.' seats');
                }
            });
        }finally{DB::select('SELECT RELEASE_LOCK(?)',['mmd_demo_student_fleet']);}
        $report['district_count']=count(array_unique(array_column($report['drivers'],'district')));
        $json=json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        Storage::disk('local')->put('demo-student-fleet.json',$json);
        Storage::disk('local')->put('demo-student-fleet-runs/'.now()->format('Ymd-His').'-'.\Illuminate\Support\Str::random(6).'.json',$json);
        $csv=fopen('php://temp','r+');fwrite($csv,"\xEF\xBB\xBF");fputcsv($csv,['email','district','driver_email','student_id','subscription_id','reference','monthly_price','period_amount']);
        foreach($report['accounts'] as $account) fputcsv($csv,array_values($account));rewind($csv);Storage::disk('local')->put('demo-students.csv',stream_get_contents($csv));fclose($csv);
        return $report;
    }

    private function upgrade(Driver $driver,SubscriptionPricing $pricing,array &$report): void
    {
        [$old,$new]=self::UPGRADES[$driver->user->email];
        if($driver->vehicle?->pricing_profile_id===$new)return;
        $sampleIdentity=str_starts_with($driver->user->name,'Demo Driver ') || str_starts_with($driver->id_document_path??'','district-demo-fleet/');
        if(!$sampleIdentity || $driver->vehicle?->pricing_profile_id!==$old) throw new \RuntimeException('Do not replace a manually changed vehicle.');
        if($driver->subscriptions()->whereIn('status',['pending','accepted','active'])->whereDate('end_date','>=',today())->exists()) throw new \RuntimeException('Driver '.$driver->id.' already has outstanding commitments.');
        $before=$driver->vehicle->getAttributes();$profile=$pricing->profiles()[$new];
        $path='demo-student-fleet/driver-'.$driver->id.'/registration-'.$new.'.pdf';
        Storage::disk('local')->put($path,DemoFleetDocuments::pdf('Updated sample vehicle registration',[
            'Demo account: '.$driver->user->email,'Vehicle: '.$pricing->profileName($new),'Passenger seats: '.$profile['passenger_seats'],'Plate: '.$driver->vehicle->plate_number]));
        $driver->vehicle->update($pricing->vehicleData(['pricing_profile_id'=>$new,'vehicle_seats'=>$profile['passenger_seats']])+['registration_path'=>$path]);
        $report['upgrades'][]=['driver_id'=>$driver->id,'email'=>$driver->user->email,'before'=>$before,'after'=>$driver->vehicle->fresh()->getAttributes()];
    }
}
