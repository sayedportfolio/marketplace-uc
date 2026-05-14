<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ProviderRejection
 * @package App\Models
 * 
 * Tracks rejection history for e-providers
 * Maintains audit trail of all rejection attempts
 * 
 * @property int $id
 * @property int $provider_id
 * @property int $rejected_by_user_id
 * @property string $rejection_reason
 * @property \Carbon\Carbon $rejected_at
 * @property \Carbon\Carbon|null $resubmitted_at
 * @property string $status
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class ProviderRejection extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'provider_rejections';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'provider_id',
        'rejected_by_user_id',
        'rejection_reason',
        'rejected_at',
        'resubmitted_at',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'provider_id' => 'integer',
        'rejected_by_user_id' => 'integer',
        'rejection_reason' => 'string',
        'rejected_at' => 'datetime',
        'resubmitted_at' => 'datetime',
        'status' => 'string',
    ];

    /**
     * Get the provider that was rejected.
     *
     * @return BelongsTo
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(EProvider::class, 'provider_id');
    }

    /**
     * Get the admin user who rejected the provider.
     *
     * @return BelongsTo
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_user_id');
    }

    /**
     * Scope: Filter pending rejections (awaiting resubmission).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope: Filter resubmitted rejections.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeResubmitted($query)
    {
        return $query->where('status', 'resubmitted');
    }

    /**
     * Scope: Filter resolved rejections (approved after resubmission).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    /**
     * Mark rejection as resubmitted.
     *
     * @return bool
     */
    public function markAsResubmitted(): bool
    {
        $this->status = 'resubmitted';
        $this->resubmitted_at = now();
        return $this->save();
    }

    /**
     * Mark rejection as resolved (approved after resubmission).
     *
     * @return bool
     */
    public function markAsResolved(): bool
    {
        $this->status = 'resolved';
        return $this->save();
    }

    /**
     * Get human-readable status text.
     *
     * @return string
     */
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Awaiting Resubmission',
            'resubmitted' => 'Resubmitted',
            'resolved' => 'Resolved (Approved)',
            default => 'Unknown',
        };
    }

    /**
     * Get days since rejection.
     *
     * @return int
     */
    public function getDaysSinceRejectionAttribute(): int
    {
        return $this->rejected_at->diffInDays(now());
    }
}
