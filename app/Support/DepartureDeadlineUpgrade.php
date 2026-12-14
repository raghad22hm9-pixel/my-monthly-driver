<?php
namespace App\Support;

use App\Models\{Driver,DriverUnavailabilityReport as Report};
use App\Services\EmergencyReplacement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** One-time transition of future requests from the old 30-minute policy. */
class DepartureDeadlineUpgrade
{
    public function run(): int
    {
        $ids=Report::whereNotNull('trip_snapshot')->whereIn('status',['offered','unavailable'])
            ->selectRaw('MIN(id) AS id')->groupByRaw("COALESCE(batch_id, CONCAT('legacy-',id))")->pluck('id');
        $changed=0;
        foreach($ids as $id)$changed+=DB::transaction(function()use($id){
            $leader=Report::whereKey($id)->lockForUpdate()->firstOrFail();
            $trip=$leader->trip_snapshot;
            if(!$trip || empty($trip['date']) || empty($trip['departure']))return 0;
            $departure=CarbonImmutable::parse($trip['date'].' '.$trip['departure']);
            if($departure->lte(now()) || !in_array($leader->status,['offered','unavailable'],true))return 0;
            $members=$leader->batch_id?Report::where('batch_id',$leader->batch_id)->orderBy('id')->lockForUpdate()->get():collect([$leader]);
            if($members->contains('credit_status','settled'))return 0;
            $history=$leader->offer_history??[];
            if($leader->status==='unavailable'){
                $latest=collect($history)->reverse()->unique('driver_id')->filter(fn($entry)=>($entry['result']??'')==='expired');
                $added=false;
                foreach($latest as $entry){
                    $driver=Driver::whereKey($entry['driver_id'])->lockForUpdate()->first();
                    if(!$driver || app(EmergencyReplacement::class)->unsuitable($driver,$leader)!==null)continue;
                    $history[]=['driver_id'=>$driver->id,'offered_at'=>now()->toIso8601String(),'result'=>'pending','policy_updated'=>'until_departure'];
                    $added=true;
                }
                if(!$added)return 0;
            }
            foreach($members as $member)$member->update(['status'=>'offered','offer_expires_at'=>$departure,'offer_history'=>$history,'credit_amount'=>null,'credit_status'=>null]);
            return 1;
        },3);
        return $changed;
    }
}
