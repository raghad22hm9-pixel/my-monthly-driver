<?php

namespace App\Support;

use App\Models\{Payment,Subscription,User};
use Illuminate\Support\Facades\DB;

/** Display names for local sample accounts; never official identities or proof of payment. */
class DemoAccountRefresh
{
    private const FEMALE=['سارة','نورة','فاطمة','ريم','هند','مريم','عائشة','أمل','مها','عبير','منيرة','الجوهرة','حصة','نوف','دانة','غادة','أروى','لينا','لمى','رغد','شهد','جود','روان','رزان','دلال','سلمى','هيفاء','وفاء','نجود','عهد','شذى','هيا','عالية','لولوة','بشاير','أسماء','سمية','حنان','سحر','إيمان'];
    private const MALE=['محمد','عبدالله','أحمد','خالد','فهد','سعد','عبدالعزيز','عبدالرحمن','علي','حسن','حسين','ناصر','سالم','سعيد','ماجد','سلطان','بندر','تركي','فيصل','إبراهيم','يوسف','عمر','عبدالمجيد','مشعل','راشد','صالح','مبارك','حمد','عبدالإله','وليد'];
    private const FAMILY=['اليامي','القحطاني','الشهري','الغامدي','الزهراني','العسيري','الدوسري','الحارثي','الوادعي','الهمامي','آل منيف','آل منصور','آل سالم','آل جابر','آل فاطمة','آل مهدي','آل حمد','آل زيد','آل حسن','آل راشد','آل هادي','آل مطلق','الشرماني','العتيبي','الشمري','السبيعي','القرني','الحربي','المري','آل مسعود'];

    private static function name(int $number, array $firstNames): string
    {
        $index=(max(1,$number)*97+431)%(count($firstNames)*count(self::MALE)*count(self::FAMILY));
        $first=$firstNames[$index%count($firstNames)];$index=intdiv($index,count($firstNames));
        return $first.' '.self::MALE[$index%count(self::MALE)].' '.self::FAMILY[intdiv($index,count(self::MALE))%count(self::FAMILY)];
    }
    public static function studentName(int $number): string { return self::name($number,self::FEMALE); }
    public static function driverName(int $number): string { return self::name($number,self::MALE); }

    public function run(bool $apply=false): array
    {
        if (!app()->environment(['local','testing']) || DB::connection()->getDriverName()!=='mysql')
            throw new \RuntimeException('Sample account maintenance requires local/test MySQL.');
        return DB::transaction(function()use($apply){
            $result=['applied'=>$apply,'students_renamed'=>0,'drivers_renamed'=>0,'payments_created'=>0,'payments_updated'=>0,
                'subscription_methods_updated'=>0,'subscriptions_checked'=>0,'drivers_covered'=>0,'protected_payments'=>0,'issues'=>[],'name_changes'=>[]];
            $users=User::with(['student','driver'])->where(fn($q)=>$q
                ->where(fn($q)=>$q->where('role','student')->where('name','like','طالبة تجريبية %'))
                ->orWhere(fn($q)=>$q->where('role','driver')->where('name','like','Demo Driver %')))->orderBy('id')->lockForUpdate()->get();
            foreach($users as $user){
                $student=$user->role==='student' && preg_match('/^طالبة تجريبية\s+\d+$/u',$user->name)
                    && preg_match('/^student(\d+)@ms\.com$/',$user->email,$studentNumber)
                    && str_starts_with($user->student?->university_id??'','DEMO-D');
                $driver=$user->role==='driver' && preg_match('/^Demo Driver \d+$/',$user->name)
                    && preg_match('/^driver(\d+)@ms\.com$/',$user->email,$driverNumber)
                    && str_starts_with($user->driver?->id_document_path??'','district-demo-fleet/');
                if(!$student && !$driver)continue;
                $name=$student?self::studentName((int)$studentNumber[1]):self::driverName((int)$driverNumber[1]);
                $result['name_changes'][]=['id'=>$user->id,'email'=>$user->email,'before'=>$user->name,'after'=>$name];
                if($apply)$user->update(['name'=>$name]);
                $result[$student?'students_renamed':'drivers_renamed']++;
            }
            $subs=Subscription::with(['student.user','payment'])->where('reference','like','DEMO-SUB-D%')
                ->whereIn('status',['accepted','active','completed'])
                ->whereHas('student',fn($q)=>$q->where('university_id','like','DEMO-D%'))->orderBy('id')->lockForUpdate()->get();
            $driverIds=[];
            foreach($subs as $sub){
                if(!preg_match('/^student(\d+)@ms\.com$/',$sub->student->user->email,$number))continue;
                $result['subscriptions_checked']++;$driverIds[$sub->driver_id]=true;
                $amount=$sub->period_amount??$sub->monthly_price;
                $method=((int)$number[1]%2===0)?'cash':'bank_transfer';
                if((float)$amount<=0){$result['issues'][]=['subscription_id'=>$sub->id,'reason'=>'Non-positive contract amount'];continue;}
                $payment=$sub->payment;
                if(!$payment){
                    $subChanged=$sub->payment_method!==$method;
                    if($apply){
                        $sub->update(['payment_method'=>$method]);
                        Payment::create(['subscription_id'=>$sub->id,'amount'=>$amount,'method'=>$method,'status'=>'pending','reference'=>'DEMO-PAY-'.$sub->id]);
                    }
                    $result['payments_created']++;
                    if($subChanged)$result['subscription_methods_updated']++;
                    continue;
                }
                $pristine=$payment->status==='pending' && $payment->review_status===null && $payment->received_amount===null && !$payment->receipt_path
                    && !$payment->rejection_reason && !$payment->paid_at && $payment->reference==='DEMO-PAY-'.$sub->id;
                if(!$pristine){
                    $result['protected_payments']++;
                    if($payment->method!==$sub->payment_method || round((float)$payment->amount*100)!==round((float)$amount*100))
                        $result['issues'][]=['subscription_id'=>$sub->id,'reason'=>'Existing reviewed/payment record requires manual review; preserved'];
                    continue;
                }
                $paymentChanged=$payment->method!==$method || round((float)$payment->amount*100)!==round((float)$amount*100);
                $subChanged=$sub->payment_method!==$method;
                if($apply){
                    if($paymentChanged)$payment->update(['method'=>$method,'amount'=>$amount]);
                    if($subChanged)$sub->update(['payment_method'=>$method]);
                }
                if($paymentChanged)$result['payments_updated']++;
                if($subChanged)$result['subscription_methods_updated']++;
            }
            $result['drivers_covered']=count($driverIds);
            return $result;
        },3);
    }
}
