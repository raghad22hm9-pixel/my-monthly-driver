<?php

namespace App\Support;

use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NextTrip
{
    public static function select(Collection $subscriptions): array
    {
        $nearest = $subscriptions->map(fn (Subscription $subscription) => [
            'subscription'=>$subscription, 'trip'=>self::forSubscription($subscription),
        ])->filter(fn ($item) => $item['trip'] !== null)
            ->sortBy(fn ($item) => $item['trip']['time']->timestamp)->first();

        return $nearest ?? ['subscription'=>$subscriptions->first(), 'trip'=>null];
    }

    public static function forSubscription(?Subscription $subscription): ?array
    {
        if (! $subscription || ! in_array($subscription->status, ['accepted', 'active'], true)) return null;

        $now = now('Asia/Riyadh');
        $start = $now->copy()->startOfDay()->max($subscription->start_date->copy()->startOfDay());
        $end = $subscription->end_date->copy()->endOfDay();
        if ($start->greaterThan($end)) return null;
        $coverage=\App\Models\DriverUnavailabilityReport::with('backupDriver.user')->where('subscription_id',$subscription->id)
            ->whereNotNull('trip_snapshot')->where('status','!=','cancelled')->whereBetween('unavailable_date',[$start->toDateString(),$start->copy()->addDays(7)->toDateString()])
            ->get()->keyBy(fn($case)=>$case->unavailable_date->toDateString());

        for ($offset = 0; $offset <= 7; $offset++) {
            $date = $start->copy()->addDays($offset);
            if ($date->greaterThan($end)) break;
            $schedule = $subscription->schedules->first(fn ($item) => $item->is_enabled && (int) $item->day_of_week === $date->dayOfWeek);
            if (! $schedule) continue;
            $pickup = Carbon::parse($date->toDateString().' '.$schedule->pickup_time, 'Asia/Riyadh');
            $return = Carbon::parse($date->toDateString().' '.$schedule->return_time, 'Asia/Riyadh');
            $case=$coverage->get($date->toDateString());
            if ($pickup->greaterThan($now)) return ['date'=>$date, 'time'=>$pickup, 'schedule'=>$schedule, 'direction'=>'outbound', 'emergency'=>$case];
            if ($return->greaterThan($now)) return ['date'=>$date, 'time'=>$return, 'schedule'=>$schedule, 'direction'=>'return', 'emergency'=>$case];
        }
        return null;
    }
}
