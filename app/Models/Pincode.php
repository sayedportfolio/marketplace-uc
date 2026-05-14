<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pincode extends Model
{
    use HasFactory;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'pincode',
        'area_name',
        'city',
        'district',
        'state',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the providers that serve this pincode.
     */
    public function providers()
    {
        return $this->belongsToMany(EProvider::class, 'provider_pincodes', 'pincode_id', 'provider_id')
            ->withTimestamps();
    }

    /**
     * Scope a query to only include active pincodes.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the provider count for this pincode.
     *
     * @return int
     */
    public function getProviderCountAttribute()
    {
        return $this->providers()->count();
    }
}
