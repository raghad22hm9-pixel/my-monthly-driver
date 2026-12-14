<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DriverAvailability extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['is_available'=>'boolean']; }
    public function driver() { return $this->belongsTo(Driver::class); }
}
