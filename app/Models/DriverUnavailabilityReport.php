<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DriverUnavailabilityReport extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['unavailable_date'=>'date', 'trip_snapshot'=>'array', 'offer_history'=>'array', 'offer_expires_at'=>'datetime', 'responded_at'=>'datetime', 'credit_amount'=>'decimal:2', 'credit_settled_at'=>'datetime']; }
    public function hasPendingInvitation(int $driverId): bool
    {
        return $this->status==='offered' && $this->trip_snapshot
            && \Carbon\CarbonImmutable::parse($this->trip_snapshot['date'].' '.$this->trip_snapshot['departure'])->isFuture()
            && collect($this->offer_history??[])->contains(fn($offer)=>($offer['driver_id']??null)===$driverId && ($offer['result']??'')==='pending');
    }
    public function driver() { return $this->belongsTo(Driver::class); }
    public function hasDeclinedInvitation(int $driverId): bool
    {
        $offer=collect($this->offer_history??[])->last(fn($offer)=>($offer['driver_id']??null)===$driverId);
        return ($offer['result']??null)==='decline';
    }
    public function canUndoDecline(int $driverId): bool
    {
        return $this->hasDeclinedInvitation($driverId) && in_array($this->status,['offered','searching','unavailable'],true)
            && $this->trip_snapshot && \Carbon\CarbonImmutable::parse($this->trip_snapshot['date'].' '.$this->trip_snapshot['departure'])->isFuture();
    }
    public function subscription() { return $this->belongsTo(Subscription::class); }
    public function backupDriver() { return $this->belongsTo(Driver::class, 'backup_driver_id'); }
}
