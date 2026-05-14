<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\OptionService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class OptionGroupAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class OptionGroupAPIController extends Controller
{
    /** @var OptionService */
    private $optionService;

    public function __construct(OptionService $optionService)
    {
        $this->optionService = $optionService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $optionGroups = $this->optionService->getAllOptionGroups($request);
            $this->filterCollection($request, $optionGroups);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($optionGroups->toArray(), 'Option Groups retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $optionGroup = $this->optionService->findOptionGroupById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($optionGroup->toArray(), 'Option Group retrieved successfully');
    }
}
