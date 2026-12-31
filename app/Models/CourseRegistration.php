<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseRegistration extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'course_class_id',
        'wave_id',
        'wave_name',
        'registration_number',
        'purchase_type',
        'meeting_count',
        'subtotal_amount',
        'registration_fee_amount',
        'merchandise_items',
        'merchandise_amount',
        'total_amount',
        'status',
        'tata_tertib_disk',
        'tata_tertib_path',
        'tata_tertib_name',
        'tata_tertib_status',
        'tata_tertib_note',
        'surat_pernyataan_disk',
        'surat_pernyataan_path',
        'surat_pernyataan_name',
        'surat_pernyataan_status',
        'surat_pernyataan_note',
        'reviewed_by',
        'reviewed_at',
        'admin_note',
        'bank_account_id',
        'payment_proof_disk',
        'payment_proof_path',
        'payment_proof_name',
        'payment_sender_name',
        'payment_bank_name',
        'payment_transferred_at',
        'payment_submitted_at',
        'payment_verified_by',
        'payment_verified_at',
        'payment_note',
    ];

    protected function casts(): array
    {
        return [
            'meeting_count' => 'integer',
            'subtotal_amount' => 'integer',
            'registration_fee_amount' => 'integer',
            'merchandise_items' => 'array',
            'merchandise_amount' => 'integer',
            'total_amount' => 'integer',
            'reviewed_at' => 'datetime',
            'payment_transferred_at' => 'date',
            'payment_submitted_at' => 'datetime',
            'payment_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CourseRegistrationItem::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function paymentVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function needsRevision(): bool
    {
        return $this->status === 'needs_revision';
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === 'awaiting_payment';
    }
}
