<?php
/*
 * File name: EServiceAPIController.php
 * Last modified: 2026.04.04 at 12:20:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

namespace App\Http\Controllers\API\EProvider;

use App\Http\Controllers\Controller;
use App\Services\ServiceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class EServiceController
 * @package App\Http\Controllers\API
 * 
 * REFACTOR: Now properly using Service Layer following Enterprise Architecture
 * - Controller only handles HTTP request/response
 * - All Business Logic moved to ServiceService
 * - Proper Dependency Injection
 */
class EServiceAPIController extends Controller
{
    /**
     * @var ServiceService
     */
    private ServiceService $serviceService;

    /**
     * EServiceAPIController constructor.
     * @param ServiceService $serviceService
     */
    public function __construct(ServiceService $serviceService)
    {
        parent::__construct();
        $this->serviceService = $serviceService;
    }

    /**
     * Display a listing of the EService.
     * GET|HEAD /eServices
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $eServices = $this->serviceService->getProviderServices(
                auth()->id(),
                $request
            );

            $eServices = array_values($eServices->toArray());
        } catch (Exception $e) {
            return $this->sendException($e);
        }

        return $this->sendResponse($eServices, 'E Services retrieved successfully');
    }
}
