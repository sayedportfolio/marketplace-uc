<?php

namespace App\Http\Controllers\API\EProvider;

use App\Http\Controllers\Controller;
use App\Services\PersonaService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Class ProviderVerificationAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ProviderVerificationAPIController extends Controller
{
    public function create(Request $request, PersonaService $personaService): JsonResponse
    {
        try {
            $user = $request->user();
            if (!$user) {
                return $this->sendError('Unauthenticated', 401);
            }
            $result = $personaService->createVerificationInquiry($user);
        } catch (Exception $e) {
            Log::error('Create verification inquiry failed', ['user_id' => $request->user()->id ?? null, 'error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($result, 'Verification inquiry created successfully');
    }

    public function status(Request $request, PersonaService $personaService): JsonResponse
    {
        try {
            $user = $request->user();
            if (!$user) {
                return $this->sendError('Unauthenticated', 401);
            }
            $status = $personaService->getVerificationStatus($user);
        } catch (Exception $e) {
            Log::error('Verification status failed', ['user_id' => $request->user()->id ?? null, 'error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($status, 'Verification status retrieved successfully');
    }
}
