<?php
/*
 * File name: ImageUploadService.php
 * Last modified: 2024.02.11
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Storage;

/**
 * Service for handling service image uploads with validation, compression, and conversion
 * Implements Requirements 3.6, 3.7, 21.1, 21.2, 21.3 from Milestone 2
 */
class ImageUploadService
{
    /**
     * Validate service image file
     * 
     * Requirement 3.6: Validate file format (JPEG, PNG, WebP)
     * Requirement 3.7: Validate file size maximum 5MB per image
     * 
     * @param UploadedFile $file
     * @return bool
     * @throws ValidationException
     */
    public function validateServiceImage(UploadedFile $file): bool
    {
        $validator = Validator::make(
            ['file' => $file],
            [
                'file' => [
                    'required',
                    'file',
                    'image',
                    'mimes:jpeg,jpg,png,webp',
                    'max:5120', // 5MB in kilobytes
                ]
            ],
            [
                'file.image' => 'The file must be an image.',
                'file.mimes' => 'The image must be a file of type: JPEG, PNG, or WebP.',
                'file.max' => 'The image file size must not exceed 5MB.',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return true;
    }

    /**
     * Process and compress image
     * 
     * Requirement 21.1: Compress images to max 1920x1080 resolution
     * Requirement 21.3: Convert images to WebP format
     * 
     * @param UploadedFile $file
     * @param string $path
     * @return string Path to processed image
     */
    public function processImage(UploadedFile $file, string $path = 'services'): string
    {
        // Load the image
        $image = Image::make($file);

        // Get original dimensions
        $width = $image->width();
        $height = $image->height();

        // Compress to max 1920x1080 while maintaining aspect ratio
        if ($width > 1920 || $height > 1080) {
            $image->resize(1920, 1080, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }

        // Generate unique filename
        $filename = uniqid() . '_' . time() . '.webp';
        $fullPath = $path . '/' . $filename;

        // Convert to WebP and save
        $image->encode('webp', 85); // 85% quality
        Storage::disk('public')->put($fullPath, (string) $image);

        return $fullPath;
    }

    /**
     * Generate thumbnail for image
     * 
     * Requirement 21.2: Generate thumbnails at 400x300
     * 
     * @param UploadedFile $file
     * @param string $path
     * @return string Path to thumbnail
     */
    public function generateThumbnail(UploadedFile $file, string $path = 'services/thumbnails'): string
    {
        // Load the image
        $image = Image::make($file);

        // Resize to 400x300 maintaining aspect ratio
        $image->fit(400, 300, function ($constraint) {
            $constraint->upsize();
        });

        // Generate unique filename
        $filename = 'thumb_' . uniqid() . '_' . time() . '.webp';
        $fullPath = $path . '/' . $filename;

        // Convert to WebP and save
        $image->encode('webp', 85); // 85% quality
        Storage::disk('public')->put($fullPath, (string) $image);

        return $fullPath;
    }

    /**
     * Process image with thumbnail generation
     * 
     * @param UploadedFile $file
     * @return array ['image' => path, 'thumbnail' => path]
     */
    public function processImageWithThumbnail(UploadedFile $file): array
    {
        $imagePath = $this->processImage($file);
        $thumbnailPath = $this->generateThumbnail($file);

        return [
            'image' => $imagePath,
            'thumbnail' => $thumbnailPath,
        ];
    }

    /**
     * Get allowed MIME types for service images
     * 
     * @return array
     */
    public function getAllowedMimeTypes(): array
    {
        return [
            'image/jpeg',
            'image/png',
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
        return 5 * 1024 * 1024; // 5MB
    }

    /**
     * Get allowed file extensions
     * 
     * @return array
     */
    public function getAllowedExtensions(): array
    {
        return ['jpeg', 'jpg', 'png', 'webp'];
    }

    /**
     * Get maximum image dimensions
     * 
     * @return array ['width' => int, 'height' => int]
     */
    public function getMaxDimensions(): array
    {
        return [
            'width' => 1920,
            'height' => 1080,
        ];
    }

    /**
     * Get thumbnail dimensions
     * 
     * @return array ['width' => int, 'height' => int]
     */
    public function getThumbnailDimensions(): array
    {
        return [
            'width' => 400,
            'height' => 300,
        ];
    }
}
