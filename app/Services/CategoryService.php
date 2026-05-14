<?php
/*
 * File name: CategoryService.php
 * Last modified: 2024.02.11
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service for handling Category CRUD operations
 * Implements Requirements 1.1, 1.2, 1.3, 1.4, 1.8 from Milestone 2
 * Implements Requirement 28.5: Invalidate cache on category updates
 */
class CategoryService
{
    /** @var CacheService */
    private $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }
    /**
     * Get all categories with criteria and cache
     * @param $request
     * @return mixed
     * @throws \Exception
     */
    public function getAllCategories($request)
    {
        // Generate cache key based on request parameters
        $cacheKey = $this->cacheService->getCategoryListKey() . ':' . md5(json_encode($request->all()));

        // Cache category list for 1 hour
        return $this->cacheService->remember(
            $cacheKey,
            \App\Services\CacheService::CATEGORY_LIST_TTL,
            function () use ($request) {
                try {
                    $categoryRepository = app(\App\Repositories\CategoryRepository::class);
                    $categoryRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
                    $categoryRepository->pushCriteria(new \App\Criteria\Categories\ParentCriteria($request));
                    $categoryRepository->pushCriteria(new \App\Criteria\Categories\NearCriteria($request));
                    $categoryRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));
                } catch (\Prettus\Repository\Exceptions\RepositoryException $e) {
                    throw $e;
                }
                // Only parent categories
                return $categoryRepository->all();
            }
        );
    }

    /**
     * Get category by id
     * @param int $id
     * @return mixed
     * @throws \Exception
     */
    public function getCategoryById(int $id)
    {
        $categoryRepository = app(\App\Repositories\CategoryRepository::class);
        $category = $categoryRepository->findWithoutFail($id);

        if (empty($category)) {
            throw new \Exception('Category not found');
        }

        return $category;
    }

    /**
     * List all categories ordered by priority
     * 
     * Requirement 1.1: Admin can view all categories
     * Requirement 1.8: Categories are ordered by priority field
     * 
     * @return Collection
     */
    public function listCategories(): Collection
    {
        return Category::query()
            ->whereNull('parent_id') // Only top-level categories
            ->with(['subCategories' => function ($query) {
                $query->orderBy('order');
            }])
            ->orderBy('order')
            ->get();
    }

    /**
     * Create a new category
     * 
     * Requirement 1.1: Admin can create new categories with name and icon upload
     * Requirement 1.5: Category name must be unique
     * 
     * @param array $data
     * @return Category
     * @throws \Exception
     */
    public function createCategory(array $data): Category
    {
        // Validate name uniqueness
        $this->validateNameUniqueness($data['name']);

        DB::beginTransaction();
        try {
            // Create the category
            $category = new Category();
            $category->name = $data['name'];
            $category->color = $data['color'] ?? '#000000';
            $category->description = $data['description'] ?? null;
            $category->order = $data['priority'] ?? 0;
            $category->featured = $data['featured'] ?? false;
            $category->parent_id = $data['parent_id'] ?? null;
            $category->save();

            DB::commit();

            // Invalidate category cache
            $this->cacheService->invalidateCategoryCache();

            Log::info('Category created', [
                'category_id' => $category->id,
                'name' => $category->name,
                'priority' => $category->order,
            ]);

            return $category->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create category', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing category
     * 
     * Requirement 1.2: Admin can edit existing category names and icons
     * 
     * @param Category $category
     * @param array $data
     * @return Category
     * @throws \Exception
     */
    public function updateCategory(Category $category, array $data): Category
    {
        // Validate name uniqueness if name is being changed
        if (isset($data['name']) && $data['name'] !== $category->name) {
            $this->validateNameUniqueness($data['name'], $category->id);
        }

        DB::beginTransaction();
        try {
            // Update category fields
            if (isset($data['name'])) {
                $category->name = $data['name'];
            }
            if (isset($data['color'])) {
                $category->color = $data['color'];
            }
            if (isset($data['description'])) {
                $category->description = $data['description'];
            }
            if (isset($data['priority'])) {
                $category->order = $data['priority'];
            }
            if (isset($data['featured'])) {
                $category->featured = $data['featured'];
            }

            $category->save();

            DB::commit();

            // Invalidate category cache
            $this->cacheService->invalidateCategoryCache();

            Log::info('Category updated', [
                'category_id' => $category->id,
                'name' => $category->name,
            ]);

            return $category->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update category', [
                'category_id' => $category->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Delete a category
     * 
     * Requirement 1.4: Admin can delete categories that have no associated services
     * Requirement 1.9: Prevent deletion of categories that have active services
     * 
     * @param Category $category
     * @return bool
     * @throws \Exception
     */
    public function deleteCategory(Category $category): bool
    {
        // Check if category has associated services
        if ($this->hasActiveServices($category)) {
            throw new \Exception("Cannot delete category '{$category->name}' because it has active services.");
        }

        // Check if category has subcategories
        if ($category->subCategories()->count() > 0) {
            throw new \Exception("Cannot delete category '{$category->name}' because it has subcategories.");
        }

        DB::beginTransaction();
        try {
            $categoryId = $category->id;
            $categoryName = $category->name;

            // Delete associated media (icon)
            $category->clearMediaCollection('image');

            // Delete the category
            $category->delete();

            DB::commit();

            // Invalidate category cache
            $this->cacheService->invalidateCategoryCache();

            Log::info('Category deleted', [
                'category_id' => $categoryId,
                'name' => $categoryName,
            ]);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete category', [
                'category_id' => $category->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Reorder categories by updating their priority values
     * 
     * Requirement 1.3: Admin can reorder categories using priority field
     * Requirement 1.8: Backend stores category display order using integer priority field
     * 
     * @param array $priorities Array of ['id' => priority] pairs
     * @return void
     * @throws \Exception
     */
    public function reorderCategories(array $priorities): void
    {
        DB::beginTransaction();
        try {
            foreach ($priorities as $categoryId => $priority) {
                Category::where('id', $categoryId)
                    ->update(['order' => $priority]);
            }

            DB::commit();

            // Invalidate category cache
            $this->cacheService->invalidateCategoryCache();

            Log::info('Categories reordered', [
                'count' => count($priorities),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reorder categories', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Validate category name uniqueness
     * 
     * Requirement 1.5: Category name must be unique
     * 
     * @param string $name
     * @param int|null $excludeCategoryId
     * @throws \Exception
     */
    protected function validateNameUniqueness(string $name, ?int $excludeCategoryId = null): void
    {
        $query = Category::where('name', $name);

        if ($excludeCategoryId) {
            $query->where('id', '!=', $excludeCategoryId);
        }

        if ($query->exists()) {
            throw new \Exception("A category with the name '{$name}' already exists.");
        }
    }

    /**
     * Check if category has active services
     * 
     * Requirement 1.9: Prevent deletion of categories that have active services
     * 
     * @param Category $category
     * @return bool
     */
    protected function hasActiveServices(Category $category): bool
    {
        // Check direct services
        $hasDirectServices = $category->eServices()->exists();

        // Check services in subcategories
        $hasSubcategoryServices = false;
        foreach ($category->subCategories as $subcategory) {
            if ($subcategory->eServices()->exists()) {
                $hasSubcategoryServices = true;
                break;
            }
        }

        return $hasDirectServices || $hasSubcategoryServices;
    }
}
