<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOptionRequest;
use App\Http\Requests\UpdateOptionRequest;
use App\Services\OptionService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class OptionAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class OptionAPIController extends Controller
{
    /** @var OptionService */
    private $optionService;

    public function __construct(OptionService $optionService)
    {
        parent::__construct();
        $this->optionService = $optionService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $options = $this->optionService->getAllOptions($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($options->toArray(), 'Options retrieved successfully');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $option = $this->optionService->findOptionById($id, $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($option, 'Option retrieved successfully');
    }

    public function store(CreateOptionRequest $request): JsonResponse
    {
        try {
            $option = $this->optionService->createOption($request->all());
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($option->toArray(), __('lang.saved_successfully', ['operator' => __('lang.option')]));
    }

    public function update(int $id, UpdateOptionRequest $request): JsonResponse
    {
        try {
            $option = $this->optionService->updateOption($id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($option->toArray(), __('lang.updated_successfully', ['operator' => __('lang.option')]));
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $option = $this->optionService->deleteOption($id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($option, __('lang.deleted_successfully', ['operator' => __('lang.option')]));
    }
}
