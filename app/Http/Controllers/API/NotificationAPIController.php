<?php
/*
 * File name: NotificationAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class NotificationAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class NotificationAPIController extends Controller
{
    /** @var NotificationService */
    private $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
        parent::__construct();
    }

    /**
     * Display a listing of the Notification.
     * GET|HEAD /notifications
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $notifications = $this->notificationService->getAll($request);
            $this->filterCollection($request, $notifications);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($notifications->toArray(), 'Notifications retrieved successfully');
    }

    /**
     * Display a count of unread Notifications.
     * GET|HEAD /notifications/count
     */
    public function count(Request $request): JsonResponse
    {
        try {
            $count = $this->notificationService->countUnread($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($count, 'Notifications count retrieved successfully');
    }

    /**
     * Store a newly created Notification in storage.
     * POST /notifications
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $this->notificationService->sendMessage(
                $request->get('users'),
                $request->get('from'),
                $request->get('text'),
                $request->get('id')
            );
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse(true, __('lang.saved_successfully', ['operator' => __('lang.notification')]));
    }

    /**
     * Display the specified Notification.
     * GET|HEAD /notifications/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $notification = $this->notificationService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($notification->toArray(), 'Notification retrieved successfully');
    }

    /**
     * Update the specified Notification in storage.
     */
    public function update($id, Request $request): JsonResponse
    {
        try {
            $notification = $this->notificationService->update((int) $id, $request->all());
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($notification->toArray(), __('lang.saved_successfully', ['operator' => __('lang.notification')]));
    }

    /**
     * Remove the specified Notification from storage.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $notification = $this->notificationService->delete((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($notification, __('lang.deleted_successfully', ['operator' => __('lang.notification')]));
    }
}
