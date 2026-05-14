<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\FaqService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class FaqAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class FaqAPIController extends Controller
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
            $faqs = $this->faqService->getAllFaqs($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($faqs->toArray(), 'Faqs retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $faq = $this->faqService->findFaqById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($faq->toArray(), 'Faq retrieved successfully');
    }
}
