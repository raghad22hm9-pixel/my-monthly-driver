<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Review extends Model {
    protected $guarded = [];
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function driver(): BelongsTo { return $this->belongsTo(Driver::class); }
}
