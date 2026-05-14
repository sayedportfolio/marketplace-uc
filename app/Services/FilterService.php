<?php

namespace App\Services;

use App\Models\EProvider;
use App\Models\EService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * FilterService handles vendor filtering logic for service listings
 * 
 * This service implements filtering by:
 * - Verification status (only "accepted" vendors)
 * - Availability status
 * - Service category
 * - Pincode-based matching
 * - Price range
 * - Rating
 */
class FilterService
{
    /**
     * List vendors for a specific service with applied filters
     * 
     * @param EService $service The service to find vendors for
     * @param array $filters Filter parameters (min_price, max_price, min_rating)
     * @param string $customerPincode Customer's pincode for location matching
     * @return Collection Collection of filtered vendors
     */
    public function listVendors(EService $service, array $filters, string $customerPincode): Collection
    {
        // Start with base query for verified and available providers
        $query = EProvider::query()
            ->where('verification_status', 'approved')
            ->where('available', true);

        // Filter by service category
        $query = $this->applyServiceCategoryFilter($query, $service);

        // Apply pincode filter
        $query = $this->applyPincodeFilter($query, $customerPincode);

        // Apply price range filter if provided
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $query = $this->applyPriceFilter(
                $query,
                $filters['min_price'] ?? 0,
                $filters['max_price'] ?? PHP_FLOAT_MAX
            );
        }

        // Get vendors with necessary relationships
        $vendors = $query->with(['eServices', 'eProviderType'])->get();

        // Apply rating filter after fetching (since rating is a computed attribute)
        if (isset($filters['min_rating'])) {
            $vendors = $vendors->filter(function ($vendor) use ($filters) {
                return $vendor->rate >= $filters['min_rating'];
            });
        }

        // Sort by rating descending
        return $vendors->sortByDesc(function ($vendor) {
            return $vendor->rate;
        })->values();
    }

    /**
     * Filter vendors by service category
     * 
     * @param Builder $query
     * @param EService $service
     * @return Builder
     */
    protected function applyServiceCategoryFilter(Builder $query, EService $service): Builder
    {
        // Get the category IDs associated with this service
        $categoryIds = $service->category()->pluck('categories.id')->toArray();

        if (empty($categoryIds)) {
            return $query;
        }

        // Filter providers who offer services in these categories
        return $query->whereHas('eServices', function ($q) use ($categoryIds) {
            $q->whereHas('categories', function ($catQuery) use ($categoryIds) {
                $catQuery->whereIn('categories.id', $categoryIds);
            });
        });
    }

    /**
     * Filter vendors by customer's pincode
     * 
     * @param Builder $query
     * @param string $pincode Customer's pincode
     * @return Builder
     */
    public function applyPincodeFilter(Builder $query, string $pincode): Builder
    {
        return $query->whereHas('pincodes', function ($q) use ($pincode) {
            $q->where('pincode', $pincode);
        });
    }

    /**
     * Filter vendors by price range
     * 
     * @param Builder $query
     * @param float $minPrice Minimum price
     * @param float $maxPrice Maximum price
     * @return Builder
     */
    public function applyPriceFilter(Builder $query, float $minPrice, float $maxPrice): Builder
    {
        return $query->whereHas('eServices', function ($q) use ($minPrice, $maxPrice) {
            $q->where(function ($priceQuery) use ($minPrice, $maxPrice) {
                // Check if service price falls within range
                $priceQuery->whereBetween('price', [$minPrice, $maxPrice])
                    ->orWhereBetween('discount_price', [$minPrice, $maxPrice]);
            });
        });
    }

    /**
     * Filter vendors by minimum rating
     * 
     * Note: Rating filtering is applied after query execution because
     * ratings are calculated dynamically from reviews relationship.
     * This method returns a Builder for consistency, but the actual
     * filtering happens in listVendors() method after get().
     * 
     * @param Builder $query
     * @param float $minRating Minimum rating threshold
     * @return Builder
     */
    public function applyRatingFilter(Builder $query, float $minRating): Builder
    {
        // We can't filter by rating in the query because it's a computed attribute
        // The filtering will be done after fetching the results in listVendors()
        // Just return the query unchanged
        return $query;
    }
}

