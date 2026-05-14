<?php
/*
 * File name: ExperienceAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateExperienceRequest;
use App\Http\Requests\UpdateExperienceRequest;
use App\Services\ExperienceService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class ExperienceAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ExperienceAPIController extends Controller
{
    /** @var ExperienceService */
    private $experienceService;

    public function __construct(ExperienceService $experienceService)
    {
        $this->experienceService = $experienceService;
        parent::__construct();
    }

    /**
     * Display a listing of the Experience.
     * GET|HEAD /experiences
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $experiences = $this->experienceService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($experiences->toArray(), 'Experiences retrieved successfully');
    }

    /**
     * Display the specified Experience.
     * GET|HEAD /experiences/{id}
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $experience = $this->experienceService->findById($id, $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($experience->toArray(), 'Experience retrieved successfully');
    }

    /**
     * Store a newly created Experience in storage.
     */
    public function store(CreateExperienceRequest $request): JsonResponse
    {
        try {
            $experience = $this->experienceService->create($request->all());
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($experience->toArray(), __('lang.updated_successfully', ['operator' => __('lang.experience')]));
    }

    /**
     * Update the specified Experience in storage.
     */
    public function update(int $id, UpdateExperienceRequest $request): JsonResponse
    {
        try {
            $experience = $this->experienceService->update($id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($experience->toArray(), __('lang.updated_successfully', ['operator' => __('lang.experience')]));
    }

    /**
     * Remove the specified Experience from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $experience = $this->experienceService->delete($id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($experience, __('lang.deleted_successfully', ['operator' => __('lang.experience')]));
    }
}
