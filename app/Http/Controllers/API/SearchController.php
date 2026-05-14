<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\SearchService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Class SearchController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class SearchController extends Controller
{
    protected SearchService $searchService;

    public function __construct(SearchService $searchService)
    {
        $this->searchService = $searchService;
    }

    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'query'       => 'required|string|min:1|max:255',
            'category_id' => 'nullable|integer|exists:categories,id',
            'pincode'     => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $query      = $request->input('query');
            $categoryId = $request->input('category_id') ? (int) $request->input('category_id') : null;
            $pincode    = $request->input('pincode');

            $results = $this->searchService->search($query, $categoryId, $pincode);

            $formattedResults = $results->map(fn($service) => [
                'id'           => $service->id,
                'name'         => $service->name,
                'description'  => $service->description,
                'price'        => $service->price ?? null,
                'price_unit'   => $service->price_unit ?? null,
                'category'     => $service->categories->first()
                    ? ['id' => $service->categories->first()->id, 'name' => $service->categories->first()->name]
                    : null,
                'thumbnail'    => $service->hasMedia('image') ? $service->getFirstMediaUrl('image', 'thumb') : null,
                'provider'     => [
                    'id'   => $service->eProvider->id ?? null,
                    'name' => $service->eProvider->name ?? null,
                ],
                'search_score' => $service->search_score ?? 0,
            ]);
        } catch (Exception $e) {
            Log::error('Search failed', ['query' => $request->input('query'), 'error' => $e->getMessage()]);
            return $this->sendError('Search failed', 500);
        }

        return $this->sendResponse([
            'query'      => $query,
            'count'      => $formattedResults->count(),
            'items'      => $formattedResults,
        ], 'Search results retrieved successfully');
    }
}
