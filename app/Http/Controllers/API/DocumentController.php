<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EProvider;
use App\Models\ProviderDocument;
use App\Services\DocumentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Class DocumentController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class DocumentController extends Controller
{
    protected DocumentService $documentService;

    public function __construct(DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    public function upload(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'file'          => 'required|file',
                'document_type' => 'required|in:government_id_front,government_id_back,business_registration',
            ]);

            $user = Auth::user();
            $provider = $this->getAuthProvider($user);

            if (!$provider) {
                return $this->sendError('Provider account not found', 404);
            }

            $document = $this->documentService->uploadDocument($provider, $request->file('file'), $request->input('document_type'));
            $this->markStepComplete($provider, 6);

            Log::info('Document uploaded via API', ['provider_id' => $provider->id, 'document_id' => $document->id]);
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (Exception $e) {
            Log::error('Document upload failed', ['error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }

        return $this->sendResponse([
            'document_id'     => $document->id,
            'document_type'   => $document->document_type,
            'status'          => $document->status,
            'uploaded_at'     => $document->created_at->toIso8601String(),
            'onboarding_step' => $provider->onboarding_step,
            'completed_steps' => $provider->onboarding_completed_steps,
        ], 'Document uploaded successfully', 201);
    }

    public function show(int $id): JsonResponse
    {
        try {
            $user = Auth::user();
            if (!$user->hasRole('admin')) {
                return $this->sendError('Unauthorized. Admin access required.', 403);
            }

            $document = ProviderDocument::with('provider')->find($id);
            if (!$document) {
                return $this->sendError('Document not found', 404);
            }

            $url = $this->documentService->getDocument($document);
            Log::info('Document accessed', ['document_id' => $document->id, 'admin_id' => $user->id]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve document', ['document_id' => $id, 'error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }

        return $this->sendResponse([
            'document_id'       => $document->id,
            'document_type'     => $document->document_type,
            'status'            => $document->status,
            'original_filename' => $document->original_filename,
            'file_size'         => $document->file_size,
            'mime_type'         => $document->mime_type,
            'uploaded_at'       => $document->created_at->toIso8601String(),
            'download_url'      => $url,
            'provider'          => ['id' => $document->provider->id, 'name' => $document->provider->name],
        ], 'Document retrieved successfully');
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $user = Auth::user();
            $provider = $this->getAuthProvider($user);

            if (!$provider) {
                return $this->sendError('Provider account not found', 404);
            }

            $document = ProviderDocument::where('id', $id)->where('provider_id', $provider->id)->first();
            if (!$document) {
                return $this->sendError('Document not found', 404);
            }

            if (!$this->documentService->deleteDocument($document)) {
                return $this->sendException($e, 500);
            }
        } catch (Exception $e) {
            Log::error('Failed to delete document', ['document_id' => $id, 'error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }

        return $this->sendResponse(null, 'Document deleted successfully');
    }

    public function index(): JsonResponse
    {
        try {
            $user = Auth::user();
            $provider = $this->getAuthProvider($user);

            if (!$provider) {
                return $this->sendError('Provider account not found', 404);
            }

            $documents = ProviderDocument::where('provider_id', $provider->id)->orderBy('created_at', 'desc')->get();

            $data = $documents->map(fn($d) => [
                'document_id'       => $d->id,
                'document_type'     => $d->document_type,
                'status'            => $d->status,
                'original_filename' => $d->original_filename,
                'file_size'         => $d->file_size,
                'mime_type'         => $d->mime_type,
                'uploaded_at'       => $d->created_at->toIso8601String(),
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve documents', ['error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($data, 'Documents retrieved successfully');
    }

    private function getAuthProvider($user): ?EProvider
    {
        return EProvider::whereHas('users', fn($q) => $q->where('users.id', $user->id))->first();
    }

    private function markStepComplete(EProvider $provider, int $step): void
    {
        $completedSteps = $provider->onboarding_completed_steps ?? [];
        if (!in_array($step, $completedSteps)) {
            $completedSteps[] = $step;
            sort($completedSteps);
        }
        $provider->update(['onboarding_step' => max($step, $provider->onboarding_step), 'onboarding_completed_steps' => $completedSteps]);
    }
}
