<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * RegistrationSession Model
 * 
 * Stores temporary registration data during the 4-step verification process.
 * Sessions expire after 24 hours.
 * 
 * Task: 1.2 - Create RegistrationSession model
 */
class RegistrationSession extends Model
{
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'user_id',
        'type', // 'customer' or 'vendor'
        'first_name',
        'last_name',
        'email',
        'password_hash',
        'date_of_birth',
        'gender',
        'postal_code',
        'country_code',
        'phone_number',
        'email_otp',
        'email_otp_expires_at',
        'email_otp_attempts',
        'phone_otp',
        'phone_otp_expires_at',
        'phone_otp_attempts',
        'current_step',
        'email_verified_at',
        'phone_verified_at',
        'expires_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'email_otp_expires_at' => 'datetime',
        'phone_otp_expires_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationship to User model
     * 
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    /**
     *  Relationship to EProvider model
     * 
     */
    public function provider()
    {
        return $this->hasOne(EProvider::class, 'registration_id');
    } 



    /**
     * Check if the registration session has expired
     * 
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->expires_at && now()->isAfter($this->expires_at);
    }

    /**
     * Check if email OTP has expired
     * 
     * @return bool
     */
    public function isEmailOtpExpired(): bool
    {
        return !$this->email_otp_expires_at || now()->isAfter($this->email_otp_expires_at);
    }

    /**
     * Check if phone OTP has expired
     * 
     * @return bool
     */
    public function isPhoneOtpExpired(): bool
    {
        return !$this->phone_otp_expires_at || now()->isAfter($this->phone_otp_expires_at);
    }

    /**
     * Check if email OTP attempts exceeded
     * 
     * @return bool
     */
    public function hasExceededEmailOtpAttempts(): bool
    {
        return $this->email_otp_attempts >= 3;
    }

    /**
     * Check if phone OTP attempts exceeded
     * 
     * @return bool
     */
    public function hasExceededPhoneOtpAttempts(): bool
    {
        return $this->phone_otp_attempts >= 3;
    }

    /**
     * Increment email OTP attempts
     * 
     * @return void
     */
    public function incrementEmailOtpAttempts(): void
    {
        $this->increment('email_otp_attempts');
    }

    /**
     * Increment phone OTP attempts
     * 
     * @return void
     */
    public function incrementPhoneOtpAttempts(): void
    {
        $this->increment('phone_otp_attempts');
    }

    /**
     * Reset email OTP attempts
     * 
     * @return void
     */
    public function resetEmailOtpAttempts(): void
    {
        $this->update(['email_otp_attempts' => 0]);
    }

    /**
     * Reset phone OTP attempts
     * 
     * @return void
     */
    public function resetPhoneOtpAttempts(): void
    {
        $this->update(['phone_otp_attempts' => 0]);
    }

    /**
     * Check if can resend email OTP
     * 
     * @return bool
     */
    public function canResendEmailOtp(): bool
    {
        return $this->hasExceededEmailOtpAttempts() || 
               ($this->email_otp_expires_at && now()->diffInMinutes($this->email_otp_expires_at) <= -9);
    }

    /**
     * Check if can resend phone OTP
     * 
     * @return bool
     */
    public function canResendPhoneOtp(): bool
    {
        return $this->hasExceededPhoneOtpAttempts() || 
               ($this->phone_otp_expires_at && now()->diffInMinutes($this->phone_otp_expires_at) <= -9);
    }

    /**
     * Get remaining time for email OTP in seconds
     * 
     * @return int
     */
    public function getEmailOtpRemainingSeconds(): int
    {
        if (!$this->email_otp_expires_at) {
            return 0;
        }
        
        $remaining = now()->diffInSeconds($this->email_otp_expires_at, false);
        return max(0, $remaining);
    }

    /**
     * Get remaining time for phone OTP in seconds
     * 
     * @return int
     */
    public function getPhoneOtpRemainingSeconds(): int
    {
        if (!$this->phone_otp_expires_at) {
            return 0;
        }
        
        $remaining = now()->diffInSeconds($this->phone_otp_expires_at, false);
        return max(0, $remaining);
    }

    /**
     * Scope: Get non-expired sessions
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Scope: Get expired sessions
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Scope: Get sessions by email
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $email
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByEmail($query, string $email)
    {
        return $query->where('email', $email);
    }

    /**
     * Scope: Get sessions at specific step
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $step
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAtStep($query, string $step)
    {
        return $query->where('current_step', $step);
    }
}
