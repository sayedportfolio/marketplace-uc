<?php
/*
 * File name: EServiceAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEServiceRequest;
use App\Http\Requests\UpdateEServiceRequest;
use App\Services\EServiceService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;

/**
 * Class EServiceAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class EServiceAPIController extends Controller
{
    /** @var EServiceService */
    private $eServiceService;

    public function __construct(EServiceService $eServiceService)
    {
        parent::__construct();
        $this->eServiceService = $eServiceService;
    }

    /**
     * Display a listing of the EService.
     * GET|HEAD /eServices
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $eServices = $this->eServiceService->getAll($request);
            if ($request->has('only')) {
                $collection = collect($eServices);
                $this->filterCollection($request, $collection);
                return $this->sendResponse(array_values($collection->toArray()), 'E Services retrieved successfully');
            }
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eServices, 'E Services retrieved successfully');
    }

    /**
     * Display the specified EService.
     * GET|HEAD /eServices/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $eService = $this->eServiceService->findById($id, $request);
            $this->filterModel($request, $eService);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (RepositoryException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eService->toArray(), 'EService retrieved successfully');
    }

    /**
     * Store a newly created EService in storage.
     */
    public function store(CreateEServiceRequest $request): JsonResponse
    {
        try {
            $eService = $this->eServiceService->create($request->all());
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eService->toArray(), __('lang.saved_successfully', ['operator' => __('lang.e_service')]));
    }

    /**
     * Update the specified EService in storage.
     */
    public function update(int $id, UpdateEServiceRequest $request): JsonResponse
    {
        try {
            $eService = $this->eServiceService->update($id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eService->toArray(), __('lang.updated_successfully', ['operator' => __('lang.e_service')]));
    }

    /**
     * Remove the specified EService from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $eService = $this->eServiceService->delete($id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eService, __('lang.deleted_successfully', ['operator' => __('lang.e_service')]));
    }

    /**
     * Remove Media of EService
     */
    public function removeMedia(Request $request): void
    {
        $this->eServiceService->removeMedia($request->input('id'), $request->input('collection'));
    }

    /**
     * Upload images for a service
     * POST /e_services/{id}/images
     */
    public function uploadImages(int $id, Request $request): JsonResponse
    {
        try {
            $request->validate([
                'images' => 'required|array',
                'images.*' => 'image|mimes:jpeg,png,jpg|max:5120',
            ]);

            $eService = $this->eServiceService->uploadImages($id, $request->file('images') ?? []);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($eService, 'Service images uploaded successfully');
    }
}
