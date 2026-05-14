<?php
/*
 * File name: EProviderAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEProviderRequest;
use App\Http\Requests\UpdateEProviderRequest;
use App\Services\EProviderService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;

/**
 * Class EProviderAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class EProviderAPIController extends Controller
{
    /** @var EProviderService */
    private $eProviderService;

    public function __construct(EProviderService $eProviderService)
    {
        $this->eProviderService = $eProviderService;
        parent::__construct();
    }

    /**
     * Display a listing of the EProvider.
     * GET|HEAD /eProviders
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $eProviders = $this->eProviderService->getAllAccepted($request);
            $this->filterCollection($request, $eProviders);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eProviders->toArray(), 'E Providers retrieved successfully');
    }

    /**
     * Display the authenticated user's provider profile.
     * GET /e_providers/me
     */
    public function showMe(): JsonResponse
    {
        try {
            $eProvider = $this->eProviderService->getAuthProvider();
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse([
            'id'                         => $eProvider->id,
            'name'                       => $eProvider->name,
            'description'                => $eProvider->description,
            'phone_number'               => $eProvider->phone_number,
            'mobile_number'              => $eProvider->mobile_number,
            'verification_status'        => $eProvider->verification_status,
            'onboarding_step'            => $eProvider->onboarding_step,
            'onboarding_completed_steps' => $eProvider->onboarding_completed_steps,
            'available'                  => $eProvider->available,
            'featured'                   => $eProvider->featured,
        ], 'EProvider retrieved successfully');
    }

    /**
     * Update the authenticated user's provider profile.
     * PUT /e_providers/me
     */
    public function updateMe(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'description' => 'sometimes|string',
                'phone_number' => 'sometimes|string|max:50',
                'mobile_number' => 'sometimes|string|max:50',
                'availability_range' => 'sometimes|numeric',
            ]);

            $eProvider = $this->eProviderService->updateAuthProvider($validated);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($eProvider, 'Provider profile updated successfully');
    }

    /**
     * Upload image for authenticated user's provider.
     * POST /e_providers/me/image
     */
    public function uploadImage(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg|max:5120',
            ]);

            $eProvider = $this->eProviderService->uploadAuthProviderImage($request->file('image'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($eProvider, 'Provider image uploaded successfully');
    }

    /**
     * Display the specified EProvider.
     * GET|HEAD /eProviders/{id}
     */
    public function show($id, Request $request = null): JsonResponse
    {
        if ($request === null) {
            $request = request();
        }

        try {
            if ($id === 'me') {
                $eProvider = $this->eProviderService->getAuthProvider();
                return $this->sendResponse([
                    'id' => $eProvider->id,
                    'name' => $eProvider->name,
                    'verification_status' => $eProvider->verification_status,
                    'onboarding_step' => $eProvider->onboarding_step,
                ], 'EProvider retrieved successfully');
            }

            $array = $this->eProviderService->getById($id, $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }

        return $this->sendResponse($array, 'EProvider retrieved successfully');
    }

    /**
     * Store a newly created EProvider in storage.
     */
    public function store(CreateEProviderRequest $request): JsonResponse
    {
        try {
            $eProvider = $this->eProviderService->create($request->all());
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eProvider->toArray(), __('lang.saved_successfully', ['operator' => __('lang.e_provider')]));
    }

    /**
     * Update the specified EProvider in storage.
     */
    public function update($id, UpdateEProviderRequest $request): JsonResponse
    {
        try {
            $eProvider = $this->eProviderService->update($id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse($eProvider->toArray(), __('lang.updated_successfully', ['operator' => __('lang.e_provider')]));
    }

    /**
     * Remove the specified EProvider from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $eProvider = $this->eProviderService->delete($id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eProvider, __('lang.deleted_successfully', ['operator' => __('lang.e_provider')]));
    }
}
