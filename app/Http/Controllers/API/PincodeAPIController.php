<?php
/*
 * File name: PincodeAPIController.php
 * Last modified: 2024.01.15
 * Author: HandyKea Team
 * Copyright (c) 2024
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Pincode;
use App\Services\PincodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Class PincodeAPIController
 * 
 * Handles pincode management API endpoints for admin operations.
 * 
 * Requirements: 10.1, 10.6, 10.7, 10.10, 10.12
 * 
 * @package App\Http\Controllers\API
 */
class PincodeAPIController extends Controller
{
    /** @var PincodeService */
    private $pincodeService;

    public function __construct(PincodeService $pincodeService)
    {
        $this->pincodeService = $pincodeService;
    }

    /**
     * Display a listing of all pincodes.
     * GET /api/admin/pincodes
     * 
     * Requirement 10.7: Display list of all pincodes with search and filter capabilities
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Pincode::query();

            // Search functionality
            if ($request->has('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('pincode', 'LIKE', "%{$search}%")
                        ->orWhere('area_name', 'LIKE', "%{$search}%")
                        ->orWhere('city', 'LIKE', "%{$search}%")
                        ->orWhere('district', 'LIKE', "%{$search}%")
                        ->orWhere('state', 'LIKE', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->has('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            // Load provider count
            $query->withCount(['providers' => function ($q) {
                $q->where('verification_status', 'approved')->where('available', true);
            }]);

            // Pagination
            $perPage = $request->input('per_page', 20);
            $pincodes = $query->orderBy('pincode', 'asc')->paginate($perPage);

            return $this->sendResponse($pincodes->toArray(), 'Pincodes retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving pincodes', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendException($e, 500);
        }
    }

    /**
     * Display the specified pincode.
     * GET /api/pincodes/{id}
     *
     * Requirement 10.7: Display pincode details
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $pincode = Pincode::with(['providers' => function ($q) {
                $q->where('verification_status', 'approved')->where('available', true);
            }])->find($id);

            if (!$pincode) {
                return $this->sendError('Pincode not found', 404);
            }

            return $this->sendResponse($pincode->toArray(), 'Pincode retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving pincode', [
                'error' => $e->getMessage(),
                'pincode_id' => $id,
            ]);
            return $this->sendException($e, 500);
        }
    }


    /**
     * Store a newly created pincode in storage.
     * POST /api/admin/pincodes
     * 
     * Requirement 10.3: Admin can manually add individual pincodes
     * Requirement 10.13: Validate all required fields when adding pincode manually
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'pincode' => 'required|string|max:10|unique:pincodes,pincode',
            'area_name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'district' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', 422);
        }

        try {
            $data = $request->only(['pincode', 'area_name', 'city', 'district', 'state']);
            $data['is_active'] = $request->input('is_active', true);

            $pincode = Pincode::create($data);

            Log::info('Pincode created manually', [
                'pincode_id' => $pincode->id,
                'pincode' => $pincode->pincode,
            ]);

            return $this->sendResponse($pincode->toArray(), 'Pincode created successfully');
        } catch (\Exception $e) {
            Log::error('Error creating pincode', [
                'error' => $e->getMessage(),
                'data' => $request->all(),
            ]);
            return $this->sendException($e, 500);
        }
    }

    /**
     * Update the specified pincode in storage.
     * PUT /api/admin/pincodes/{id}
     * 
     * Requirement 10.8: Admin can edit pincode details
     * 
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $pincode = Pincode::find($id);

        if (!$pincode) {
            return $this->sendError('Pincode not found', 404);
        }

        $validator = Validator::make($request->all(), [
            'pincode' => 'sometimes|required|string|max:10|unique:pincodes,pincode,' . $id,
            'area_name' => 'sometimes|required|string|max:255',
            'city' => 'sometimes|required|string|max:255',
            'district' => 'sometimes|required|string|max:255',
            'state' => 'sometimes|required|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', 422);
        }

        try {
            $pincode->update($request->only([
                'pincode',
                'area_name',
                'city',
                'district',
                'state',
                'is_active'
            ]));

            Log::info('Pincode updated', [
                'pincode_id' => $pincode->id,
                'pincode' => $pincode->pincode,
            ]);

            return $this->sendResponse($pincode->toArray(), 'Pincode updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating pincode', [
                'error' => $e->getMessage(),
                'pincode_id' => $id,
            ]);
            return $this->sendException($e, 500);
        }
    }

    /**
     * Remove the specified pincode from storage.
     * DELETE /api/admin/pincodes/{id}
     * 
     * Requirement 10.10: Prevent deletion of pincodes associated with active providers
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $pincode = Pincode::find($id);

        if (!$pincode) {
            return $this->sendError('Pincode not found', 404);
        }

        try {
            // Check if pincode has active providers
            $activeProvidersCount = $pincode->providers()
                ->where('verification_status', 'approved')
                ->where('available', true)
                ->count();

            if ($activeProvidersCount > 0) {
                return $this->sendError(
                    'Cannot delete pincode. It is associated with ' . $activeProvidersCount . ' active provider(s).',
                    400
                );
            }

            $pincodeValue = $pincode->pincode;
            $pincode->delete();

            Log::info('Pincode deleted', [
                'pincode_id' => $id,
                'pincode' => $pincodeValue,
            ]);

            return $this->sendResponse(['id' => $id], 'Pincode deleted successfully');
        } catch (\Exception $e) {
            Log::error('Error deleting pincode', [
                'error' => $e->getMessage(),
                'pincode_id' => $id,
            ]);
            return $this->sendException($e, 500);
        }
    }

    /**
     * Import pincodes from CSV file.
     * POST /api/admin/pincodes/import
     * 
     * Requirement 10.1: Admin can upload pincode master list via CSV file
     * Requirement 10.2: Provide "Download Sample CSV" button showing required format
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function import(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:10240', // Max 10MB
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', 422);
        }

        try {
            $file = $request->file('file');
            $result = $this->pincodeService->importPincodes($file);

            Log::info('Pincode CSV import completed', [
                'success' => $result['success'],
                'failed' => $result['failed'],
            ]);

            return $this->sendResponse($result, 'Pincode import completed');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), 400);
        } catch (\Exception $e) {
            Log::error('Error importing pincodes', [
                'error' => $e->getMessage(),
            ]);
            return $this->sendException($e, 500);
        }
    }

    /**
     * Get coverage report showing pincodes with/without providers.
     * GET /api/admin/pincodes/coverage
     * 
     * Requirement 10.11: Display coverage report showing pincodes with and without providers
     * 
     * @return JsonResponse
     */
    public function coverage(): JsonResponse
    {
        try {
            $report = $this->pincodeService->getCoverageReport();

            return $this->sendResponse($report, 'Coverage report retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error generating coverage report', [
                'error' => $e->getMessage(),
            ]);
            return $this->sendException($e, 500);
        }
    }

    /**
     * Toggle pincode status (activate/deactivate).
     * POST /api/admin/pincodes/{id}/toggle-status
     * 
     * Requirement 10.9: Admin can activate or deactivate pincodes
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $pincode = Pincode::find($id);

        if (!$pincode) {
            return $this->sendError('Pincode not found', 404);
        }

        try {
            $pincode->is_active = !$pincode->is_active;
            $pincode->save();

            $status = $pincode->is_active ? 'activated' : 'deactivated';

            Log::info('Pincode status toggled', [
                'pincode_id' => $pincode->id,
                'pincode' => $pincode->pincode,
                'new_status' => $status,
            ]);

            return $this->sendResponse(
                $pincode->toArray(),
                'Pincode ' . $status . ' successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error toggling pincode status', [
                'error' => $e->getMessage(),
                'pincode_id' => $id,
            ]);
            return $this->sendException($e, 500);
        }
    }
}
