<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\EProvider;
use App\Models\EService;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DevController - Development utilities (local/dev environment only)
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class DevController extends Controller
{
    public function deleteProvider(int $id): JsonResponse
    {
        try {
            $provider = EProvider::find($id);
            if (!$provider) {
                return $this->sendError('Provider not found', 404);
            }
            DB::transaction(function () use ($provider) {
                $provider->delete();
                Log::channel('dev')->info('Provider deleted', ['provider_id' => $provider->id, 'deleted_by' => auth()->user()?->email ?? 'system']);
            });
        } catch (Exception $e) {
            return $this->sendError('Failed to delete provider', 500);
        }
        return $this->sendResponse(['id' => $id, 'name' => $provider->name], 'Provider deleted successfully');
    }

    public function deleteUser(int $id): JsonResponse
    {
        try {
            $user = User::find($id);
            if (!$user) {
                return $this->sendError('User not found', 404);
            }
            DB::transaction(function () use ($user) {
                $user->delete();
                Log::channel('dev')->info('User deleted', ['user_id' => $user->id, 'deleted_by' => auth()->user()?->email ?? 'system']);
            });
        } catch (Exception $e) {
            return $this->sendError('Failed to delete user', 500);
        }
        return $this->sendResponse(['id' => $id, 'email' => $user->email], 'User deleted successfully');
    }

    public function deleteService(int $id): JsonResponse
    {
        try {
            $service = EService::find($id);
            if (!$service) {
                return $this->sendError('Service not found', 404);
            }
            DB::transaction(function () use ($service) {
                $service->delete();
                Log::channel('dev')->info('Service deleted', ['service_id' => $service->id, 'deleted_by' => auth()->user()?->email ?? 'system']);
            });
        } catch (Exception $e) {
            return $this->sendError('Failed to delete service', 500);
        }
        return $this->sendResponse(['id' => $id, 'name' => $service->name], 'Service deleted successfully');
    }

    public function deleteBooking(int $id): JsonResponse
    {
        try {
            $booking = Booking::find($id);
            if (!$booking) {
                return $this->sendError('Booking not found', 404);
            }
            DB::transaction(function () use ($booking) {
                $booking->delete();
                Log::channel('dev')->info('Booking deleted', ['booking_id' => $booking->id, 'deleted_by' => auth()->user()?->email ?? 'system']);
            });
        } catch (Exception $e) {
            return $this->sendError('Failed to delete booking', 500);
        }
        return $this->sendResponse(['id' => $id], 'Booking deleted successfully');
    }
}
