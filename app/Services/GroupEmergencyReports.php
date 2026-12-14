<?php

namespace App\Services;

use App\Models\{Driver, DriverUnavailabilityReport as Report, Subscription, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** One trip offer; per-subscription rows retain ownership and individual credit history. */
trait GroupEmergencyReports
{
    public function cancel(Report $report, Driver $driver): void
    {
        DB::transaction(function()use($report,$driver){
            $report=$this->leader($report);
            abort_unless($report->driver_id===$driver->id,403);
            $members=$this->members($report);
            $trip=$report->trip_snapshot;
            if (!$trip || in_array($report->status,['cancelled','resolved'],true)
                || CarbonImmutable::parse($trip['date'].' '.$trip['departure'])->lte(now())
                || $members->contains('credit_status','settled'))
                $this->fail('لا يمكن إلغاء بلاغ مغلق أو سابق أو بعد موعد الذهاب أو بعد تسوية تعويضه.', 'Cannot cancel a closed or historical report, after departure, or after credit settlement.');
            $previousBackup=$report->backupDriver;
            $history=$report->offer_history??[];
            foreach ($history as &$offer) if (($offer['result']??'')==='pending') {
                $offer['result']='cancelled';
                $invitedDriver=Driver::find($offer['driver_id']);
                if ($invitedDriver) $this->notify($invitedDriver->user_id,'ألغي طلب التغطية','Coverage request cancelled','ألغى السائق الأصلي البلاغ.', 'The original driver cancelled the emergency report.');
            }
            unset($offer);
            $history[]=['event'=>'cancelled','actor_driver_id'=>$driver->id,'at'=>now()->toIso8601String(),
                'previous_status'=>$report->status,'backup_driver_id'=>$report->backup_driver_id];
            // Keep the former backup link for the audit/history, but release all reserved seats.
            $this->updateGroup($report,['status'=>'cancelled','offer_expires_at'=>null,'offer_history'=>$history,'responded_at'=>now()]);
            foreach ($members as $member) {
                if ($member->credit_status==='pending') $member->update(['credit_status'=>'voided',
                    'credit_note'=>'Emergency report cancelled before departure; original driver confirmed service.']);
            }
            if ($previousBackup) $this->notify($previousBackup->user_id,'أُلغي طلب التغطية','Coverage request cancelled',
                "ألغى السائق الأصلي بلاغ رحلة {$trip['date']} وأكد أنه سينفذ النقل بنفسه. لا يلزمك تنفيذ التغطية.",
                "The original driver cancelled the report for {$trip['date']} and confirmed they will operate. Your replacement coverage is no longer required.");
            $this->notifyStudents($report,'أُلغي بلاغ التعذر','Unavailability report cancelled',
                "أكد السائق الأصلي أنه سينفذ رحلة {$trip['date']} بنفسه، وأُلغي طلب البديل. الاشتراك والسعر لم يتغيرا.",
                "Your original driver confirmed they will operate on {$trip['date']}. The replacement request is cancelled. Your subscription and price are unchanged.");
        },3);
    }

    private function members(Report $report): Collection
    {
        return $report->batch_id
            ? Report::with(['subscription.student.user','subscription.schedules'])->where('batch_id',$report->batch_id)->orderBy('id')->lockForUpdate()->get()
            : collect([$report]);
    }

    private function leader(Report $report): Report
    {
        $id=$report->batch_id ? Report::where('batch_id',$report->batch_id)->min('id') : $report->id;
        return Report::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function updateGroup(Report $report, array $values): void
    {
        foreach ($this->members($report) as $member) $member->update($values);
        $report->refresh();
    }

    private function notifyStudents(Report $report, string $arTitle, string $enTitle, string $ar, string $en): void
    {
        foreach ($this->members($report)->pluck('subscription.student.user_id')->unique() as $id)
            $this->notify($id,$arTitle,$enTitle,$ar,$en);
    }

    public function report(Driver $driver, array $input): Collection
    {
        $date=CarbonImmutable::parse($input['unavailable_date'])->startOfDay();
        return DB::transaction(function()use($driver,$input,$date){
            Driver::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            $subs=Subscription::with(['schedules','driver.availabilities','student.user'])
                ->where('driver_id',$driver->id)->whereIn('status',['accepted','active'])
                ->whereDate('start_date','<=',$date)->whereDate('end_date','>=',$date)
                ->when(($input['scope']??'one')==='one',fn($q)=>$q->whereKey($input['subscription_id']??0))
                ->whereHas('schedules',fn($q)=>$q->where('day_of_week',$date->dayOfWeek)->where('is_enabled',true))
                ->orderBy('id')->lockForUpdate()->get();
            if ($subs->isEmpty()) $this->fail('لا توجد مشتركات برحلة مجدولة في هذا اليوم.', 'No subscribed students have a scheduled trip on this date.');
            if ($subs->unique('student_id')->count()!==$subs->count())
                $this->fail('توجد اشتراكات متداخلة للطالبة نفسها؛ راجع الإدارة قبل إرسال البلاغ.', 'Overlapping subscriptions exist for the same student. Contact administration before reporting.');
            $snapshots=$subs->mapWithKeys(fn($sub)=>[$sub->id=>$this->snapshot($sub,$date)]);
            $first=$snapshots->first();
            foreach ($snapshots as $trip) {
                if (CarbonImmutable::parse($trip['date'].' '.$trip['departure'])->lte(now()))
                    $this->fail('يجب الإبلاغ قبل موعد الذهاب.', 'Report before departure.');
                if ($trip['district_id']!==$first['district_id'] || $trip['departure']!==$first['departure'] || $trip['return']!==$first['return']
                    || $this->destinationKey($trip['destination_id'],$trip['destination'])!==$this->destinationKey($first['destination_id'],$first['destination']))
                    $this->fail('المشتركات المحددات لا يشتركن في رحلة واحدة متوافقة. اختر الرحلة المتأثرة فقط؛ لن تُدمج مسارات أو مواعيد مختلفة.', 'The selected students do not share one compatible trip. Select the affected trip only; different routes or times cannot be merged.');
            }
            $existing=Report::whereIn('subscription_id',$subs->pluck('id'))->whereDate('unavailable_date',$date)->orderBy('id')->lockForUpdate()->get();
            if ($existing->isNotEmpty()) {
                if ($existing->contains('status','cancelled'))
                    $this->fail('يوجد بلاغ ملغى لهذه الرحلة في اليوم نفسه. تواصل مع الإدارة إذا تعذرت الرحلة مجددًا.', 'A cancelled report already exists for this trip and date. Contact administration if service becomes unavailable again.');
                $batch=$existing->first()->batch_id;
                if ($batch && $existing->count()===$subs->count() && $existing->pluck('batch_id')->unique()->count()===1
                    && Report::where('batch_id',$batch)->count()===$subs->count()) return $existing;
                $this->fail('يوجد بلاغ سابق لبعض المشتركات في هذا اليوم. راجع الحالة الحالية بدل إنشاء بلاغ متداخل.', 'An earlier case already covers some selected students on this date. Review it instead of creating an overlapping report.');
            }
            $batch=(string)Str::uuid();$reports=collect();
            foreach ($subs as $sub) {
                $reports->push(Report::create(['batch_id'=>$batch,'subscription_id'=>$sub->id,'unavailable_date'=>$date->toDateString(),
                    'driver_id'=>$driver->id,'reason'=>$input['reason']??null,'status'=>'searching','offer_history'=>[],
                    'trip_snapshot'=>$snapshots[$sub->id]+['passenger_count'=>$subs->count()]]));
            }
            // Search once for the entire trip. Students are not notified of tentative offers.
            $this->searchLocked($reports->first());
            return $this->members($reports->first());
        },3);
    }

    private function noBackup(Report $report): void
    {
        $already=$report->status==='unavailable';
        foreach ($this->members($report) as $member) {
            $sub=$member->subscription->loadMissing(['student','schedules']);
            $days=app(DriverSchedule::class)->countDays($sub->start_date,$sub->end_date,$sub->schedules->where('is_enabled',true)->pluck('day_of_week')->all());
            $amount=round((float)($sub->period_amount??$sub->monthly_price)/max(1,$days),2);
            $member->update(['status'=>'unavailable','backup_driver_id'=>null,'offer_expires_at'=>null,'credit_amount'=>$amount,'credit_status'=>'pending']);
            if (!$already) $this->notify($sub->student->user_id,'لم يتوفر بديل للرحلة','No replacement available',
                "لم يتوفر سائق يستطيع تغطية الرحلة كاملة بتاريخ {$member->unavailable_date->toDateString()}. رتبي وسيلة بديلة. تعويض {$amount} ريال قيد المراجعة ولم يُصرف.",
                "No driver can cover the complete trip on {$member->unavailable_date->toDateString()}. Arrange alternative transport. A SAR {$amount} credit is pending review, not paid.");
        }
        $report->refresh();
        if (!$already) foreach (User::where('role','admin')->where('status','active')->pluck('id') as $id)
            $this->notify($id,'رحلة بلا بديل تحتاج مراجعة','Uncovered trip requires review',
                "بلاغ الرحلة #{$report->id}: لم يتوفر سائق لتغطية جميع المشتركات. راجع الطوارئ والتعويضات.",
                "Trip case #{$report->id}: no driver can cover all affected students. Review Emergency and credits.");
    }

    public function respond(Report $report, Driver $driver, string $decision): array
    {
        return DB::transaction(function()use($report,$driver,$decision){
            $report=$this->leader($report);
            $history=$report->offer_history??[];
            $invite=null;
            foreach ($history as $key=>$offer) if (($offer['driver_id']??null)===$driver->id) $invite=$key;
            abort_unless($report->backup_driver_id===$driver->id || $invite!==null,403);
            if ($decision!=='withdraw' && $report->status==='backup_found')
                $this->fail('تم قبول البلاغ بواسطة سائق آخر.', 'This report has already been accepted by a driver.');
            if ($decision==='withdraw') abort_unless($report->backup_driver_id===$driver->id,403);
            $driver=Driver::with(['user'=>fn($q)=>$q->lockForUpdate(),'vehicle'=>fn($q)=>$q->lockForUpdate(),'availabilities'=>fn($q)=>$q->lockForUpdate()])->whereKey($driver->id)->lockForUpdate()->firstOrFail();
            if ($decision==='undo_decline') {
                if (!$report->canUndoDecline($driver->id) || $this->members($report)->contains('credit_status','settled'))
                    $this->fail('لا يمكن إلغاء الرفض؛ أُغلق الطلب أو بدأ موعد الرحلة.', 'Cannot undo decline: the request has closed or departure has passed.');
                $history[]=['driver_id'=>$driver->id,'event'=>'decline_reversed','offered_at'=>now()->toIso8601String(),'result'=>'pending'];
                $this->updateGroup($report,['status'=>'offered','backup_driver_id'=>null,'offer_history'=>$history,
                    'offer_expires_at'=>CarbonImmutable::parse($report->trip_snapshot['date'].' '.$report->trip_snapshot['departure']),
                    'credit_amount'=>null,'credit_status'=>null]);
                return ['confirmed'=>false,'expired'=>false,'reason'=>null];
            }
            if ($decision==='withdraw' && $report->status==='backup_found') {
                if (CarbonImmutable::parse($report->trip_snapshot['date'].' '.$report->trip_snapshot['departure'])->lte(now()))
                    $this->fail('بدأت الرحلة؛ تواصل مع الإدارة فورًا.', 'Departure has passed. Contact administration immediately.');
                $history=$report->offer_history??[];$last=$invite;
                if ($last!==null) $history[$last]=array_merge($history[$last],['result'=>'withdrawn','responded_at'=>now()->toIso8601String()]);
                $this->updateGroup($report,['status'=>'searching','backup_driver_id'=>null,'offer_history'=>$history]);
                $this->notifyStudents($report,'تعذر البديل بعد قبوله','Replacement withdrew',
                    "تعذر البديل عن تغطية رحلة {$report->unavailable_date->toDateString()} كاملة. أُعيد البحث؛ التغطية غير مؤكدة الآن.",
                    "The replacement withdrew from the complete trip on {$report->unavailable_date->toDateString()}. Search restarted; coverage is no longer confirmed.");
                $this->searchLocked($report);
                return ['confirmed'=>false,'expired'=>false,'reason'=>null];
            }
            if ($decision==='withdraw' || $report->status!=='offered' || $invite===null || ($history[$invite]['result']??'')!=='pending') $this->fail('سبق الرد على هذا الطلب أو انتهى.', 'This offer has already been handled.');
            $departure=CarbonImmutable::parse($report->trip_snapshot['date'].' '.$report->trip_snapshot['departure']);
            $expired=$departure->lte(now());
            $reason=$decision==='accept' && !$expired ? $this->unsuitable($driver,$report) : null;
            $last=$invite;
            if ($last!==null) $history[$last]=array_merge($history[$last],['result'=>$expired?'expired':($reason?'invalid':$decision),'reason'=>$reason,'responded_at'=>now()->toIso8601String()]);
            $this->updateGroup($report,['offer_history'=>$history,'responded_at'=>now()]);
            if ($decision==='accept' && !$expired && !$reason) {
                foreach ($history as &$offer) if (($offer['result']??'')==='pending') {
                    $offer['result']='closed';
                    $other=Driver::find($offer['driver_id']);
                    if ($other) $this->notify($other->user_id,'أغلق طلب التغطية','Coverage request closed',
                        'قبل سائق آخر تغطية الرحلة كاملة.', 'Another driver accepted coverage for the entire trip.');
                }
                unset($offer);
                $this->updateGroup($report,['status'=>'backup_found','backup_driver_id'=>$driver->id,'offer_history'=>$history,'offer_expires_at'=>null,'credit_amount'=>null,'credit_status'=>null]);
                $date=$report->unavailable_date->toDateString();$trip=$report->trip_snapshot;
                $this->notifyStudents($report,'تأكد السائق البديل','Replacement confirmed',
                    "وافق {$driver->user->name} على نقل المجموعة كاملة يوم {$date}، الذهاب {$trip['departure']} والعودة {$trip['return']}. راجعي صفحة الطوارئ. سعر الاشتراك لم يتغير.",
                    "{$driver->user->name} accepted the entire group on {$date}, departure {$trip['departure']}, return {$trip['return']}. See Emergency. Your subscription price is unchanged.");
                foreach ([$driver->user_id,$report->driver->user_id] as $id)
                    $this->notify($id,'تأكدت تغطية الرحلة كاملة','Whole-trip coverage confirmed',
                        "أكد {$driver->user->name} تغطية جميع المشتركات لرحلة {$date}. راجع الطوارئ والجدول.",
                        "{$driver->user->name} confirmed all affected students for {$date}. See Emergency and Schedule.");
            } else {
                if ($expired) {
                    foreach ($history as &$offer) if (($offer['result']??'')==='pending') $offer['result']='expired';
                    unset($offer);
                    $this->updateGroup($report,['offer_history'=>$history]);
                }
                if (!collect($history)->contains(fn($offer)=>($offer['result']??'')==='pending')) {
                    $this->updateGroup($report,['status'=>'searching','backup_driver_id'=>null,'offer_expires_at'=>null]);
                    $this->searchLocked($report);
                }
            }
            return ['confirmed'=>$report->status==='backup_found','expired'=>$expired,'reason'=>$reason];
        },3);
    }
}
