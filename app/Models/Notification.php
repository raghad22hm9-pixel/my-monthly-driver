<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Notification extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['read_at'=>'datetime', 'translations'=>'array']; }
    public function localized(string $field, string $language): string { return $this->translations[$language][$field] ?? $this->{$field}; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
