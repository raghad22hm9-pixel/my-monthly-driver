<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionSchedule;
use App\Models\User;
use App\Models\DriverAvailability;
use App\Models\DriverUnavailabilityReport;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@example.com'], ['name'=>'Local Administrator','phone'=>'0500000001','role'=>'admin','location'=>'Najran','status'=>'active','password'=>'password']);

        $studentUser = User::updateOrCreate(['email'=>'student@example.com'], ['name'=>'Sarah Al-Ghamdi','phone'=>'0500000002','role'=>'student','location'=>'Al Fahd District, Najran','status'=>'active','password'=>'password']);
        $student = $studentUser->student()->updateOrCreate([], ['university_id'=>'NU-DEMO-001']);

        $driverRows = [
            ['driver@example.com','Ahmed Al-Qahtani','0500000003','Al Fahd District',480,465,'morning_afternoon','Toyota Camry',2023,'NJR 4821','White',true,'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=160&h=160&fit=crop&auto=format'],
            ['mohammed.driver@example.com','Mohammed Al-Yami','0500000004','Al Rawdah District',450,440,'morning','Hyundai Sonata',2022,'NJR 3312','Silver',true,'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=160&h=160&fit=crop&auto=format'],
            ['khalid.driver@example.com','Khalid Al-Otaibi','0500000005','Al Nuzha District',520,500,'morning_afternoon','Toyota Camry',2024,'NJR 7755','Black',false,'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=160&h=160&fit=crop&auto=format'],
        ];

        $drivers = [];
        foreach ($driverRows as $row) {
            $user = User::updateOrCreate(['email'=>$row[0]], ['name'=>$row[1],'phone'=>$row[2],'role'=>'driver','location'=>$row[3].', Najran','status'=>'active','password'=>'password']);
            $driver = $user->driver()->updateOrCreate([], ['verification_status'=>'approved','service_area'=>$row[3],'availability'=>$row[6],'service_description'=>'Reliable monthly transportation for Najran University students.','is_available'=>$row[11],'photo_url'=>$row[12]]);
            $driver->vehicle()->updateOrCreate([], ['type'=>'sedan','model'=>$row[7],'year'=>$row[8],'plate_number'=>$row[9],'color'=>$row[10],'seats'=>5]);
            $drivers[] = $driver;
        }

        $subscriptionRows = [
            ['SUB-001',$drivers[0],'2026-09-01','2026-09-30',480,'active','bank_transfer'],
            ['SUB-002',$drivers[1],'2026-08-01','2026-08-31',450,'completed','bank_transfer'],
            ['SUB-003',$drivers[2],'2026-07-01','2026-07-31',500,'completed','cash'],
        ];
        $subscriptions = [];
        foreach ($subscriptionRows as $row) {
            $subscriptions[] = Subscription::updateOrCreate(['reference'=>$row[0]], ['student_id'=>$student->id,'driver_id'=>$row[1]->id,'start_date'=>$row[2],'end_date'=>$row[3],'pickup_location'=>'Al Fahd District','dropoff_location'=>'Najran University','distance_km'=>22,'monthly_price'=>$row[4],'status'=>$row[5],'payment_method'=>$row[6]]);
        }

        foreach ([0=>['07:00','14:00'],1=>['07:00','14:00'],2=>['07:00','16:00'],3=>['07:00','14:00'],4=>['07:00','14:00']] as $day=>$times) {
            SubscriptionSchedule::updateOrCreate(['subscription_id'=>$subscriptions[0]->id,'day_of_week'=>$day], ['pickup_time'=>$times[0],'return_time'=>$times[1],'is_enabled'=>true]);
        }

        foreach ($subscriptions as $index=>$subscription) {
            Payment::updateOrCreate(['subscription_id'=>$subscription->id], ['amount'=>$subscription->monthly_price,'method'=>$subscription->payment_method,'status'=>$index===0?'pending':'paid','reference'=>$index===0?null:'PAY-00'.($index+1),'paid_at'=>$index===0?null:$subscription->start_date]);
        }

        $messages = [
            [$drivers[0]->user_id,$studentUser->id,'مرحبًا، تم قبول اشتراكك الشهري.','2026-09-05 08:10:00'],
            [$studentUser->id,$drivers[0]->user_id,'شكرًا، هل سيكون موعد الأحد الساعة 7؟','2026-09-05 08:15:00'],
            [$drivers[0]->user_id,$studentUser->id,'نعم، سأكون عند المنزل في الموعد.','2026-09-05 08:17:00'],
        ];
        foreach ($messages as $row) Message::firstOrCreate(['sender_id'=>$row[0],'receiver_id'=>$row[1],'body'=>$row[2]], ['created_at'=>$row[3],'updated_at'=>$row[3]]);

        foreach ([
            ['Driver accepted your request','Ahmed Al-Qahtani accepted your monthly subscription request.','2026-09-19 09:14:00',null],
            ['Payment confirmed','Your September payment was recorded.','2026-09-19 08:30:00',null],
            ['Schedule updated',"This week's times were confirmed.",'2026-09-18 12:00:00','2026-09-18 12:30:00'],
        ] as $row) Notification::updateOrCreate(['user_id'=>$studentUser->id,'title'=>$row[0]], ['body'=>$row[1],'created_at'=>$row[2],'updated_at'=>$row[2],'read_at'=>$row[3]]);

        Review::updateOrCreate(['subscription_id'=>$subscriptions[1]->id], ['student_id'=>$student->id,'driver_id'=>$drivers[1]->id,'rating'=>5,'comment'=>'Excellent and reliable monthly service.']);
        Review::updateOrCreate(['subscription_id'=>$subscriptions[2]->id], ['student_id'=>$student->id,'driver_id'=>$drivers[2]->id,'rating'=>4,'comment'=>'Good service and comfortable car.']);

        $extraStudents = [];
        foreach ([
            ['fatima@student.test','Fatima Al-Zahrani','0500000010','Al Rawdah District'],
            ['nora@student.test','Nora Al-Shehri','0500000011','Al Nuzha District'],
            ['reem@student.test','Reem Al-Otaibi','0500000012','Al Faisaliah District'],
        ] as $row) {
            $user = User::updateOrCreate(['email'=>$row[0]], ['name'=>$row[1],'phone'=>$row[2],'role'=>'student','location'=>$row[3].', Najran','status'=>'active','password'=>'password']);
            $extraStudents[] = $user->student()->updateOrCreate([], ['university_id'=>'NU-'.$user->id]);
        }

        $driverSubscriptions = [
            ['DRV-REQ-001',$extraStudents[0],$drivers[0],'2026-10-01','2026-10-31','Al Rawdah District',18,450,'pending','bank_transfer'],
            ['DRV-REQ-002',$extraStudents[1],$drivers[0],'2026-10-01','2026-10-31','Al Nuzha District',22,480,'pending','cash'],
            ['DRV-ACT-002',$extraStudents[0],$drivers[0],'2026-09-01','2026-09-30','Al Rawdah District',18,450,'active','cash'],
            ['DRV-HIS-003',$extraStudents[1],$drivers[0],'2026-08-01','2026-08-31','Al Nuzha District',22,480,'completed','bank_transfer'],
            ['DRV-HIS-004',$extraStudents[2],$drivers[0],'2026-07-01','2026-07-31','Al Faisaliah District',20,460,'cancelled','cash'],
        ];
        foreach ($driverSubscriptions as $index=>$row) {
            $sub=Subscription::updateOrCreate(['reference'=>$row[0]], ['student_id'=>$row[1]->id,'driver_id'=>$row[2]->id,'start_date'=>$row[3],'end_date'=>$row[4],'pickup_location'=>$row[5],'dropoff_location'=>'Najran University','distance_km'=>$row[6],'monthly_price'=>$row[7],'status'=>$row[8],'payment_method'=>$row[9]]);
            if (in_array($sub->status,['active','completed'],true)) foreach ([0=>['07:00','14:00'],1=>['07:00','14:00'],2=>['07:00','15:00'],3=>['07:00','14:00'],4=>['07:00','13:00']] as $day=>$times) SubscriptionSchedule::updateOrCreate(['subscription_id'=>$sub->id,'day_of_week'=>$day],['pickup_time'=>$times[0],'return_time'=>$times[1],'is_enabled'=>true]);
            if ($sub->status!=='pending') Payment::updateOrCreate(['subscription_id'=>$sub->id],['amount'=>$sub->monthly_price,'method'=>$sub->payment_method,'status'=>$sub->status==='cancelled'?'unpaid':'paid','review_status'=>$sub->status==='cancelled'?'rejected':'accepted','reference'=>'PAY-DRV-'.($index+1),'paid_at'=>$sub->status==='cancelled'?null:$sub->start_date]);
        }
        Payment::where('subscription_id',$subscriptions[0]->id)->update(['review_status'=>'under_review','receipt_path'=>'receipts/receipt-sarah.jpg','reference'=>'PAY-001']);

        foreach(range(0,4) as $day) DriverAvailability::updateOrCreate(['driver_id'=>$drivers[0]->id,'day_of_week'=>$day],['start_time'=>'06:00','end_time'=>'17:00','is_available'=>true]);

        foreach ([
            [$extraStudents[0]->user_id,$drivers[0]->user_id,'هل الاستلام الساعة 7 صباحًا؟','2026-09-20 08:20:00'],
            [$drivers[0]->user_id,$extraStudents[0]->user_id,'نعم، سأكون في الموعد.','2026-09-20 08:22:00'],
            [$extraStudents[1]->user_id,$drivers[0]->user_id,'شكرًا لك يا كابتن.','2026-09-21 09:00:00'],
        ] as $row) Message::firstOrCreate(['sender_id'=>$row[0],'receiver_id'=>$row[1],'body'=>$row[2]],['created_at'=>$row[3],'updated_at'=>$row[3]]);

        foreach ([
            ['New subscription request','Fatima sent a subscription request for October.'],
            ['Payment receipt uploaded','Sarah uploaded a bank transfer receipt.'],
            ['New review received','A student left a review for your service.'],
            ['Account verified','Your driver profile was approved.'],
        ] as $i=>$row) Notification::updateOrCreate(['user_id'=>$drivers[0]->user_id,'title'=>$row[0]],['body'=>$row[1],'created_at'=>now()->subHours($i+1),'updated_at'=>now()->subHours($i+1),'read_at'=>$i>1?now():null]);

        $reviewable=Subscription::where('reference','DRV-HIS-003')->first();
        Review::updateOrCreate(['subscription_id'=>$reviewable->id],['student_id'=>$extraStudents[1]->id,'driver_id'=>$drivers[0]->id,'rating'=>4,'comment'=>'Good driver, comfortable ride and reliable service.']);

        $pendingUser = User::updateOrCreate(['email'=>'pending.driver@example.com'], ['name'=>'Omar Al-Shamrani','phone'=>'0500000013','role'=>'driver','location'=>'Najran','status'=>'active','password'=>'password']);
        $pendingDriver = $pendingUser->driver()->updateOrCreate([], ['verification_status'=>'pending','service_area'=>'Al Fahd District','availability'=>'morning','is_available'=>false]);
        $pendingDriver->vehicle()->updateOrCreate([], ['type'=>'sedan','model'=>'Hyundai Elantra','year'=>2022,'plate_number'=>'NJR 8871','color'=>'White','seats'=>5]);

        DriverUnavailabilityReport::updateOrCreate(['subscription_id'=>$subscriptions[0]->id,'unavailable_date'=>'2026-09-27'], ['driver_id'=>$drivers[0]->id,'reason'=>'Unable to complete morning pickup.','status'=>'backup_found','backup_driver_id'=>$drivers[1]->id]);
        $fatimaSub = Subscription::where('reference','DRV-ACT-002')->firstOrFail();
        DriverUnavailabilityReport::updateOrCreate(['subscription_id'=>$fatimaSub->id,'unavailable_date'=>'2026-09-29'], ['driver_id'=>$drivers[0]->id,'reason'=>'Vehicle unavailable.','status'=>'searching','backup_driver_id'=>null]);
    }
}
