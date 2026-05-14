<?php
/*
 * File name: GalleryAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\GalleryService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class GalleryAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class GalleryAPIController extends Controller
{
    /** @var GalleryService */
    private $galleryService;

    public function __construct(GalleryService $galleryService)
    {
        $this->galleryService = $galleryService;
        parent::__construct();
    }

    /**
     * Display a listing of the Gallery.
     * GET|HEAD /galleries
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $galleries = $this->galleryService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($galleries->toArray(), 'Galleries retrieved successfully');
    }

    /**
     * Display the specified Gallery.
     * GET|HEAD /galleries/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $gallery = $this->galleryService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($gallery->toArray(), 'Gallery retrieved successfully');
    }
}
