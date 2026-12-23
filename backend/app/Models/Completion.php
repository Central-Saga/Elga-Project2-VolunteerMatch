<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Completion extends Model
{
    protected $fillable = [
        'application_id',
        'status',
        'total_hours',
        'confirmed_at',
        'notes',
    ];

    protected $casts = [
        'application_id' => 'integer',
        'total_hours' => 'decimal:2',
        'confirmed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Completion $completion): void {
            if ($completion->total_hours !== null && bccomp((string) $completion->total_hours, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'total_hours' => ['Total hours must be greater than zero.'],
                ]);
            }
        });
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
