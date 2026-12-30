<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    use HasUuids;

    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'category',
        'last_modified_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'last_modified_at' => 'integer',
        ];
    }
}
