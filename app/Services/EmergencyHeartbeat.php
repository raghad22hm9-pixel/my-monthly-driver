<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/** Uses existing authenticated activity updates; no external worker or OS task. */
class EmergencyHeartbeat
{
    public function tick(): void
    {
        if (Cache::has('emergency-heartbeat-throttle')) return;
        $lock=Cache::lock('emergency-heartbeat-lock',60);
        if (!$lock->get()) return;
        try {
            if (Cache::has('emergency-heartbeat-throttle')) return;
            Cache::put('emergency-heartbeat-throttle',true,15);
            app(EmergencyReplacement::class)->processDue();
        } catch (\Throwable $error) {
            report($error); // Preserve the activity response and log failures for diagnosis.
        } finally {
            $lock->release();
        }
    }
}
