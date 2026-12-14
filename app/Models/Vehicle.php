<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    protected $fillable = [
        'pricing_profile_id', 'driver_id', 'type', 'model', 'year', 'plate_number',
        'color', 'seats', 'photo_path', 'registration_path',
    ];

    protected function casts(): array
    {
        return ['year' => 'integer', 'seats' => 'integer'];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
