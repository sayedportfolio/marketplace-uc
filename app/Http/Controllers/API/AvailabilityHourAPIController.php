<?php
/*
 * File name: AvailabilityHourAPIController.php
 * Last modified: 2026.04.04 at 01:45:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateAvailabilityHourRequest;
use App\Http\Requests\UpdateAvailabilityHourRequest;
use App\Http\Resources\AvailabilityHourResource;
use App\Services\AvailabilityHourService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;

/**
 * Class AvailabilityHourAPIController
 * @package App\Http\Controllers\API
 * 
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class AvailabilityHourAPIController extends Controller
{
    /**
     * @var AvailabilityHourService
     */
    private $availabilityHourService;

    /**
     * AvailabilityHourAPIController constructor.
     * @param AvailabilityHourService $availabilityHourService
     */
    public function __construct(AvailabilityHourService $availabilityHourService)
    {
        $this->availabilityHourService = $availabilityHourService;
        parent::__construct();
    }

    /**
     * Display a listing of the AvailabilityHour.
     * GET|HEAD /availabilityHours
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $availabilityHours = $this->availabilityHourService->getAllAvailabilityHours($request);
            $this->filterCollection($request, $availabilityHours);

            return $this->sendResponse(
                AvailabilityHourResource::collection($availabilityHours),
                'Availability Hours retrieved successfully'
            );
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Display Provider Availability Calendar
     * GET|HEAD /availabilityHours/{id}
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $calendar = $this->availabilityHourService->getProviderCalendar($id, $request);

            return $this->sendResponse(
                $calendar,
                'Availability Hours retrieved successfully'
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('EProvider not found', 404);
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Store a newly created AvailabilityHour in storage.
     *
     * @param CreateAvailabilityHourRequest $request
     * @return JsonResponse
     */
    public function store(CreateAvailabilityHourRequest $request): JsonResponse
    {
        try {
            $availabilityHour = $this->availabilityHourService->createAvailabilityHour($request->validated());

            return $this->sendResponse(
                new AvailabilityHourResource($availabilityHour),
                __('lang.saved_successfully', ['operator' => __('lang.availability_hour')])
            );
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Update the specified AvailabilityHour in storage.
     *
     * @param int $id
     * @param UpdateAvailabilityHourRequest $request
     * @return JsonResponse
     */
    public function update(int $id, UpdateAvailabilityHourRequest $request): JsonResponse
    {
        try {
            $availabilityHour = $this->availabilityHourService->updateAvailabilityHour($id, $request->validated());

            return $this->sendResponse(
                new AvailabilityHourResource($availabilityHour),
                __('lang.updated_successfully', ['operator' => __('lang.availability_hour')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.availability_hour')]), 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Remove the specified AvailabilityHour from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->availabilityHourService->deleteAvailabilityHour($id);

            return $this->sendResponse(
                null,
                __('lang.deleted_successfully', ['operator' => __('lang.availability_hour')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.availability_hour')]), 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }
}
