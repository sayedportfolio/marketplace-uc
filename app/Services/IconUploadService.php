<?php
/*
 * File name: IconUploadService.php
 * Last modified: 2024.02.11
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Service for handling category icon uploads with validation
 * Implements Requirements 1.6, 1.7, 21.1, and 21.3 from Milestone 2
 */
class IconUploadService
{
    /**
     * Validate category icon file
     * 
     * Requirement 1.6: Validate file format (JPEG, PNG, SVG, WebP)
     * Requirement 1.7: Validate file size maximum 2MB
     * 
     * @param UploadedFile $file
     * @return bool
     * @throws ValidationException
     */
    public function validateCategoryIcon(UploadedFile $file): bool
    {
        $validator = Validator::make(
            ['file' => $file],
            [
                'file' => [
                    'required',
                    'file',
                    'mimes:jpeg,jpg,png,svg,webp',
                    'max:2048', // 2MB in kilobytes
                ]
            ],
            [
                'file.mimes' => 'The icon must be a file of type: JPEG, PNG, SVG, or WebP.',
                'file.max' => 'The icon file size must not exceed 2MB.',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return true;
    }

    /**
     * Generate unique filename for uploaded icon
     * 
     * Requirement 14.2: Generate unique filenames to prevent collisions
     * Requirement 21.1: Ensure fast response times
     * 
     * @param UploadedFile $file
     * @return string
     */
    public function generateUniqueFilename(UploadedFile $file): string
    {
        // Get the original file extension
        $extension = $file->getClientOriginalExtension();
        
        // Generate a unique filename using timestamp and random string
        // Format: icon_YYYYMMDD_HHMMSS_randomstring.ext
        $timestamp = now()->format('Ymd_His');
        $randomString = bin2hex(random_bytes(8)); // 16 character random string
        
        return "icon_{$timestamp}_{$randomString}.{$extension}";
    }

    /**
     * Get allowed MIME types for category icons
     * 
     * @return array
     */
    public function getAllowedMimeTypes(): array
    {
        return [
            'image/jpeg',
            'image/png',
            'image/svg+xml',
            'image/webp',
        ];
    }

    /**
     * Get maximum file size in bytes
     * 
     * @return int
     */
    public function getMaxFileSize(): int
    {
        return 2 * 1024 * 1024; // 2MB
    }

    /**
     * Get allowed file extensions
     * 
     * @return array
     */
    public function getAllowedExtensions(): array
    {
        return ['jpeg', 'jpg', 'png', 'svg', 'webp'];
    }
}
