<?php
/*
 * File name: BookingAPIController.php
 * Last modified: 2026.04.04 at 01:55:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Services\BookingService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Prettus\Repository\Exceptions\RepositoryException;
use Prettus\Validator\Exceptions\ValidatorException;

/**
 * Class BookingAPIController
 * @package App\Http\Controllers\API
 * 
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class BookingAPIController extends Controller
{
    /**
     * @var BookingService
     */
    private $bookingService;

    /**
     * BookingAPIController constructor.
     * @param BookingService $bookingService
     */
    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
        parent::__construct();
    }

    /**
     * Display a listing of the Booking.
     * GET|HEAD /bookings
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $bookings = $this->bookingService->getAllUserBookings($request);
            $this->filterCollection($request, $bookings);

            return $this->sendResponse(
                BookingResource::collection($bookings),
                'Bookings retrieved successfully'
            );
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Display the specified Booking.
     * GET|HEAD /bookings/{id}
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->getBookingById($id, $request);
            $this->filterModel($request, $booking);

            return $this->sendResponse(
                new BookingResource($booking),
                'Booking retrieved successfully'
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('Booking not found', 404);
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Store a newly created Booking in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->createBooking($request->all());

            return $this->sendResponse(
                new BookingResource($booking),
                __('lang.saved_successfully', ['operator' => __('lang.booking')])
            );
        } catch (ValidationException $e) {
            return $this->sendError(array_values($e->errors()));
        } catch (ValidatorException | ModelNotFoundException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Update the specified Booking in storage.
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->updateBooking($id, $request->all());

            return $this->sendResponse(
                new BookingResource($booking),
                __('lang.updated_successfully', ['operator' => __('lang.booking')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('Booking not found', 404);
        } catch (ValidatorException | Exception $e) {
            return $this->sendException($e);
        }
    }
}
