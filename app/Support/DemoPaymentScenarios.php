<?php
namespace App\Support;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class DemoPaymentScenarios
{
    public function run(): array
    {
        if(!app()->environment(['local','testing']) || DB::connection()->getDriverName()!=='mysql') throw new \RuntimeException('Local/test MySQL only.');
        return DB::transaction(function(){
            $result=['paid'=>0,'partial'=>0,'under_review'=>0,'pending'=>0,'preserved'=>0];$offsets=[];
            $payments=Payment::with('subscription.student.user')->whereHas('subscription',fn($q)=>$q->where('reference','like','DEMO-SUB-D%')->where('status','active')
                ->whereHas('student',fn($q)=>$q->where('university_id','like','DEMO-D%')))->orderBy('id')->lockForUpdate()->get();
            foreach($payments as $p){
                if(!preg_match('/^student\d+@ms\.com$/',$p->subscription->student->user->email) || $p->reference!=='DEMO-PAY-'.$p->subscription_id)continue;
                $driver=$p->subscription->driver_id;$i=$offsets[$driver]??0;$offsets[$driver]=$i+1;
                // Only untouched records. A rerun never overwrites a payment or review.
                if($p->status!=='pending' || $p->review_status!==null || $p->received_amount!==null || $p->receipt_path || $p->paid_at || $p->rejection_reason){$result['preserved']++;continue;}
                $case=$i%6;$full=$case<2;$partial=in_array($case,[2,3]);$review=$case===4;
                $method=in_array($case,[0,2,4])?'cash':'bank_transfer';
                $p->update(['method'=>$method,'received_amount'=>$full?$p->amount:($partial?round((float)$p->amount/2,2):0),
                    'status'=>$full?'paid':'pending','review_status'=>$full?'accepted':($review?'under_review':null),'paid_at'=>$full?now():null]);
                $p->subscription->update(['payment_method'=>$method]);
                $result[$full?'paid':($partial?'partial':($review?'under_review':'pending'))]++;
            }
            return $result;
        });
    }
}
