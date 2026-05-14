<?php
/*
 * File name: BookingStatusAPIController.php
 * Last modified: 2026.04.04 at 01:58:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingStatusResource;
use App\Services\BookingStatusService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;

/**
 * Class BookingStatusAPIController
 * @package App\Http\Controllers\API
 * 
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class BookingStatusAPIController extends Controller
{
    /**
     * @var BookingStatusService
     */
    private $bookingStatusService;

    /**
     * BookingStatusAPIController constructor.
     * @param BookingStatusService $bookingStatusService
     */
    public function __construct(BookingStatusService $bookingStatusService)
    {
        $this->bookingStatusService = $bookingStatusService;
    }

    /**
     * Display a listing of the BookingStatus.
     * GET|HEAD /bookingStatuses
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $bookingStatuses = $this->bookingStatusService->getAllBookingStatuses($request);
            $this->filterCollection($request, $bookingStatuses);

            return $this->sendResponse(
                BookingStatusResource::collection($bookingStatuses),
                'Booking Statuses retrieved successfully'
            );
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Display the specified BookingStatus.
     * GET|HEAD /bookingStatuses/{id}
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $bookingStatus = $this->bookingStatusService->getBookingStatusById($id);

            return $this->sendResponse(
                new BookingStatusResource($bookingStatus),
                'Booking Status retrieved successfully'
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('Booking Status not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }
}
