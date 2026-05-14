<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\EServiceReviewService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class EServiceReviewAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class EServiceReviewAPIController extends Controller
{
    /** @var EServiceReviewService */
    private $eServiceReviewService;

    public function __construct(EServiceReviewService $eServiceReviewService)
    {
        $this->eServiceReviewService = $eServiceReviewService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $eServiceReviews = $this->eServiceReviewService->getAll($request);
            $this->filterCollection($request, $eServiceReviews);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eServiceReviews->toArray(), 'E Service Reviews retrieved successfully');
    }

    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $eServiceReview = $this->eServiceReviewService->findById($id, $request);
            $this->filterModel($request, $eServiceReview);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eServiceReview->toArray(), 'E Service Review retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $review = $this->eServiceReviewService->createOrUpdate(
                $request->only('user_id', 'e_service_id'),
                $request->except('user_id', 'e_service_id')
            );
        } catch (Exception $e) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.e_service_review')]));
        }
        return $this->sendResponse($review->toArray(), __('lang.saved_successfully', ['operator' => __('lang.e_service_review')]));
    }

    public function reply(int $id, Request $request): JsonResponse
    {
        try {
            $request->validate(['reply' => 'required|string|max:1000']);
            $review = $this->eServiceReviewService->addReply($id, $request->reply);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            $code = $e->getCode() === 403 ? 403 : 500;
            return $this->sendError($e->getMessage(), $code);
        }
        return $this->sendResponse($review, 'Reply added successfully');
    }
}
