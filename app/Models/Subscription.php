<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Subscription extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['pricing_snapshot'=>'array','priced_at'=>'datetime','period_amount'=>'decimal:2','start_date'=>'date','end_date'=>'date','responded_at'=>'datetime','distance_km'=>'decimal:2','monthly_price'=>'decimal:2']; }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function driver(): BelongsTo { return $this->belongsTo(Driver::class); }
    public function schedules(): HasMany { return $this->hasMany(SubscriptionSchedule::class)->orderBy('day_of_week'); }
    public function payment(): HasOne { return $this->hasOne(Payment::class)->latestOfMany(); }
    public function review(): HasOne { return $this->hasOne(Review::class); }
}
