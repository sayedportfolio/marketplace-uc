<?php
/*
 * File name: DocumentService.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Services;

use App\Models\EProvider;
use App\Models\ProviderDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Service for handling document uploads and management
 */
class DocumentService
{
    /**
     * Upload a document for a provider
     *
     * @param EProvider $provider
     * @param UploadedFile $file
     * @param string $documentType
     * @return ProviderDocument
     * @throws ValidationException
     */
    public function uploadDocument(EProvider $provider, UploadedFile $file, string $documentType): ProviderDocument
    {
        // Validate file
        if (!$this->validateFile($file)) {
            throw ValidationException::withMessages([
                'file' => ['Invalid file format or size. Only PDF, JPEG, and PNG files up to 5MB are allowed.']
            ]);
        }

        // Scan for malware
        if (!$this->scanForMalware($file)) {
            throw ValidationException::withMessages([
                'file' => ['File failed security scan. Please try a different file.']
            ]);
        }

        // Get file info before storing (temp file will be deleted after storage)
        $originalFilename = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        $mimeType = $file->getMimeType();

        // Store using Spatie Media Library
        $media = $provider->addMedia($file)
            ->toMediaCollection('documents', 'private');

        // Create document record
        $document = ProviderDocument::create([
            'provider_id' => $provider->id,
            'document_type' => $documentType,
            'file_path' => $media->getPath(),
            'status' => 'pending',
            'original_filename' => $originalFilename,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
        ]);

        // Log upload
        Log::info('Document uploaded', [
            'provider_id' => $provider->id,
            'document_id' => $document->id,
            'document_type' => $documentType,
            'file_size' => $fileSize,
        ]);

        return $document;
    }

    /**
     * Validate uploaded file
     *
     * @param UploadedFile $file
     * @return bool
     */
    public function validateFile(UploadedFile $file): bool
    {
        // Check file size (max 5MB)
        $maxSize = 5 * 1024 * 1024; // 5MB in bytes
        if ($file->getSize() > $maxSize) {
            return false;
        }

        // Check MIME type
        $allowedMimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ];

        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            return false;
        }

        // Check file extension
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, $allowedExtensions)) {
            return false;
        }

        return true;
    }

    /**
     * Scan file for malware
     * 
     * @param UploadedFile $file
     * @return bool
     */
    public function scanForMalware(UploadedFile $file): bool
    {
        // For now, implement basic checks
        // In production, integrate with antivirus service like ClamAV
        
        // Check if file is actually readable
        if (!$file->isValid()) {
            return false;
        }

        // Basic file content validation
        $content = file_get_contents($file->getRealPath());
        
        // Check for suspicious patterns (basic implementation)
        $suspiciousPatterns = [
            '<?php',
            '<script',
            'eval(',
            'base64_decode',
            'exec(',
            'system(',
            'shell_exec',
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (stripos($content, $pattern) !== false) {
                Log::warning('Suspicious content detected in uploaded file', [
                    'filename' => $file->getClientOriginalName(),
                    'pattern' => $pattern,
                ]);
                return false;
            }
        }

        return true;
    }

    /**
     * Get a document with temporary signed URL
     *
     * @param ProviderDocument $document
     * @return string
     */
    public function getDocument(ProviderDocument $document): string
    {
        // Get the media item
        $media = $document->provider->getMedia('documents')
            ->where('id', $document->id)
            ->first();

        if (!$media) {
            // Fallback to direct file path
            return Storage::disk('private')->temporaryUrl(
                $document->file_path,
                now()->addHour()
            );
        }

        // Generate signed URL valid for 1 hour
        return $media->getTemporaryUrl(now()->addHour());
    }

    /**
     * Delete a document
     *
     * @param ProviderDocument $document
     * @return bool
     */
    public function deleteDocument(ProviderDocument $document): bool
    {
        try {
            // Delete the media file
            $media = $document->provider->getMedia('documents')
                ->where('id', $document->id)
                ->first();

            if ($media) {
                $media->delete();
            }

            // Delete the document record
            $document->delete();

            Log::info('Document deleted', [
                'document_id' => $document->id,
                'provider_id' => $document->provider_id,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to delete document', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Clean up rejected vendor documents older than 90 days
     *
     * @return int Number of documents deleted
     */
    public function cleanupRejectedDocuments(): int
    {
        $cutoffDate = now()->subDays(90);
        
        $documents = ProviderDocument::whereHas('provider', function ($query) {
                $query->where('verification_status', 'rejected');
            })
            ->where('created_at', '<', $cutoffDate)
            ->get();

        $count = 0;
        foreach ($documents as $document) {
            if ($this->deleteDocument($document)) {
                $count++;
            }
        }

        Log::info('Cleaned up rejected documents', [
            'count' => $count,
            'cutoff_date' => $cutoffDate->toDateString(),
        ]);

        return $count;
    }
}

