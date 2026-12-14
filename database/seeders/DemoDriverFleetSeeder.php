<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use App\Services\SubscriptionPricing;
use App\Support\DemoFleetDocuments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoDriverFleetSeeder extends Seeder
{
    public const DISTRICTS=['OSM-11870738392','OSM-11871652713','OSM-11870950673','OSM-12944396182',
        'OSM-4213220389','OSM-12944401548','OSM-11871652330','OSM-11871306983',
        'OSM-11870738106','OSM-11870950921','OSM-12944401289','OSM-12944401484'];

    public function run(): void
    {
        if(!app()->environment(['local','testing']))throw new \RuntimeException('Demo fleet setup is only allowed locally or in testing.');
        $pricing=app(SubscriptionPricing::class);$profiles=$pricing->profiles();$profileIds=array_keys($profiles);
        $districts=$pricing->districts();$disk=Storage::disk('local');
        $emails=array_map(fn($n)=>'driver'.$n.'@ms.com',range(1,12));
        $legacyEmails=array_map(fn($n)=>sprintf('driver%02d@demo.mymonthlydriver.test',$n),range(1,12));
        $existing=Driver::with(['user','vehicle'])->whereHas('user',fn($q)=>$q->whereNotIn('email',array_merge($emails,$legacyEmails)))->orderBy('id')->get();
        $names=['Fahad Al-Yami','Saleh Al-Harithi','Nasser Al-Qahtani','Saad Al-Dossari','Abdullah Al-Yami','Turki Al-Salem',
            'Faisal Al-Wadai','Sultan Al-Zahrani','Hamad Al-Shamrani','Mohammed Al-Mutairi','Khalid Al-Yami','Ali Al-Harithi'];
        $report=[];
        DB::transaction(function()use($pricing,$profiles,$profileIds,$districts,$disk,$emails,$legacyEmails,$existing,$names,&$report){
            $jobs=[];
            foreach($existing as $i=>$driver){
                $district=null;
                foreach(array_keys($districts) as $id){if($pricing->servesDistrict($driver,$id)){$district=$id;break;}}
                // Explicit legacy names with no unambiguous reference are replaced only for this demo setup.
                $district??=match($driver->service_area){'Al Rawdah District'=>'OSM-12944401548','Al Nuzha District'=>'OSM-12944401484',default=>self::DISTRICTS[$i%12]};
                $profile=isset($profiles[$driver->vehicle?->pricing_profile_id??''])?$driver->vehicle->pricing_profile_id:$profileIds[$i%count($profileIds)];
                $jobs[]=[$driver,$district,$profile,false];
            }
            foreach($emails as $i=>$email){
                $legacy=User::where('email',$legacyEmails[$i])->first();
                if($legacy){
                    $target=User::where('email',$email)->first();
                    if($target&&$target->id!==$legacy->id)throw new \RuntimeException('Short demo email already belongs to another account.');
                    if($legacy->role!=='driver')throw new \RuntimeException('Legacy demo account is not a driver.');
                    $legacy->update(['email'=>$email]);
                }
                $user=User::firstOrCreate(['email'=>$email],['name'=>$names[$i],'phone'=>sprintf('+966000000%03d',101+$i),
                    'role'=>'driver','status'=>'active','location'=>$districts[self::DISTRICTS[$i]]['ar'],'password'=>'12345678']);
                if($user->role!=='driver')throw new \RuntimeException('Demo email belongs to a non-driver account.');
                $driver=$user->driver()->firstOrCreate([]);$driver->load(['user','vehicle']);
                $jobs[]=[$driver,self::DISTRICTS[$i],$profileIds[$i%count($profileIds)],true];
            }
            foreach($jobs as [$driver,$district,$profile,$isNew]){
                $old=['area'=>$driver->service_area,'model'=>$driver->vehicle?->model,'profile'=>$driver->vehicle?->pricing_profile_id,'seats'=>$driver->vehicle?->seats,'verification'=>$driver->verification_status];
                $v=$driver->vehicle;$changed=!$v||$v->pricing_profile_id!==$profile||$v->seats<1||$v->seats>$profiles[$profile]['passenger_seats'];
                if($changed&&$driver->subscriptions()->whereIn('status',['accepted','active'])->where('end_date','>=',today())->whereNotNull('pricing_snapshot')->exists())throw new \RuntimeException('Cannot replace a vehicle with a live AI-priced contract.');
                $driver->user->status='active';
                if(!Hash::check('12345678',$driver->user->password))$driver->user->password='12345678';
                $driver->user->save();
                $prefix='demo-fleet-v1/driver-'.$driver->id;
                $plate=$v?->plate_number?:'DEMO-'.str_pad((string)$driver->id,4,'0',STR_PAD_LEFT);
                $base=['Demo account: '.$driver->user->email,'Driver: '.$driver->user->name,'Sample reference: DEMO-DRV-'.$driver->id];
                $idPath=$driver->id_document_path;$licensePath=$driver->driving_license_path;$portrait=$driver->driver_photo_path;
                if(!$idPath||!$disk->exists($idPath)){$idPath=$prefix.'/sample-identity.pdf';$disk->put($idPath,DemoFleetDocuments::pdf('Sample driver identity',$base));}
                if(!$licensePath||!$disk->exists($licensePath)){$licensePath=$prefix.'/sample-driving-licence.pdf';$disk->put($licensePath,DemoFleetDocuments::pdf('Sample driving licence',$base));}
                if(!$portrait||!$disk->exists($portrait)){$portrait=$prefix.'/demo-driver.png';$disk->put($portrait,DemoFleetDocuments::illustration());}
                $reg=$v?->registration_path;$photo=$v?->photo_path;
                if($changed||!$reg||!$disk->exists($reg)){$reg=$prefix.'/sample-vehicle-registration.pdf';$disk->put($reg,DemoFleetDocuments::pdf('Sample vehicle registration',array_merge($base,['Vehicle: '.$pricing->profileName($profile),'Plate in demo: '.$plate,'Passenger seats excluding driver: '.$profiles[$profile]['passenger_seats']])));}
                if($changed||!$photo||!$disk->exists($photo)){$photo=$prefix.'/demo-vehicle.png';$disk->put($photo,DemoFleetDocuments::illustration(true));}
                $driver->vehicle()->updateOrCreate([],['pricing_profile_id'=>$profile,'type'=>$profiles[$profile]['family']==='coaster'?'bus':'van',
                    'model'=>$pricing->profileName($profile),'year'=>$v?->year?:2026,'plate_number'=>$plate,'color'=>$v?->color?:'White',
                    'seats'=>$changed?$profiles[$profile]['passenger_seats']:$v->seats,'registration_path'=>$reg,'photo_path'=>$photo]);
                $driver->update(['verification_status'=>'approved','verified_at'=>$driver->verified_at?:now(),
                    'verification_note'=>'DEMO SETUP ONLY: sample documents and vehicle configuration are not official identity or registration verification.',
                    'service_area'=>$districts[$district]['ar'],'availability'=>'morning_afternoon','is_available'=>true,
                    'service_description'=>$driver->service_description?:'Demo university round-trip transport.',
                    'id_document_path'=>$idPath,'driving_license_path'=>$licensePath,'driver_photo_path'=>$portrait]);
                foreach(range(0,6) as $day)$driver->availabilities()->updateOrCreate(['day_of_week'=>$day],['is_available'=>$day<5,'start_time'=>$day<5?'06:00':null,'end_time'=>$day<5?'18:00':null]);
                $driver=$driver->fresh(['user','vehicle','availabilities']);
                $start=now()->addMonthNoOverflow()->startOfMonth();
                $input=['district_id'=>$district,'destination_id'=>'NU_MAIN_WEST_GATE','pickup_arrangement'=>'home',
                    'start_date'=>$start->toDateString(),'end_date'=>$start->copy()->endOfMonth()->toDateString(),
                    'days'=>$driver->availabilities->where('is_available',true)->mapWithKeys(fn($slot)=>[
                        $slot->day_of_week=>['enabled'=>true,'pickup'=>substr($slot->start_time,0,5),'return'=>substr($slot->end_time,0,5)]])->all()];
                $quote=$pricing->quote($driver,$input);$pricing->assertServiceMatch($driver,$input);
                $report[]=['id'=>$driver->id,'new_demo'=>$isNew,'name'=>$driver->user->name,'email'=>$driver->user->email,
                    'district_id'=>$district,'district'=>$driver->service_area,'vehicle'=>$driver->vehicle->model,'seats'=>$driver->vehicle->seats,
                    'before'=>$old,'sample_month'=>$start->format('Y-m'),'sample_price'=>$quote['monthly_price_sar'],'ready'=>true];
            }
        });
        $disk->put('demo-fleet-report.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        $lines=["<div dir=\"rtl\" lang=\"ar\">\n\n# حسابات السائقين للتجربة\n\nكلمة المرور لجميع السائقين: <bdi dir=\"ltr\">12345678</bdi>. المستندات المولدة عينات اختبار واضحة العلامة، وليست وثائق رسمية.\n\nالتوفر: الأحد–الخميس، 06:00–18:00. الأسعار المذكورة في التقرير الآلي أمثلة تحقق وليست أسعارًا ثابتة.\n\n| الحساب | الاسم | الحي | المركبة |\n| --- | --- | --- | --- |"];
        foreach($report as $r)$lines[]='| <bdi dir="ltr">'.$r['email'].'</bdi> | '.$r['name'].' | '.$r['district'].' | <bdi dir="ltr">'.$r['vehicle'].'</bdi> |';
        $lines[]="\nتم الحفاظ على الاشتراكات والمدفوعات. التعديلات على المركبات الحالية إعدادات للتجربة المحلية وليست إثباتًا لمركبات فعلية.\n\n</div>";
        $disk->put('demo-driver-accounts.md',implode("\n",$lines));
        $this->command?->info('Demo fleet ready: 12 demo accounts plus '.count($existing).' existing drivers. Private report: storage/app/private/demo-driver-accounts.md (local disk path).');
    }
}
