<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\ServiceQuestionService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Class ServiceQuestionAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ServiceQuestionAPIController extends Controller
{
    /** @var ServiceQuestionService */
    private $serviceQuestionService;

    public function __construct(ServiceQuestionService $serviceQuestionService)
    {
        $this->serviceQuestionService = $serviceQuestionService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $serviceQuestions = $this->serviceQuestionService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($serviceQuestions->toArray(), 'Service Questions retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $serviceQuestion = $this->serviceQuestionService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($serviceQuestion->toArray(), 'Service Question retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $result = $this->serviceQuestionService->create($request->all(), $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            Log::error($e->getMessage());
            return $this->sendException($e);
        }

        $key = is_array($result) ? 'lang.service_questions' : 'lang.service_question';
        return $this->sendResponse($result, __('lang.saved_successfully', ['operator' => __($key)]));
    }

    public function update($id, Request $request): JsonResponse
    {
        try {
            $serviceQuestion = $this->serviceQuestionService->update((int) $id, $request->all(), $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            Log::error($e->getMessage());
            return $this->sendException($e);
        }
        return $this->sendResponse($serviceQuestion->toArray(), __('lang.updated_successfully', ['operator' => __('lang.service_question')]));
    }

    public function destroy($id): JsonResponse
    {
        try {
            $id = $this->serviceQuestionService->delete((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            Log::error($e->getMessage());
            return $this->sendException($e);
        }
        return $this->sendResponse($id, __('lang.deleted_successfully', ['operator' => __('lang.service_question')]));
    }

    public function getByService($serviceId, Request $request): JsonResponse
    {
        try {
            $questions = $this->serviceQuestionService->getByService((int) $serviceId, $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($questions->toArray(), 'Service Questions retrieved successfully');
    }

    public function toggleStatus($id): JsonResponse
    {
        try {
            $result = $this->serviceQuestionService->toggleStatus((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($result, 'Question status updated successfully');
    }
}
