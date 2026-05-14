<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EProvider;
use App\Services\VerificationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Class ProviderVerificationController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ProviderVerificationController extends Controller
{
    protected VerificationService $verificationService;

    public function __construct(VerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    public function listPending(): JsonResponse
    {
        try {
            $providers = $this->verificationService->listPendingProviders();
            $data = $providers->map(fn($p) => [
                'id'               => $p->id,
                'name'             => $p->name,
                'business_type'    => $p->business_type,
                'phone_number'     => $p->phone_number,
                'email'            => $p->users->first()?->email,
                'documents_count'  => $p->documents->count(),
                'categories_count' => $p->categories->count(),
                'pincodes_count'   => $p->pincodes->count(),
                'created_at'       => $p->created_at->format('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['count' => $data->count(), 'items' => $data], 'Pending providers retrieved successfully');
    }

    public function show(int $id): JsonResponse
    {
        try {
            $provider = EProvider::with(['documents', 'categories', 'pincodes', 'users'])->findOrFail($id);
            $details = $this->verificationService->getProviderDetails($provider);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return $this->sendError('Provider not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($details, 'Provider details retrieved successfully');
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), ['comment' => 'nullable|string|max:500']);
        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $provider = EProvider::findOrFail($id);
            if ($provider->verification_status === 'approved') {
                return $this->sendError('Provider is already approved', 400);
            }
            $this->verificationService->approveVendor($provider, Auth::user(), $request->input('comment'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return $this->sendError('Provider not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $provider->id, 'verification_status' => 'approved'], 'Provider approved successfully');
    }

    public function bulkApprove(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), ['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'comment' => 'nullable|string|max:500']);
        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        $done = $skipped = 0;
        foreach ($request->ids as $id) {
            try {
                $provider = EProvider::find($id);
                if (!$provider || $provider->verification_status === 'approved') { $skipped++; continue; }
                $this->verificationService->approveVendor($provider, Auth::user(), $request->input('comment'));
                $done++;
            } catch (Exception) { $skipped++; }
        }
        return $this->sendResponse(['approved' => $done, 'skipped' => $skipped], "{$done} provider(s) approved, {$skipped} skipped.");
    }

    public function bulkReject(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), ['ids' => 'required|array|min:1', 'ids.*' => 'integer', 'reason' => 'required|string|min:10|max:500']);
        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        $done = $skipped = 0;
        foreach ($request->ids as $id) {
            try {
                $provider = EProvider::find($id);
                if (!$provider || $provider->verification_status === 'rejected') { $skipped++; continue; }
                $this->verificationService->rejectVendor($provider, $request->reason, Auth::user());
                $done++;
            } catch (Exception) { $skipped++; }
        }
        return $this->sendResponse(['rejected' => $done, 'skipped' => $skipped], "{$done} provider(s) rejected, {$skipped} skipped.");
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), ['reason' => 'required|string|min:10|max:500']);
        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $provider = EProvider::findOrFail($id);
            if ($provider->verification_status === 'rejected') {
                return $this->sendError('Provider is already rejected', 400);
            }
            $this->verificationService->rejectVendor($provider, $request->reason, Auth::user());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return $this->sendError('Provider not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $provider->id, 'verification_status' => 'rejected', 'reason' => $request->reason], 'Provider rejected successfully');
    }

    public function suspend(int $id): JsonResponse
    {
        try {
            $provider = EProvider::findOrFail($id);
            if ($provider->verification_status === 'suspended') {
                return $this->sendError('Provider is already suspended', 400);
            }
            if ($provider->verification_status !== 'approved') {
                return $this->sendError('Only active providers can be suspended', 400);
            }
            $this->verificationService->suspendVendor($provider, Auth::user());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return $this->sendError('Provider not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $provider->id, 'verification_status' => 'suspended'], 'Provider suspended successfully');
    }

    public function reactivate(int $id): JsonResponse
    {
        try {
            $provider = EProvider::findOrFail($id);
            if ($provider->verification_status === 'approved') {
                return $this->sendError('Provider is already active', 400);
            }
            if ($provider->verification_status !== 'suspended') {
                return $this->sendError('Only suspended providers can be reactivated', 400);
            }
            $this->verificationService->reactivateVendor($provider, Auth::user());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return $this->sendError('Provider not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $provider->id, 'verification_status' => 'approved'], 'Provider reactivated successfully');
    }

    public function rejectionHistory(int $id): JsonResponse
    {
        try {
            $vendor = EProvider::find($id);
            if (!$vendor) {
                return $this->sendError('Provider not found', 404);
            }
            $history = $this->verificationService->getRejectionHistory($vendor);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $vendor->id, 'provider_name' => $vendor->name, 'total_rejections' => $history->count(), 'rejections' => $history], 'Rejection history retrieved successfully');
    }

    public function requestReVerification(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate(['reason' => 'required|string|min:10|max:1000']);
            $vendor = EProvider::find($id);
            if (!$vendor) {
                return $this->sendError('Provider not found', 404);
            }
            $this->verificationService->requestReVerification($vendor, $validated['reason'], $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $vendor->id, 'status' => 're_verification_required'], 'Re-verification requested successfully');
    }

    public function allowResubmission(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate(['deadline' => 'nullable|date|after:now']);
            $vendor = EProvider::find($id);
            if (!$vendor) {
                return $this->sendError('Provider not found', 404);
            }
            if ($vendor->verification_status !== 'rejected') {
                return $this->sendError('Only rejected providers can be allowed to resubmit', 400);
            }
            $deadline = isset($validated['deadline']) ? new \DateTime($validated['deadline']) : null;
            $this->verificationService->allowResubmission($vendor, $deadline);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse(['provider_id' => $vendor->id, 'can_resubmit' => true, 'resubmission_deadline' => $vendor->resubmission_deadline?->format('Y-m-d H:i:s')], 'Resubmission allowed successfully');
    }
}


