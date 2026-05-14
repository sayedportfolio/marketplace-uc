<?php
/*
 * File name: DocumentController.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers;

use App\Models\ProviderDocument;
use App\Services\DocumentService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Admin controller for document management
 */
class DocumentController extends Controller
{
    protected DocumentService $documentService;

    public function __construct(DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    /**
     * Download a document (admin only)
     * 
     * @param int $id
     * @return Response
     */
    public function download(int $id)
    {
        try {
            // Find document
            $document = ProviderDocument::with('provider')->findOrFail($id);

            // Log access attempt
            Log::info('Document accessed from admin dashboard', [
                'document_id' => $document->id,
                'provider_id' => $document->provider_id,
                'admin_id' => auth()->id(),
            ]);

            // Get temporary signed URL and redirect
            $url = $this->documentService->getDocument($document);
            
            return redirect($url);

        } catch (\Exception $e) {
            Log::error('Failed to download document', [
                'document_id' => $id,
                'error' => $e->getMessage(),
            ]);

            abort(404, 'Document not found');
        }
    }

    /**
     * View a document in browser (admin only)
     * 
     * @param int $id
     * @return Response
     */
    public function view(int $id)
    {
        try {
            // Find document
            $document = ProviderDocument::with('provider.users')->findOrFail($id);

            // Log access attempt
            Log::info('Document viewed from admin dashboard', [
                'document_id' => $document->id,
                'provider_id' => $document->provider_id,
                'admin_id' => auth()->id(),
            ]);

            // Get temporary signed URL
            $documentUrl = $this->documentService->getDocument($document);
            
            // Return viewer page
            return view('documents.viewer', compact('document', 'documentUrl'));

        } catch (\Exception $e) {
            Log::error('Failed to view document', [
                'document_id' => $id,
                'error' => $e->getMessage(),
            ]);

            abort(404, 'Document not found');
        }
    }
}
