<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceAttributeRequest;
use App\Models\EService;
use App\Models\ServiceQuestion;
use App\Services\ServiceAttributeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Class ServiceAttributeController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ServiceAttributeController extends Controller
{
    protected ServiceAttributeService $attributeService;

    public function __construct(ServiceAttributeService $attributeService)
    {
        $this->attributeService = $attributeService;
    }

    public function index(int $serviceId): JsonResponse
    {
        try {
            $service = EService::findOrFail($serviceId);
            $attributes = $this->attributeService->listAttributes($service);

            $data = $attributes->map(fn($a) => [
                'id'       => $a->id,
                'question' => $a->question,
                'type'     => $a->type,
                'options'  => $a->options,
                'required' => $a->required,
                'order'    => $a->order,
            ]);
        } catch (Exception $e) {
            Log::error('Failed to list service attributes', ['service_id' => $serviceId, 'error' => $e->getMessage()]);
            return $this->sendException($e, 500);
        }
        return $this->sendResponse($data, 'Service attributes retrieved successfully');
    }

    public function store(ServiceAttributeRequest $request, int $serviceId): JsonResponse
    {
        try {
            $service = EService::findOrFail($serviceId);
            $attribute = $this->attributeService->createAttribute($service, $request->validated());
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(['id' => $attribute->id, 'question' => $attribute->question, 'type' => $attribute->type, 'options' => $attribute->options, 'required' => $attribute->required, 'order' => $attribute->order], 'Service attribute created successfully', 201);
    }

    public function update(ServiceAttributeRequest $request, int $id): JsonResponse
    {
        try {
            $attribute = ServiceQuestion::findOrFail($id);
            $updatedAttribute = $this->attributeService->updateAttribute($attribute, $request->validated());
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(['id' => $updatedAttribute->id, 'question' => $updatedAttribute->question, 'type' => $updatedAttribute->type, 'options' => $updatedAttribute->options, 'required' => $updatedAttribute->required, 'order' => $updatedAttribute->order], 'Service attribute updated successfully');
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $attribute = ServiceQuestion::findOrFail($id);
            $this->attributeService->deleteAttribute($attribute);
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(null, 'Service attribute deleted successfully');
    }

    public function reorder(Request $request, int $serviceId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'positions'   => 'required|array',
            'positions.*' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->toArray(), 422);
        }

        try {
            $service = EService::findOrFail($serviceId);
            $this->attributeService->reorderAttributes($service, $request->input('positions'));
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
        return $this->sendResponse(null, 'Service attributes reordered successfully');
    }
}
