<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'full_name',
        'father_name',
        'mother_name',
        'parent_phone',
        'participant_phone',
        'address',
        'photo_disk',
        'photo_path',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null
            && trim($this->full_name) !== ''
            && trim($this->father_name) !== ''
            && trim($this->mother_name) !== ''
            && trim($this->parent_phone) !== ''
            && trim($this->participant_phone) !== ''
            && trim($this->address) !== ''
            && $this->photo_path !== null
            && trim($this->photo_path) !== '';
    }
}
