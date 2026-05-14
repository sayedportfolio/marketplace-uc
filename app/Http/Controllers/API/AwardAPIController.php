<?php
/*
 * File name: AwardAPIController.php
 * Last modified: 2026.04.04 at 01:50:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateAwardRequest;
use App\Http\Requests\UpdateAwardRequest;
use App\Http\Resources\AwardResource;
use App\Services\AwardService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;

/**
 * Class AwardAPIController
 * @package App\Http\Controllers\API
 * 
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class AwardAPIController extends Controller
{
    /**
     * @var AwardService
     */
    private $awardService;

    /**
     * AwardAPIController constructor.
     * @param AwardService $awardService
     */
    public function __construct(AwardService $awardService)
    {
        $this->awardService = $awardService;
        parent::__construct();
    }

    /**
     * Display a listing of the Award.
     * GET|HEAD /awards
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $awards = $this->awardService->getAllAwards($request);
            $this->filterCollection($request, $awards);

            return $this->sendResponse(
                AwardResource::collection($awards),
                'Awards retrieved successfully'
            );
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Display the specified Award.
     * GET|HEAD /awards/{id}
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $award = $this->awardService->getUserAwardById($id, $request);

            return $this->sendResponse(
                new AwardResource($award),
                'Award retrieved successfully'
            );
        } catch (ModelNotFoundException) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.award')]), 404);
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Store a newly created Award in storage.
     *
     * @param CreateAwardRequest $request
     * @return JsonResponse
     */
    public function store(CreateAwardRequest $request): JsonResponse
    {
        try {
            $award = $this->awardService->createAward($request->validated());

            return $this->sendResponse(
                new AwardResource($award),
                __('lang.saved_successfully', ['operator' => __('lang.award')])
            );
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Update the specified Award in storage.
     *
     * @param int $id
     * @param UpdateAwardRequest $request
     * @return JsonResponse
     */
    public function update(int $id, UpdateAwardRequest $request): JsonResponse
    {
        try {
            $award = $this->awardService->updateAward($id, $request->validated());

            return $this->sendResponse(
                new AwardResource($award),
                __('lang.updated_successfully', ['operator' => __('lang.award')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.award')]), 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Remove the specified Award from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->awardService->deleteAward($id);

            return $this->sendResponse(
                null,
                __('lang.deleted_successfully', ['operator' => __('lang.award')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.award')]), 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }
}
