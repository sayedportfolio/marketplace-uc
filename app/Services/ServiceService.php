<?php
/*
 * File name: ServiceService.php
 * Last modified: 2024.02.11
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use App\Criteria\EServices\EServicesOfEProviderCriteria;
use App\Criteria\EServices\NearCriteria;
use App\Models\Category;
use App\Models\EService;
use App\Repositories\EServiceRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Prettus\Repository\Criteria\RequestCriteria;

/**
 * Service for handling EService CRUD operations
 * Implements Requirements 3.1, 3.2, 3.3, 3.4 from Milestone 2
 */
class ServiceService
{
    /**
     * @var EServiceRepository
     */
    private EServiceRepository $eServiceRepository;

    /**
     * ServiceService constructor.
     * @param EServiceRepository $eServiceRepository
     */
    public function __construct(EServiceRepository $eServiceRepository)
    {
        $this->eServiceRepository = $eServiceRepository;
    }
    /**
     * List all services within a subcategory
     * 
     * Requirement 3.1: Admin can create services within subcategories
     * 
     * @param Category $subcategory
     * @return Collection
     */
    public function listServices(Category $subcategory): Collection
    {
        return $subcategory->eServices()
            ->with(['images' => function ($query) {
                $query->orderBy('position');
            }])
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new service within a subcategory
     * 
     * Requirement 3.1: Admin can create services within subcategories
     * Requirement 3.5: Service name must be unique within subcategory
     * 
     * @param Category $subcategory
     * @param array $data
     * @return EService
     * @throws \Exception
     */
    public function createService(Category $subcategory, array $data): EService
    {
        // Validate name uniqueness within subcategory
        $this->validateNameUniqueness($subcategory, $data['name']);

        // Validate price range
        $this->validatePriceRange($data);

        DB::beginTransaction();
        try {
            // Create the service
            $service = new EService();
            $service->name = $data['name'];
            $service->description = $data['description'] ?? null;
            $service->price = $data['min_price'] ?? 0;
            $service->discount_price = $data['max_price'] ?? null;
            $service->price_unit = $data['price_unit'] ?? 'fixed';
            $service->available = $data['active'] ?? true;
            $service->featured = $data['featured'] ?? false;
            $service->enable_booking = $data['enable_booking'] ?? true;
            $service->e_provider_id = $data['e_provider_id'] ?? 1; // Default provider
            $service->save();

            // Associate with subcategory
            $service->category()->attach($subcategory->id);

            DB::commit();

            Log::info('Service created', [
                'service_id' => $service->id,
                'subcategory_id' => $subcategory->id,
                'name' => $service->name,
            ]);

            return $service->load('category', 'images');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create service', [
                'subcategory_id' => $subcategory->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing service
     * 
     * Requirement 3.2: Admin can edit service name, description, and price range
     * 
     * @param EService $service
     * @param array $data
     * @return EService
     * @throws \Exception
     */
    public function updateService(EService $service, array $data): EService
    {
        // Validate name uniqueness if name is being changed
        if (isset($data['name']) && $data['name'] !== $service->name) {
            $subcategory = $service->category()->first();
            if ($subcategory) {
                $this->validateNameUniqueness($subcategory, $data['name'], $service->id);
            }
        }

        // Validate price range if prices are being updated
        if (isset($data['min_price']) || isset($data['max_price'])) {
            $this->validatePriceRange($data, $service);
        }

        DB::beginTransaction();
        try {
            // Update service fields
            if (isset($data['name'])) {
                $service->name = $data['name'];
            }
            if (isset($data['description'])) {
                $service->description = $data['description'];
            }
            if (isset($data['min_price'])) {
                $service->price = $data['min_price'];
            }
            if (isset($data['max_price'])) {
                $service->discount_price = $data['max_price'];
            }
            if (isset($data['active'])) {
                $service->available = $data['active'];
            }
            if (isset($data['featured'])) {
                $service->featured = $data['featured'];
            }

            $service->save();

            DB::commit();

            Log::info('Service updated', [
                'service_id' => $service->id,
                'name' => $service->name,
            ]);

            return $service->fresh(['category', 'images']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update service', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Delete a service
     * 
     * Requirement 3.4: Admin can activate or deactivate services
     * 
     * @param EService $service
     * @return bool
     * @throws \Exception
     */
    public function deleteService(EService $service): bool
    {
        DB::beginTransaction();
        try {
            $serviceId = $service->id;
            $serviceName = $service->name;

            // Delete associated images
            $service->clearMediaCollection('image');

            // Delete the service
            $service->delete();

            DB::commit();

            Log::info('Service deleted', [
                'service_id' => $serviceId,
                'name' => $serviceName,
            ]);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete service', [
                'service_id' => $service->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Upload multiple images for a service
     * 
     * Requirement 3.3: Admin can upload multiple service images
     * 
     * @param EService $service
     * @param array $files
     * @return array
     */
    public function uploadImages(EService $service, array $files): array
    {
        $uploadedImages = [];
        $position = $service->getMedia('image')->count();

        foreach ($files as $file) {
            try {
                $media = $service->addMedia($file)
                    ->withCustomProperties(['position' => $position])
                    ->toMediaCollection('image');

                $uploadedImages[] = [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'thumb_url' => $media->getUrl('thumb'),
                    'position' => $position,
                ];

                $position++;
            } catch (\Exception $e) {
                Log::error('Failed to upload service image', [
                    'service_id' => $service->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Service images uploaded', [
            'service_id' => $service->id,
            'count' => count($uploadedImages),
        ]);

        return $uploadedImages;
    }

    /**
     * Validate service name uniqueness within subcategory
     * 
     * Requirement 3.5: Service name must be unique within subcategory
     * 
     * @param Category $subcategory
     * @param string $name
     * @param int|null $excludeServiceId
     * @throws \Exception
     */
    protected function validateNameUniqueness(Category $subcategory, string $name, ?int $excludeServiceId = null): void
    {
        $query = $subcategory->eServices()->where('name', $name);

        if ($excludeServiceId) {
            $query->where('id', '!=', $excludeServiceId);
        }

        if ($query->exists()) {
            throw new \Exception("A service with the name '{$name}' already exists in this subcategory.");
        }
    }

    /**
     * Get services for authenticated provider with all filters
     * 
     * Enterprise Pattern: All business logic moved here from Controller
     * Handles filtering, sorting, criteria application
     * 
     * @param int $providerId
     * @param Request $request
     * @return Collection
     */
    public function getProviderServices(int $providerId, Request $request): Collection
    {
        $this->eServiceRepository->pushCriteria(new RequestCriteria($request));
        $this->eServiceRepository->pushCriteria(new EServicesOfEProviderCriteria($providerId));
        $this->eServiceRepository->pushCriteria(new NearCriteria($request));

        $eServices = $this->eServiceRepository->all();

        $this->filterAvailableProvider($request, $eServices);
        $this->sortByRating($request, $eServices);
        $this->applyLimitOffset($request, $eServices);
        $this->filterCollection($request, $eServices);

        return $eServices;
    }

    /**
     * Filter services by available provider status
     * 
     * @param Request $request
     * @param Collection $eServices
     */
    private function filterAvailableProvider(Request $request, Collection &$eServices): void
    {
        if ($request->has('available_e_provider')) {
            $eServices = $eServices->filter(function ($element) {
                return $element->eProvider->available;
            });
        }
    }

    /**
     * Sort services by rating
     * 
     * @param Request $request
     * @param Collection $eServices
     */
    private function sortByRating(Request $request, Collection &$eServices): void
    {
        if ($request->has('rating')) {
            $eServices = $eServices->sortBy('rate', SORT_REGULAR, true);
        }
    }

    /**
     * Apply limit and offset to collection
     * 
     * @param Request $request
     * @param Collection $eServices
     */
    private function applyLimitOffset(Request $request, Collection &$eServices): void
    {
        if ($request->has('offset')) {
            $eServices = $eServices->skip($request->get('offset'));
        }

        if ($request->has('limit')) {
            $eServices = $eServices->take($request->get('limit'));
        }
    }

    /**
     * Filter collection based on request parameters
     * 
     * @param Request $request
     * @param Collection $eServices
     */
    private function filterCollection(Request $request, Collection &$eServices): void
    {
        // Additional filtering logic can be added here
    }

    /**
     * Validate price range (min_price <= max_price)
     * 
     * Requirement 3.8: min_price must be <= max_price
     * 
     * @param array $data
     * @param EService|null $service
     * @throws \Exception
     */
    protected function validatePriceRange(array $data, ?EService $service = null): void
    {
        $minPrice = $data['min_price'] ?? ($service ? $service->price : 0);
        $maxPrice = $data['max_price'] ?? ($service ? $service->discount_price : null);

        if ($maxPrice !== null && $minPrice > $maxPrice) {
            throw new \Exception("Minimum price cannot be greater than maximum price.");
        }
    }
}
