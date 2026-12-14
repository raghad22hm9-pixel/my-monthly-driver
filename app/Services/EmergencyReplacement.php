<?php

namespace App\Services;

use App\Models\{Driver, DriverUnavailabilityReport as Report, Notification, Subscription, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Temporary coverage only. Never moves a subscription or marks a refund as paid. */
class EmergencyReplacement
{
    use GroupEmergencyReports;
    private ?SubscriptionPricing $pricing=null;
    private function pricing(): SubscriptionPricing { return $this->pricing??=app(SubscriptionPricing::class); }
    public function fail(string $ar, string $en): never
    {
        throw ValidationException::withMessages(['emergency' => $ar.' / '.$en]);
    }

    public function notify(int $userId, string $arTitle, string $enTitle, string $arBody, string $enBody): void
    {
        Notification::create(['user_id'=>$userId, 'title'=>$enTitle, 'body'=>$enBody,
            'translations'=>['ar'=>['title'=>$arTitle,'body'=>$arBody], 'en'=>['title'=>$enTitle,'body'=>$enBody]]]);
    }

    public function snapshot(Subscription $sub, CarbonImmutable $date): array
    {
        $sub->loadMissing(['schedules','driver.availabilities']);
        $slot=$sub->schedules->first(fn($s)=>(int)$s->day_of_week===$date->dayOfWeek && $s->is_enabled);
        if (!$slot || $date->toDateString()<$sub->start_date->toDateString() || $date->toDateString()>$sub->end_date->toDateString()) {
            $this->fail('لا توجد رحلة متفق عليها لهذا الاشتراك في التاريخ المختار.', 'No agreed trip exists for this subscription on the selected date.');
        }
        $pricing=$this->pricing();
        $input=$sub->pricing_snapshot['input_snapshot']??$sub->pricing_snapshot['input']??[];
        // Older subscriptions may predate AI input snapshots. Resolve only exact known aliases.
        $district=$input['district_id']??null;
        if (!$district) {
            $probe=new Driver(['service_area'=>$sub->pickup_location]);
            foreach ($pricing->districts() as $id=>$label) {
                if ($pricing->servesDistrict($probe,$id)) { $district=$id; break; }
            }
        }
        return ['date'=>$date->toDateString(), 'district_id'=>$district,
            'destination'=>$sub->dropoff_location, 'destination_id'=>$input['destination_id']??null,
            'pickup'=>$sub->pickup_location, 'departure'=>substr($slot->pickup_time,0,5),
            'return'=>substr($slot->return_time,0,5)];
    }

    private function destinationKey(?string $id, string $name): string
    {
        if ($id) return $id;
        // Same destination IDs win; limited explicit legacy aliases, never city-wide fuzzy matching.
        $value=mb_strtolower(trim($name));
        if (in_array($value,['najran university','najran university — main campus','جامعة نجران','جامعة نجران — الحرم الرئيسي'],true)) return 'NU_MAIN_WEST_GATE';
        return $id ?: $value;
    }

    private function usesDay(Subscription $sub, CarbonImmutable $date): bool
    {
        return $sub->schedules->isEmpty() || $sub->schedules->contains(fn($s)=>(int)$s->day_of_week===$date->dayOfWeek && $s->is_enabled);
    }

    /** Informational count only; acceptance always rechecks under transaction locks. */
    public function suitableDriverCounts(\Illuminate\Support\Collection $reports, int $ownerId): array
    {
        $open=$reports->where('driver_id',$ownerId)->filter(fn($r)=>$r->trip_snapshot
            && in_array($r->status,['searching','offered','unavailable'],true)
            && CarbonImmutable::parse($r->trip_snapshot['date'].' '.$r->trip_snapshot['departure'])->isFuture())
            ->unique(fn($r)=>$r->batch_id?:'legacy-'.$r->id);
        if($open->isEmpty())return [];
        $drivers=Driver::with(['user','vehicle','availabilities'])->whereKeyNot($ownerId)
            ->where('verification_status','approved')->where('is_available',true)
            ->whereHas('user',fn($q)=>$q->where('status','active'))->get();
        $counts=[];
        foreach($open as $report){
            $counts[$report->batch_id?:'legacy-'.$report->id]=$drivers
                ->filter(fn($driver)=>$this->pricing()->servesDistrict($driver,$report->trip_snapshot['district_id']))
                ->filter(fn($driver)=>$this->unsuitable($driver,$report)===null)->count();
        }
        return $counts;
    }

    /** Returns a precise reason; offered seats reserve capacity until response/expiry. */
    public function unsuitable(Driver $driver, Report $report, bool $seatCheck=true): ?string
    {
        $trip=$report->trip_snapshot;
        if (!$trip || !$trip['district_id']) return 'لا يوجد مرجع حي مؤكد / No verified district reference';
        $date=CarbonImmutable::parse($report->unavailable_date);
        $driver->loadMissing(['user','vehicle','availabilities']);
        if ($driver->id===$report->driver_id || $driver->verification_status!=='approved' || !$driver->is_available || $driver->user?->status!=='active') return 'السائق غير متاح / Driver unavailable';
        if (!(int)$driver->vehicle?->seats) return 'سعة المركبة غير محددة / Vehicle capacity not configured';
        if (!$this->pricing()->servesDistrict($driver,$trip['district_id'])) return 'الحي مختلف / District mismatch';
        $slot=$driver->availabilities->first(fn($s)=>(int)$s->day_of_week===$date->dayOfWeek && $s->is_available);
        if (!$slot || substr($slot->start_time??'',0,5)!==$trip['departure'] || substr($slot->end_time??'',0,5)!==$trip['return']) return 'المواعيد مختلفة / Trip times differ';
        if (Report::where('driver_id',$driver->id)->whereDate('unavailable_date',$date)->where('status','!=','cancelled')->lockForUpdate()->get()->isNotEmpty()) return 'أبلغ السائق عن تعذره / Driver reported unavailability';
        $regular=Subscription::with(['schedules'=>fn($q)=>$q->lockForUpdate()])->where('driver_id',$driver->id)->whereIn('status',['accepted','active'])
            ->whereDate('start_date','<=',$date)->whereDate('end_date','>=',$date)->lockForUpdate()->get()->filter(fn($s)=>$this->usesDay($s,$date));
        foreach ($regular as $sub) {
            $s=$sub->schedules->first(fn($s)=>(int)$s->day_of_week===$date->dayOfWeek && $s->is_enabled);
            $input=$sub->pricing_snapshot['input_snapshot']??$sub->pricing_snapshot['input']??[];
            $regularDistrict=$input['district_id']??null;
            if (!$regularDistrict) {
                $probe=new Driver(['service_area'=>$sub->pickup_location]);
                $regularDistrict=$this->pricing()->servesDistrict($probe,$trip['district_id'])?$trip['district_id']:null;
            }
            if (!$s || substr($s->pickup_time,0,5)!==$trip['departure'] || substr($s->return_time,0,5)!==$trip['return']
                || $regularDistrict!==$trip['district_id']
                || $this->destinationKey($input['destination_id']??null,$sub->dropoff_location)!==$this->destinationKey($trip['destination_id'],$trip['destination']))
                return 'رحلة أخرى غير متوافقة / Conflicting committed trip';
        }
        $other=Report::where('backup_driver_id',$driver->id)->whereDate('unavailable_date',$date)->whereKeyNot($report->id)
            ->when($report->batch_id,fn($q)=>$q->where(fn($q)=>$q->whereNull('batch_id')->orWhere('batch_id','!=',$report->batch_id)))
            ->where(fn($q)=>$q->where('status','backup_found')->orWhere(fn($q)=>$q->where('status','offered')->where('offer_expires_at','>',now())))->lockForUpdate()->get();
        foreach ($other as $assignment) {
            $t=$assignment->trip_snapshot;
            if (!$t || $t['district_id']!==$trip['district_id'] || $t['departure']!==$trip['departure'] || $t['return']!==$trip['return']
                || $this->destinationKey($t['destination_id'],$t['destination'])!==$this->destinationKey($trip['destination_id'],$trip['destination']))
                return 'تغطية أخرى غير متوافقة / Conflicting replacement trip';
        }
        $needed=$this->members($report)->count();
        if ($seatCheck && $regular->count()+$other->count()+$needed>(int)$driver->vehicle->seats) return 'لا تكفي المقاعد لجميع المشتركات / Not enough passenger seats for the entire group';
        return null;
    }

    private function searchLocked(Report $report, ?int $preferred=null): void
    {
        if (in_array($report->status,['backup_found','resolved'],true) || $this->members($report)->contains('credit_status','settled')) return;
        if (!$report->trip_snapshot) {
            try { $report->trip_snapshot=$this->snapshot($report->subscription,CarbonImmutable::parse($report->unavailable_date)); }
            catch (ValidationException $e) { $this->noBackup($report); return; }
        }
        $deadline=CarbonImmutable::parse($report->trip_snapshot['date'].' '.$report->trip_snapshot['departure']);
        if ($deadline->lte(now())) { $this->noBackup($report); return; }
        // Latest response wins: a withdrawn confirmation becomes eligible for a new invitation.
        $tried=collect($report->offer_history??[])->filter(fn($offer)=>isset($offer['driver_id']))->keyBy('driver_id')
            ->filter(fn($offer)=>in_array($offer['result']??'', ['decline','expired','invalid','accept'],true))->pluck('driver_id')->all();
        $history=$report->offer_history??[];
        $expires=$deadline;
        $invited=false;
        $candidates=Driver::with(['user','vehicle','availabilities'])->where('verification_status','approved')->where('is_available',true)
            ->whereKeyNot($report->driver_id)->whereNotIn('id',$tried)->when($preferred,fn($q)=>$q->whereKey($preferred))->orderBy('id')->get();
        foreach ($candidates as $driver) {
            $driver=Driver::with(['user'=>fn($q)=>$q->lockForUpdate(),'vehicle'=>fn($q)=>$q->lockForUpdate(),'availabilities'=>fn($q)=>$q->lockForUpdate()])->whereKey($driver->id)->lockForUpdate()->firstOrFail();
            if ($this->unsuitable($driver,$report)) continue;
            $history[]=['driver_id'=>$driver->id,'offered_at'=>now()->toIso8601String(),'result'=>'pending'];
            $invited=true;
            $this->notify($driver->user_id,'طلب تغطية رحلة طارئة','Emergency coverage request',
                "طلب واحد لتغطية {$this->members($report)->count()} مشتركات. رحلة {$report->trip_snapshot['date']}، {$report->trip_snapshot['pickup']} إلى {$report->trip_snapshot['destination']}، {$report->trip_snapshot['departure']}–{$report->trip_snapshot['return']}. راجع الطوارئ للقبول أو الرفض قبل {$expires->format('H:i')}.",
                "One offer for {$this->members($report)->count()} students. Trip {$report->trip_snapshot['date']}, {$report->trip_snapshot['pickup']} to {$report->trip_snapshot['destination']}, {$report->trip_snapshot['departure']}–{$report->trip_snapshot['return']}. Accept or decline in Emergency before {$expires->format('H:i')}.");
        }
        if ($invited) {
            $this->updateGroup($report,['backup_driver_id'=>null,'status'=>'offered','offer_expires_at'=>$expires,
                'offer_history'=>$history,'credit_amount'=>null,'credit_status'=>null]);
            return;
        }
        if ($preferred) $this->fail('السائق المختار غير ملائم أو سبق أن رفض الطلب؛ لم يتم إسناد الرحلة.', 'The selected driver is unsuitable or already declined. No assignment was made.');
        $this->noBackup($report);
    }

    public function search(Report $report, ?int $preferred=null): void
    {
        DB::transaction(function()use($report,$preferred){
            $report=$this->leader($report);
            if ($report->status==='cancelled') $this->fail('البلاغ ملغى ولا يمكن إعادة البحث عنه.', 'This report is cancelled and cannot be searched again.');
            if ($report->trip_snapshot && CarbonImmutable::parse($report->trip_snapshot['date'].' '.$report->trip_snapshot['departure'])->lte(now()))
                $this->fail('بدأ موعد الرحلة؛ لا يمكن إرسال دعوات تغطية جديدة.', 'Departure has passed; new coverage invitations cannot be sent.');
            if ($report->status==='offered' && $report->offer_expires_at?->isFuture())
                $this->fail('يوجد عرض ساري ينتظر رد السائق.', 'A live offer is awaiting the driver response.');
            $this->searchLocked($report,$preferred);
        },3);
    }

    public function settle(Report $report, string $method, string $note): void
    {
        DB::transaction(function()use($report,$method,$note){
            $report=Report::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($report->status!=='unavailable' || $report->credit_status!=='pending'
                || CarbonImmutable::parse($report->unavailable_date)->endOfDay()->isFuture())
                $this->fail('تسوية التعويض متاحة بعد انتهاء يوم الرحلة غير المغطاة، ولمرة واحدة.', 'Settle a pending credit only after the uncovered service date has ended, once.');
            $paid=$report->subscription->payment?->status==='paid';
            if ($method==='refund' && !$paid) $this->fail('لا يمكن توثيق استرداد لاشتراك لم يسدد. سجّل تسوية رصيد موثقة بدلًا منه.', 'Cannot record a refund for an unpaid subscription. Document a credit adjustment instead.');
            $report->update(['credit_status'=>'settled','credit_note'=>$method.': '.$note,'credit_settled_at'=>now()]);
            $this->notify($report->subscription->student->user_id,'تم توثيق تسوية التعويض','Credit settlement recorded',
                "تم توثيق تسوية {$report->credit_amount} ريال لرحلة {$report->unavailable_date->toDateString()}. الطريقة والمرجع: {$method}: {$note}",
                "SAR {$report->credit_amount} settlement recorded for {$report->unavailable_date->toDateString()}. Method/reference: {$method}: {$note}");
        },3);
    }

    public function processDue(): int
    {
        // Historical reports are not retroactively assigned or credited by the scheduler.
        $ids=Report::whereNotNull('trip_snapshot')->where(fn($q)=>$q->where('status','searching')
            ->orWhere(fn($q)=>$q->where('status','offered')->where('offer_expires_at','<=',now())))
            ->selectRaw('MIN(id) as id')->groupByRaw("COALESCE(batch_id, CONCAT('legacy-', id))")->orderByRaw('MIN(id)')->limit(20)->get()->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function()use($id){
                $r=$this->leader(Report::findOrFail($id));
                if ($r->status==='offered' && $r->offer_expires_at?->lte(now())) {
                    $history=$r->offer_history??[];
                    foreach ($history as &$offer) if (($offer['result']??'')==='pending') $offer['result']='expired';
                    unset($offer);
                    $this->updateGroup($r,['status'=>'searching','backup_driver_id'=>null,'offer_expires_at'=>null,'offer_history'=>$history]);
                }
                if ($r->status==='searching') $this->searchLocked($r);
            },3);
        }
        return $ids->count();
    }

    /** Seats reserved by coverage are also enforced when accepting normal subscriptions. */
    public function coverageSeats(Driver $driver, Subscription $candidate, CarbonImmutable $date, Collection $cases): int
    {
        $daily=$cases->filter(fn($r)=>$r->unavailable_date->toDateString()===$date->toDateString());
        if ($daily->contains(fn($r)=>$r->driver_id===$driver->id && $r->status!=='cancelled'))
            return (int)$driver->vehicle->seats;
        $reports=$daily->filter(fn($r)=>$r->backup_driver_id===$driver->id && ($r->status==='backup_found' || ($r->status==='offered' && $r->offer_expires_at?->isFuture())));
        $slot=$candidate->schedules->first(fn($s)=>(int)$s->day_of_week===$date->dayOfWeek && $s->is_enabled);
        foreach ($reports as $r) {
            $t=$r->trip_snapshot;
            if (!$t || !$slot || substr($slot->pickup_time??'',0,5)!==$t['departure'] || substr($slot->return_time??'',0,5)!==$t['return']
                || $this->destinationKey($candidate->pricing_snapshot['input_snapshot']['destination_id']??null,$candidate->dropoff_location??'')!==$this->destinationKey($t['destination_id'],$t['destination']))
                return (int)$driver->vehicle->seats;
        }
        return $reports->count();
    }

    public function protectCoverageTimes(Driver $driver, array $data): void
    {
        $cases=Report::where('backup_driver_id',$driver->id)->whereDate('unavailable_date','>=',today())
            ->where(fn($q)=>$q->where('status','backup_found')->orWhere(fn($q)=>$q->where('status','offered')->where('offer_expires_at','>',now())))->get();
        foreach ($cases as $case) {
            $t=$case->trip_snapshot;
            if (!$t) continue;
            $day=$case->unavailable_date->dayOfWeek; $row=$data['days'][$day]??null;
            if (!$row || $row['start']!==$t['departure'] || $row['end']!==$t['return'])
                $this->fail('لديك طلب أو التزام تغطية طارئة بهذه المواعيد. عالج التغطية قبل تغييرها.', 'An emergency offer or confirmed coverage uses these times. Resolve coverage before changing them.');
        }
    }
}
