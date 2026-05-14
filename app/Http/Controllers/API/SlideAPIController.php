<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\SlideService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class SlideAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class SlideAPIController extends Controller
{
    /** @var SlideService */
    private $slideService;

    public function __construct(SlideService $slideService)
    {
        $this->slideService = $slideService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $slides = $this->slideService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($slides->toArray(), 'Slides retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $slide = $this->slideService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($slide->toArray(), 'Slide retrieved successfully');
    }
}
