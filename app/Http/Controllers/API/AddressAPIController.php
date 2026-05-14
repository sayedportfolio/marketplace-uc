<?php
/*
 * File name: AddressAPIController.php
 * Last modified: 2026.04.04 at 01:40:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Services\AddressService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Prettus\Repository\Exceptions\RepositoryException;

/**
 * Class AddressAPIController
 * @package App\Http\Controllers\API
 * 
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 * Single Responsibility: Only handles HTTP request/response
 * Dependency Inversion: Depends on abstractions (Service layer)
 * No Business Logic inside Controller
 */
class AddressAPIController extends Controller
{
    /**
     * @var AddressService
     */
    private $addressService;

    /**
     * AddressAPIController constructor.
     * @param AddressService $addressService
     */
    public function __construct(AddressService $addressService)
    {
        $this->addressService = $addressService;
    }

    /**
     * Display a listing of the Address.
     * GET|HEAD /addresses
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $addresses = $this->addressService->getAllUserAddresses($request);
            $this->filterCollection($request, $addresses);

            return $this->sendResponse(
                AddressResource::collection($addresses),
                __('lang.retrieved_successfully', ['operator' => __('lang.addresses')])
            );
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Display the specified Address.
     * GET|HEAD /addresses/{id}
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $address = $this->addressService->getUserAddressById($id, $request);

            return $this->sendResponse(
                new AddressResource($address),
                __('lang.retrieved_successfully', ['operator' => __('lang.address')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('Address not found', 404);
        } catch (RepositoryException | Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Store a newly created Address in storage.
     *
     * @param CreateAddressRequest $request
     * @return JsonResponse
     */
    public function store(CreateAddressRequest $request): JsonResponse
    {
        try {
            $address = $this->addressService->createAddress($request->validated());

            return $this->sendResponse(
                new AddressResource($address),
                __('lang.saved_successfully', ['operator' => __('lang.address')])
            );
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Update the specified Address in storage.
     *
     * @param int $id
     * @param UpdateAddressRequest $request
     * @return JsonResponse
     */
    public function update(int $id, UpdateAddressRequest $request): JsonResponse
    {
        try {
            $address = $this->addressService->updateAddress($id, $request->validated());

            return $this->sendResponse(
                new AddressResource($address),
                __('lang.updated_successfully', ['operator' => __('lang.address')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('Address not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    /**
     * Remove the specified Address from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->addressService->deleteAddress($id);

            return $this->sendResponse(
                null,
                __('lang.deleted_successfully', ['operator' => __('lang.address')])
            );
        } catch (ModelNotFoundException) {
            return $this->sendError('Address not found', 404);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }
}
