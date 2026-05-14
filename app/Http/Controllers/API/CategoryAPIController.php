<?php
/*
 * File name: CategoryAPIController.php
 * Last modified: 2026.04.04 at 02:02:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Class CategoryAPIController
 * @package App\Http\Controllers\API
 * 
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class CategoryAPIController extends Controller
{
    /**
     * @var CategoryService
     */
    private $categoryService;

    /**
     * CategoryAPIController constructor.
     * @param CategoryService $categoryService
     */
    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    /**
     * Display a listing of the Category.
     * GET|HEAD /categories
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $categories = $this->categoryService->getAllCategories($request);
            $this->filterCollection($request, $categories);

            return $this->sendResponse(
                CategoryResource::collection($categories),
                'Categories retrieved successfully'
            );
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Display the specified Category.
     * GET|HEAD /categories/{id}
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $category = $this->categoryService->getCategoryById($id);

            return $this->sendResponse(
                new CategoryResource($category),
                'Category retrieved successfully'
            );
        } catch (Exception $e) {
            return $this->sendError('Category not found', 404);
        }
    }

    /**
     * Store a newly created Category in storage.
     * POST /api/categories
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:127|unique:categories,name',
            'color' => 'nullable|string|max:36',
            'description' => 'nullable|string',
            'priority' => 'nullable|integer|min:0',
            'featured' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', 422);
        }

        try {
            $category = $this->categoryService->createCategory($request->all());

            return $this->sendResponse(
                new CategoryResource($category),
                'Category created successfully'
            );
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Update the specified Category in storage.
     * PUT /api/categories/{id}
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $category = $this->categoryService->getCategoryById($id);
        } catch (Exception $e) {
            return $this->sendError('Category not found', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:127|unique:categories,name,' . $id,
            'color' => 'nullable|string|max:36',
            'description' => 'nullable|string',
            'priority' => 'nullable|integer|min:0',
            'featured' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', 422);
        }

        try {
            $category = $this->categoryService->updateCategory($category, $request->all());

            return $this->sendResponse(
                new CategoryResource($category),
                'Category updated successfully'
            );
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Remove the specified Category from storage.
     * DELETE /api/categories/{id}
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $category = $this->categoryService->getCategoryById($id);
        } catch (Exception $e) {
            return $this->sendError('Category not found', 404);
        }

        try {
            $this->categoryService->deleteCategory($category);

            return $this->sendResponse(
                ['id' => $id],
                'Category deleted successfully'
            );
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    /**
     * Reorder categories by updating their priority values.
     * POST /api/categories/reorder
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function reorder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'priorities' => 'required|array',
            'priorities.*' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error', 422);
        }

        try {
            $this->categoryService->reorderCategories($request->input('priorities'));

            return $this->sendResponse([], 'Categories reordered successfully');
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
    }
}
