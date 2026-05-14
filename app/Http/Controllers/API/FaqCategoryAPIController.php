<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\FaqService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class FaqCategoryAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class FaqCategoryAPIController extends Controller
{
    /** @var FaqService */
    private $faqService;

    public function __construct(FaqService $faqService)
    {
        $this->faqService = $faqService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $faqCategories = $this->faqService->getAllFaqCategories($request);
            $this->filterCollection($request, $faqCategories);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($faqCategories->toArray(), 'Faq Categories retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $faqCategory = $this->faqService->findFaqCategoryById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($faqCategory->toArray(), 'Faq Category retrieved successfully');
    }
}
