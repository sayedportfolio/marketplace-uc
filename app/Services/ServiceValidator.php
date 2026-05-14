<?php
/*
 * File name: ServiceValidator.php
 * Last modified: 2024.02.11
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use App\Models\Category;
use App\Models\EService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Service for validating EService data
 * Implements Requirements 3.5, 3.8, 3.9 from Milestone 2
 */
class ServiceValidator
{
    /**
     * Validate service name uniqueness within subcategory
     * 
     * Requirement 3.5: Service name must be unique within subcategory
     * 
     * @param Category $subcategory
     * @param string $name
     * @param int|null $excludeServiceId
     * @return bool
     * @throws ValidationException
     */
    public function validateNameUniqueness(Category $subcategory, string $name, ?int $excludeServiceId = null): bool
    {
        $query = $subcategory->eServices()->where('name', $name);

        if ($excludeServiceId) {
            $query->where('id', '!=', $excludeServiceId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => ["A service with the name '{$name}' already exists in this subcategory."]
            ]);
        }

        return true;
    }

    /**
     * Validate price range (min_price <= max_price)
     * 
     * Requirement 3.8: min_price must be <= max_price
     * 
     * @param float $minPrice
     * @param float|null $maxPrice
     * @return bool
     * @throws ValidationException
     */
    public function validatePriceRange(float $minPrice, ?float $maxPrice): bool
    {
        if ($maxPrice !== null && $minPrice > $maxPrice) {
            throw ValidationException::withMessages([
                'max_price' => ['Maximum price cannot be less than minimum price.'],
                'min_price' => ['Minimum price cannot be greater than maximum price.']
            ]);
        }

        return true;
    }

    /**
     * Validate active status
     * 
     * Requirement 3.9: Validate active status
     * 
     * @param mixed $active
     * @return bool
     * @throws ValidationException
     */
    public function validateActiveStatus($active): bool
    {
        $validator = Validator::make(
            ['active' => $active],
            ['active' => 'required|boolean']
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return true;
    }

    /**
     * Validate service creation data
     * 
     * @param array $data
     * @return bool
     * @throws ValidationException
     */
    public function validateServiceCreation(array $data): bool
    {
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'min_price' => 'required|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'price_unit' => 'required|in:hourly,fixed',
            'duration' => 'nullable|string|max:16',
            'active' => 'boolean',
            'featured' => 'boolean',
            'enable_booking' => 'boolean',
            'e_provider_id' => 'required|exists:e_providers,id',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Validate price range
        if (isset($data['min_price']) && isset($data['max_price'])) {
            $this->validatePriceRange($data['min_price'], $data['max_price']);
        }

        return true;
    }

    /**
     * Validate service update data
     * 
     * @param array $data
     * @return bool
     * @throws ValidationException
     */
    public function validateServiceUpdate(array $data): bool
    {
        $validator = Validator::make($data, [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'min_price' => 'sometimes|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'price_unit' => 'sometimes|in:hourly,fixed',
            'duration' => 'nullable|string|max:16',
            'active' => 'boolean',
            'featured' => 'boolean',
            'enable_booking' => 'boolean',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Validate price range if both prices are provided
        if (isset($data['min_price']) && isset($data['max_price'])) {
            $this->validatePriceRange($data['min_price'], $data['max_price']);
        }

        return true;
    }

    /**
     * Validate service can be deleted
     * 
     * @param EService $service
     * @return bool
     * @throws ValidationException
     */
    public function validateServiceDeletion(EService $service): bool
    {
        // Check if service has active bookings
        $hasActiveBookings = $service->bookings()
            ->whereIn('booking_status_id', [1, 2, 3]) // Pending, Accepted, On the way
            ->exists();

        if ($hasActiveBookings) {
            throw ValidationException::withMessages([
                'service' => ['Cannot delete service with active bookings.']
            ]);
        }

        return true;
    }

    /**
     * Get validation rules for service creation
     * 
     * @return array
     */
    public function getCreationRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'min_price' => 'required|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0|gte:min_price',
            'price_unit' => 'required|in:hourly,fixed',
            'duration' => 'nullable|string|max:16',
            'active' => 'boolean',
            'featured' => 'boolean',
            'enable_booking' => 'boolean',
            'e_provider_id' => 'required|exists:e_providers,id',
        ];
    }

    /**
     * Get validation rules for service update
     * 
     * @return array
     */
    public function getUpdateRules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'min_price' => 'sometimes|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'price_unit' => 'sometimes|in:hourly,fixed',
            'duration' => 'nullable|string|max:16',
            'active' => 'boolean',
            'featured' => 'boolean',
            'enable_booking' => 'boolean',
        ];
    }
}
