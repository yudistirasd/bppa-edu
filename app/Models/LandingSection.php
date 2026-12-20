<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingSection extends Model
{
    use HasUuids;

    protected $fillable = [
        'key',
        'payload',
        'is_visible',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'is_visible' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
