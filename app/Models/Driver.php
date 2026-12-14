<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class Driver extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'verification_status',
        'verification_note',
        'verified_at',
        'service_area',
        'availability',
        'service_description',
        'driver_photo_path',
        'photo_url',
        'is_available',
        'id_document_path',
        'driving_license_path',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class);
    }

    protected function vehicleType(): Attribute { return Attribute::get(fn () => $this->vehicle?->type); }
    protected function vehicleModel(): Attribute { return Attribute::get(fn () => $this->vehicle?->model); }
    protected function vehicleYear(): Attribute { return Attribute::get(fn () => $this->vehicle?->year); }
    protected function plateNumber(): Attribute { return Attribute::get(fn () => $this->vehicle?->plate_number); }
    protected function vehicleColor(): Attribute { return Attribute::get(fn () => $this->vehicle?->color); }
    protected function vehicleSeats(): Attribute { return Attribute::get(fn () => $this->vehicle?->seats); }
    protected function vehiclePhotoPath(): Attribute { return Attribute::get(fn () => $this->vehicle?->photo_path); }
    protected function vehicleRegistrationPath(): Attribute { return Attribute::get(fn () => $this->vehicle?->registration_path); }

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->driver_photo_path && Storage::disk('local')->exists($this->driver_photo_path)) {
                return route('drivers.photo', ['driver'=>$this,'v'=>substr(hash('sha256',$this->driver_photo_path),0,12)]);
            }

            return $this->getRawOriginal('photo_url') ?: asset('images/driver-placeholder.svg');
        });
    }

    protected function rating(): Attribute
    {
        return Attribute::get(fn () => round((float) (
            array_key_exists('reviews_avg_rating',$this->getAttributes())
                ? $this->getAttribute('reviews_avg_rating')
                : ($this->relationLoaded('reviews') ? $this->reviews->avg('rating') : $this->reviews()->avg('rating'))
        ), 1));
    }

    protected function reviewsCount(): Attribute
    {
        return Attribute::get(fn ($value) => (int) (
            $value ?? ($this->relationLoaded('reviews') ? $this->reviews->count() : $this->reviews()->count())
        ));
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function availabilities(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DriverAvailability::class)->orderBy('day_of_week');
    }

    public function unavailabilityReports(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DriverUnavailabilityReport::class);
    }
}
