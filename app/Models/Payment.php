<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Payment extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['amount'=>'decimal:2','received_amount'=>'decimal:2','paid_at'=>'datetime']; }
    public function getReceivedAttribute(): float { return (float)($this->received_amount ?? ($this->status==='paid'?$this->amount:0)); }
    public function getRemainingAttribute(): float { return max(0,round((float)$this->amount-$this->received,2)); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
}
