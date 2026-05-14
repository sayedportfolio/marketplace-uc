<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\DeliveryAddressService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class DeliveryAddressAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class DeliveryAddressAPIController extends Controller
{
    /** @var DeliveryAddressService */
    private $deliveryAddressService;

    public function __construct(DeliveryAddressService $deliveryAddressService)
    {
        $this->deliveryAddressService = $deliveryAddressService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $deliveryAddresses = $this->deliveryAddressService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($deliveryAddresses->toArray(), 'Delivery Addresses retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $deliveryAddress = $this->deliveryAddressService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($deliveryAddress->toArray(), 'Delivery Address retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $deliveryAddress = $this->deliveryAddressService->createOrUpdate(
                $request->only('address'),
                $request->except('address')
            );
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($deliveryAddress->toArray(), __('lang.saved_successfully', ['operator' => __('lang.delivery_address')]));
    }

    public function update($id, Request $request): JsonResponse
    {
        try {
            $deliveryAddress = $this->deliveryAddressService->update((int) $id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($deliveryAddress->toArray(), __('lang.updated_successfully', ['operator' => __('lang.delivery_address')]));
    }

    public function destroy($id): JsonResponse
    {
        try {
            $address = $this->deliveryAddressService->delete((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($address, __('lang.deleted_successfully', ['operator' => __('lang.delivery_address')]));
    }
}
