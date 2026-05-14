<?php
/*
 * File name: ProviderDocument.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ProviderDocument
 * @package App\Models
 *
 * @property integer id
 * @property integer provider_id
 * @property string document_type
 * @property string file_path
 * @property string status
 * @property string original_filename
 * @property integer file_size
 * @property string mime_type
 */
class ProviderDocument extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'provider_documents';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'provider_id',
        'document_type',
        'file_path',
        'status',
        'original_filename',
        'file_size',
        'mime_type',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'provider_id' => 'integer',
        'file_size' => 'integer',
    ];

    /**
     * Get the provider that owns this document.
     *
     * @return BelongsTo
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(EProvider::class, 'provider_id');
    }

    /**
     * Get the download URL for this document.
     * This will be used to generate signed URLs for secure access.
     *
     * @return string
     */
    public function getDownloadUrlAttribute(): string
    {
        return route('admin.documents.download', $this->id);
    }
}
