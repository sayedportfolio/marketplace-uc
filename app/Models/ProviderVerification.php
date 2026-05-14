<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderVerification extends Model
{
    use HasFactory;

    protected $table = 'provider_verifications';

    protected $fillable = [
        'provider_id',
        'reference_id',
        'persona_account_id',
        'persona_inquiry_id',
        'verification_url',
        'status',
        'verification_method',
        'manually_verified_by',
        'persona_payload',
        'submitted_at',
        'verified_at'
    ];

    protected $casts = [
        'persona_payload' => 'array',
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime'
    ];

    /**
     * Relation with EProvider
     */
    public function eProvider()
    {
        return $this->belongsTo(EProvider::class, 'provider_id');
    }
}
