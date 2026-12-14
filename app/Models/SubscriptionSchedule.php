<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SubscriptionSchedule extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['day_of_week'=>'integer','is_enabled'=>'boolean']; }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
}
