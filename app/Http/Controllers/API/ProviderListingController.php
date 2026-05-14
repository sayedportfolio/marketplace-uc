<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EService;
use App\Services\FilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * ProviderListingController
 *
 * Lists providers for a specific service near a customer location.
 * Customer supplies lat/lng (from their address book or Google Maps pin).
 * Matching uses Haversine distance against provider pincode centroids.
 */
class ProviderListingController extends Controller
{
    protected FilterService $filterService;

    public function __construct(FilterService $filterService)
    {
        parent::__construct();
        $this->filterService = $filterService;
    }

    /**
     * List providers for a service near the customer's location.
     *
     * POST /api/services/{serviceId}/providers
     *
     * Required:
     *   lat       float  Customer latitude  (from address book or Google Maps)
     *   lng       float  Customer longitude
     *
     * Optional filters:
     *   min_price  float
     *   max_price  float
     *   min_rating float (0–5)
     *   page       int
     *   per_page   int   (max 100, default 20)
     */
    public function listProviders(Request $request, int $serviceId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'lat'        => 'required|numeric|between:-90,90',
            'lng'        => 'required|numeric|between:-180,180',
            'min_price'  => 'nullable|numeric|min:0',
            'max_price'  => 'nullable|numeric|min:0',
            'min_rating' => 'nullable|numeric|min:0|max:5',
            'page'       => 'nullable|integer|min:1',
            'per_page'   => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), 422);
        }

        try {
            $service = EService::find($serviceId);
            if (!$service) {
                return $this->sendError('Service not found', 404);
            }

            $lat = (float) $request->input('lat');
            $lng = (float) $request->input('lng');

            $filters = array_filter([
                'min_price'  => $request->has('min_price')  ? (float) $request->input('min_price')  : null,
                'max_price'  => $request->has('max_price')  ? (float) $request->input('max_price')  : null,
                'min_rating' => $request->has('min_rating') ? (float) $request->input('min_rating') : null,
            ], fn($v) => $v !== null);

            $providers = $this->filterService->listVendors($service, $filters, $lat, $lng);

            // Pagination
            $page    = (int) $request->input('page', 1);
            $perPage = (int) $request->input('per_page', 20);
            $total   = $providers->count();

            $paginatedProviders = $providers->slice(($page - 1) * $perPage, $perPage)->values();

            $providerList = $paginatedProviders->map(fn($provider) => [
                'id'                  => $provider->id,
                'name'                => $provider->name,
                'rating'              => round($provider->rate, 2),
                'total_reviews'       => $provider->total_reviews,
                'distance_km'         => round($provider->closest_distance_km, 2),
                'availability_range'  => $provider->availability_range,
                'available'           => $provider->available,
                'profile_photo_url'   => $provider->getFirstMediaUrl('image', 'thumb'),
                'e_provider_type'     => $provider->eProviderType ? [
                    'id'   => $provider->eProviderType->id,
                    'name' => $provider->eProviderType->name,
                ] : null,
            ]);

            $totalPages = (int) ceil($total / $perPage);
            $baseUrl    = url("/api/services/{$serviceId}/providers");
            $qp         = $request->except('page');

            return $this->sendResponse([
                'data'  => $providerList->toArray(),
                'links' => [
                    'first' => $this->pageUrl($baseUrl, $qp, 1),
                    'last'  => $this->pageUrl($baseUrl, $qp, $totalPages),
                    'prev'  => $page > 1           ? $this->pageUrl($baseUrl, $qp, $page - 1) : null,
                    'next'  => $page < $totalPages ? $this->pageUrl($baseUrl, $qp, $page + 1) : null,
                ],
                'meta'  => [
                    'current_page' => $page,
                    'per_page'     => $perPage,
                    'total'        => $total,
                    'total_pages'  => $totalPages,
                    'from'         => ($page - 1) * $perPage + 1,
                    'to'           => min($page * $perPage, $total),
                ],
            ], 'Providers retrieved successfully');

        } catch (\Exception $e) {
            Log::error('Error listing providers', [
                'service_id' => $serviceId,
                'error'      => $e->getMessage(),
            ]);
            return $this->sendError('An error occurred while retrieving providers', 500);
        }
    }

    private function pageUrl(string $base, array $qp, int $page): string
    {
        return $base . '?' . http_build_query(array_merge($qp, ['page' => $page]));
    }
}
