<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Success Response — delegates to sendResponse for consistency
     */
    protected function success(string $message, mixed $data = null, int $statusCode = 200): JsonResponse
    {
        return $this->sendResponse($data, $message, $statusCode);
    }

    /**
     * Error Response — delegates to sendError for consistency
     */
    protected function error(string $message, mixed $errors = null, int $statusCode = 400): JsonResponse
    {
        return $this->sendError($errors ?? $message, $statusCode);
    }

    /**
     * Validation Error Response
     */
    protected function validationError(mixed $errors, string $message = 'Validation failed'): JsonResponse
    {
        return $this->sendError($errors, 422);
    }

    /**
     * Unauthorized Response
     */
    protected function unauthorized(string $message = 'Unauthorized. Please login first.'): JsonResponse
    {
        return $this->sendError($message, 401);
    }

    /**
     * Forbidden Response
     */
    protected function forbidden(string $message = 'You do not have permission for this action.'): JsonResponse
    {
        return $this->sendError($message, 403);
    }

    /**
     * Not Found Response
     */
    protected function notFound(string $message = 'Resource not found.'): JsonResponse
    {
        return $this->sendError($message, 404);
    }
}
