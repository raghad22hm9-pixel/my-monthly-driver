<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use App\Services\SubscriptionPricing;
use App\Support\DemoFleetDocuments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Completes missing district/family pairs without replacing existing drivers or contracts. */
class AllDistrictDriverFleetSeeder extends Seeder
{
    public static function districts(): array
    {
        $groups=[];
        foreach(app(SubscriptionPricing::class)->districts() as $id=>$names){
            $key=preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}\s]/u','',str_replace(['أ','إ','آ','ى'],['ا','ا','ا','ي'],$names['ar']));
            if(!isset($groups[$key]))$groups[$key]=['id'=>$id,'name'=>$names['ar'],'reference_ids'=>[]];
            $groups[$key]['reference_ids'][]=$id;
        }
        return array_values($groups);
    }

    public function run(): void
    {
        if(!app()->environment(['local','testing']))throw new \RuntimeException('Local/test demo data only.');
        $pricing=app(SubscriptionPricing::class);$groups=self::districts();$profiles=$pricing->profiles();$disk=Storage::disk('local');
        $families=['hiace'=>'hiace_28_diesel','coaster'=>'coaster_28_diesel','staria'=>'staria_22_diesel'];
        $normalized=[];$unresolved=[];$created=[];$coverage=[];
        $portrait=DemoFleetDocuments::illustration();$vehicleImage=DemoFleetDocuments::illustration(true);
        DB::transaction(function()use($pricing,$groups,$profiles,$disk,$families,$portrait,$vehicleImage,&$normalized,&$unresolved,&$created,&$coverage){
            $existing=Driver::with(['user','vehicle','availabilities'])->orderBy('id')->get();
            foreach($existing as $driver){
                $matches=array_values(array_filter($groups,fn($g)=>$pricing->servesDistrict($driver,$g['id'])));
                if(!$matches){$unresolved[]=['driver_id'=>$driver->id,'service_area'=>$driver->service_area,'location'=>$driver->user->location];continue;}
                $canonical=implode('، ',array_column($matches,'name'));
                $before=['service_area'=>$driver->service_area,'location'=>$driver->user->location];
                if($driver->service_area!==$canonical)$driver->update(['service_area'=>$canonical]);
                // One confirmed service district gives the requested district display; no home coordinates are inferred.
                if(count($matches)===1&&$driver->user->location!==$matches[0]['name'])$driver->user->update(['location'=>$matches[0]['name']]);
                if($before['service_area']!==$driver->service_area||$before['location']!==$driver->user->location)$normalized[]=['driver_id'=>$driver->id,'before'=>$before,'after'=>['service_area'=>$driver->service_area,'location'=>$driver->user->location]];
            }
            $number=1;
            foreach(User::where('email','like','driver%@ms.com')->pluck('email') as $email)if(preg_match('/^driver(\d+)@ms\.com$/',$email,$m))$number=max($number,(int)$m[1]+1);
            foreach($groups as $group){
                foreach($families as $family=>$profileId){
                    $covered=$existing->first(fn($d)=>$d->user->status==='active'&&$d->verification_status==='approved'&&isset($profiles[$d->vehicle?->pricing_profile_id??''])
                        &&$profiles[$d->vehicle->pricing_profile_id]['family']===$family&&$pricing->servesDistrict($d,$group['id']));
                    if(!$covered){
                        while(User::where('email','driver'.$number.'@ms.com')->exists()||User::where('phone','+9660001'.str_pad((string)$number,5,'0',STR_PAD_LEFT))->exists())$number++;
                        $email='driver'.$number.'@ms.com';$profile=$profiles[$profileId];
                        $user=User::create(['name'=>\App\Support\DemoAccountRefresh::driverName($number),'email'=>$email,'phone'=>'+9660001'.str_pad((string)$number,5,'0',STR_PAD_LEFT),
                            'password'=>'12345678','role'=>'driver','status'=>'active','location'=>$group['name']]);$number++;
                        $covered=$user->driver()->create(['service_area'=>$group['name'],'availability'=>'morning_afternoon','is_available'=>true,
                            'verification_status'=>'approved','verified_at'=>now(),'verification_note'=>'DEMO ONLY: generated sample documents, not official verification.',
                            'service_description'=>'Demo university transport.']);
                        $prefix='district-demo-fleet/driver-'.$covered->id;$plate='DEMO-'.str_pad((string)$covered->id,5,'0',STR_PAD_LEFT);
                        $base=['Demo account: '.$email,'Sample driver reference: DEMO-DRV-'.$covered->id];
                        $disk->put($prefix.'/identity.pdf',DemoFleetDocuments::pdf('Sample driver identity',$base));
                        $disk->put($prefix.'/licence.pdf',DemoFleetDocuments::pdf('Sample driving licence',$base));
                        $disk->put($prefix.'/registration.pdf',DemoFleetDocuments::pdf('Sample vehicle registration',array_merge($base,['Vehicle: '.$pricing->profileName($profileId),'Sample plate: '.$plate,'Passenger seats: '.$profile['passenger_seats']])));
                        $disk->put($prefix.'/driver.png',$portrait);$disk->put($prefix.'/vehicle.png',$vehicleImage);
                        $covered->update(['id_document_path'=>$prefix.'/identity.pdf','driving_license_path'=>$prefix.'/licence.pdf','driver_photo_path'=>$prefix.'/driver.png']);
                        $covered->vehicle()->create(['pricing_profile_id'=>$profileId,'type'=>$family==='coaster'?'bus':'van','model'=>$pricing->profileName($profileId),
                            'year'=>2026,'plate_number'=>$plate,'color'=>'White','seats'=>$profile['passenger_seats'],'photo_path'=>$prefix.'/vehicle.png','registration_path'=>$prefix.'/registration.pdf']);
                        foreach(range(0,6) as $day)$covered->availabilities()->create(['day_of_week'=>$day,'is_available'=>$day<5,'start_time'=>$day<5?'06:00':null,'end_time'=>$day<5?'18:00':null]);
                        $covered=$covered->fresh(['user','vehicle','availabilities']);$existing->push($covered);$created[]=$covered->id;
                    }
                    $month=now()->addMonthNoOverflow()->startOfMonth();
                    $input=['district_id'=>$group['id'],'destination_id'=>'NU_MAIN_WEST_GATE','pickup_arrangement'=>'home','start_date'=>$month->toDateString(),
                        'end_date'=>$month->copy()->endOfMonth()->toDateString(),'days'=>array_fill(0,5,['enabled'=>true,'pickup'=>'07:00','return'=>'14:00'])];
                    try{$q=$pricing->estimateForSearch($covered,$input);$price=$q['monthly_price_sar'];$priceStatus='available';}
                    catch(\Illuminate\Validation\ValidationException){$price=null;$priceStatus='unavailable_for_sample_service';}
                    $coverage[]=['district'=>$group['name'],'district_id'=>$group['id'],'reference_ids'=>$group['reference_ids'],'family'=>$family,'driver_id'=>$covered->id,
                        'email'=>$covered->user->email,'vehicle'=>$covered->vehicle->model,'sample_price'=>$price,'price_status'=>$priceStatus];
                }
            }
        });
        $report=['district_names'=>count($groups),'district_reference_points'=>array_sum(array_map(fn($g)=>count($g['reference_ids']),$groups)),
            'drivers_created'=>count($created),'total_drivers'=>Driver::count(),'normalized'=>$normalized,'unresolved'=>$unresolved,'coverage'=>$coverage];
        $disk->put('district-driver-coverage.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        $text="<div dir=\"rtl\" lang=\"ar\">\n\n# سائقو الأحياء\n\nكلمة مرور الحسابات التجريبية الجديدة: <bdi dir=\"ltr\">12345678</bdi>. الحسابات والمستندات الجديدة للتجربة المحلية.\n\n| الحي | نوع المركبة | الحساب | المركبة |\n| --- | --- | --- | --- |\n";
        foreach($coverage as $row)$text.='| '.$row['district'].' | '.['hiace'=>'هايس','coaster'=>'كوستر','staria'=>'ستاريا'][$row['family']].' | <bdi dir="ltr">'.$row['email'].'</bdi> | <bdi dir="ltr">'.$row['vehicle']."</bdi> |\n";
        $text.="\nالسعر يبقى خاضعًا لفحوص النموذج والجدوى. وجود سائق في الحي لا يضمن صلاحية سعر لكل خدمة.\n\n</div>";
        $disk->put('district-driver-accounts.md',$text);
        $this->command?->info('District names: '.count($groups).'; added drivers: '.count($created).'; total drivers: '.Driver::count().'; unresolved locations: '.count($unresolved));
    }
}
