<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\CustomPageService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class CustomPageAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class CustomPageAPIController extends Controller
{
    /** @var CustomPageService */
    private $customPageService;

    public function __construct(CustomPageService $customPageService)
    {
        $this->customPageService = $customPageService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $customPages = $this->customPageService->getAll($request);
            $this->filterCollection($request, $customPages);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($customPages->toArray(), 'Custom Pages retrieved successfully');
    }

    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $customPage = $this->customPageService->findById($id, $request);
            $this->filterModel($request, $customPage);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($customPage->toArray(), 'Custom Page retrieved successfully');
    }
}
