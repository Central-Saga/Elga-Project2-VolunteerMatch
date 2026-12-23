<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'campus_id',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'campus_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}
