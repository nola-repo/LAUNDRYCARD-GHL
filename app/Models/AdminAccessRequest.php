<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminAccessRequest extends Model
{
    use HasFactory;

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const DECLINED = 'declined';

    protected $fillable = [
        'name',
        'email',
        'reason',
        'status',
        'email_verified_at',
        'verification_token_hash',
        'verification_expires_at',
        'admin_notified_at',
        'receipt_email_sent_at',
        'reviewed_by',
        'reviewed_at',
        'decision_note',
        'setup_token_hash',
        'setup_expires_at',
        'account_activated_at',
        'decision_email_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verification_expires_at' => 'datetime',
            'admin_notified_at' => 'datetime',
            'receipt_email_sent_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'setup_expires_at' => 'datetime',
            'account_activated_at' => 'datetime',
            'decision_email_sent_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isAwaitingReview(): bool
    {
        return $this->status === self::PENDING && $this->email_verified_at !== null;
    }
}
