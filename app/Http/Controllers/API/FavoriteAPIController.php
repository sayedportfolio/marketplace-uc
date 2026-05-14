<?php
/*
 * File name: FavoriteAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\FavoriteService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class FavoriteAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class FavoriteAPIController extends Controller
{
    /** @var FavoriteService */
    private $favoriteService;

    public function __construct(FavoriteService $favoriteService)
    {
        $this->favoriteService = $favoriteService;
    }

    /**
     * Display a listing of the Favorite.
     * GET|HEAD /favorites
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $favorites = $this->favoriteService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($favorites->toArray(), 'Favorites retrieved successfully');
    }

    /**
     * Display the specified Favorite.
     * GET|HEAD /favorites/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $favorite = $this->favoriteService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($favorite->toArray(), 'Favorite retrieved successfully');
    }

    /**
     * Store a newly created Favorite in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $favorite = $this->favoriteService->create($request->all());
        } catch (Exception $e) {
            return $this->sendError('Favorite not found');
        }
        return $this->sendResponse($favorite->toArray(), __('lang.saved_successfully', ['operator' => __('lang.favorite')]));
    }

    /**
     * Update the specified Favorite in storage.
     */
    public function update($id, Request $request): JsonResponse
    {
        try {
            $favorite = $this->favoriteService->update((int) $id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($favorite->toArray(), __('lang.updated_successfully', ['operator' => __('lang.favorite')]));
    }

    /**
     * Remove the specified Favorite from storage.
     */
    public function destroy($id, Request $request): JsonResponse
    {
        try {
            $this->favoriteService->deleteWhere($request->only('user_id', 'e_service_id'));
        } catch (Exception $e) {
            return $this->sendError('Favorite not found');
        }
        return $this->sendResponse(true, __('lang.deleted_successfully', ['operator' => __('lang.favorite')]));
    }
}
