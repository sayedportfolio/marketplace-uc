<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\ServiceWizardService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Class ServiceWizardAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ServiceWizardAPIController extends Controller
{
    /** @var ServiceWizardService */
    private $serviceWizardService;

    public function __construct(ServiceWizardService $serviceWizardService)
    {
        parent::__construct();
        $this->serviceWizardService = $serviceWizardService;
    }

    public function getQuestions($serviceId): JsonResponse
    {
        try {
            $questions = $this->serviceWizardService->getQuestions((int) $serviceId, request()->input('answers', []));
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($questions, 'Service questions retrieved successfully');
    }

    public function submitAnswers($serviceId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'answers' => 'required|array',
            'booking_data' => 'required|array',
            'booking_data.address.address' => 'required|string',
            'booking_data.address.latitude' => 'required|numeric',
            'booking_data.address.longitude' => 'required|numeric',
            'booking_data.booking_at' => 'required|date|after:now',
            'booking_data.hint' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $booking = $this->serviceWizardService->submitAnswers((int) $serviceId, $request->answers, $request->booking_data);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($booking, 'Booking created successfully with wizard answers', 201);
    }

    public function getBookingDetails($bookingId): JsonResponse
    {
        try {
            $data = $this->serviceWizardService->getBookingDetails((int) $bookingId);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($data, 'Booking details retrieved successfully');
    }

    public function updateAnswers($bookingId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), ['answers' => 'required|array']);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $booking = $this->serviceWizardService->updateAnswers((int) $bookingId, $request->answers);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            $code = $e->getCode() === 403 ? 403 : 500;
            return $this->sendError($e->getMessage(), $code);
        }

        return $this->sendResponse($booking, 'Booking answers updated successfully');
    }
}
