<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\EService;
use App\Services\ImageUploadService;
use App\Services\ServiceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Class ServiceController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ServiceController extends Controller
{
    protected ServiceService $serviceService;
    protected ImageUploadService $imageUploadService;

    public function __construct(ServiceService $serviceService, ImageUploadService $imageUploadService)
    {
        $this->serviceService = $serviceService;
        $this->imageUploadService = $imageUploadService;
    }

    public function index(int $subcategoryId): JsonResponse
    {
        try {
            $subcategory = Category::findOrFail($subcategoryId);
            $services = $this->serviceService->listServices($subcategory);

            $data = $services->map(fn($service) => [
                'id'          => $service->id,
                'name'        => $service->name,
                'description' => $service->description,
                'min_price'   => $service->price,
                'max_price'   => $service->discount_price,
                'price_unit'  => $service->price_unit,
                'active'      => $service->available,
                'featured'    => $service->featured,
                'images'      => $service->getMedia('image')->map(fn($m) => ['id' => $m->id, 'url' => $m->getUrl(), 'thumb_url' => $m->getUrl('thumb')]),
            ]);
        } catch (Exception $e) {
            Log::error('Failed to list services', ['subcategory_id' => $subcategoryId, 'error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($data, 'Services retrieved successfully');
    }

    public function show(int $id): JsonResponse
    {
        try {
            $service = EService::with(['categories', 'eProvider'])->findOrFail($id);

            $data = [
                'id'          => $service->id,
                'name'        => $service->name,
                'description' => $service->description,
                'min_price'   => $service->price,
                'max_price'   => $service->discount_price,
                'price_unit'  => $service->price_unit,
                'duration'    => $service->duration,
                'active'      => $service->available,
                'featured'    => $service->featured,
                'categories'  => $service->categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name]),
                'provider'    => ['id' => $service->eProvider->id, 'name' => $service->eProvider->name],
                'images'      => $service->getMedia('image')->map(fn($m) => ['id' => $m->id, 'url' => $m->getUrl(), 'thumb_url' => $m->getUrl('thumb')]),
            ];
        } catch (Exception $e) {
            return $this->sendError('Service not found', 404);
        }
        return $this->sendResponse($data, 'Service retrieved successfully');
    }

    public function store(Request $request, int $subcategoryId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255',
            'description'   => 'nullable|string',
            'min_price'     => 'required|numeric|min:0',
            'max_price'     => 'nullable|numeric|min:0',
            'price_unit'    => 'required|in:hourly,fixed',
            'duration'      => 'nullable|string|max:16',
            'active'        => 'boolean',
            'featured'      => 'boolean',
            'e_provider_id' => 'required|exists:e_providers,id',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $subcategory = Category::findOrFail($subcategoryId);
            $service = $this->serviceService->createService($subcategory, $request->all());
        } catch (Exception $e) {
            Log::error('Failed to create service', ['subcategory_id' => $subcategoryId, 'error' => $e->getMessage()]);
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(['id' => $service->id, 'name' => $service->name, 'description' => $service->description, 'min_price' => $service->price, 'max_price' => $service->discount_price, 'active' => $service->available], 'Service created successfully', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'min_price'   => 'sometimes|numeric|min:0',
            'max_price'   => 'nullable|numeric|min:0',
            'price_unit'  => 'sometimes|in:hourly,fixed',
            'duration'    => 'nullable|string|max:16',
            'active'      => 'boolean',
            'featured'    => 'boolean',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $service = EService::findOrFail($id);
            $updatedService = $this->serviceService->updateService($service, $request->all());
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(['id' => $updatedService->id, 'name' => $updatedService->name, 'description' => $updatedService->description, 'min_price' => $updatedService->price, 'max_price' => $updatedService->discount_price, 'active' => $updatedService->available], 'Service updated successfully');
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $service = EService::findOrFail($id);
            $this->serviceService->deleteService($service);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(null, 'Service deleted successfully');
    }

    public function uploadImages(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'images'   => 'required|array|min:1|max:10',
            'images.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $service = EService::findOrFail($id);
            foreach ($request->file('images') as $image) {
                $this->imageUploadService->validateServiceImage($image);
            }
            $uploadedImages = $this->serviceService->uploadImages($service, $request->file('images'));
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse($uploadedImages, 'Images uploaded successfully');
    }
}
