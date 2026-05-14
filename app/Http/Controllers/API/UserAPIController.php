<?php
/*
 * File name: UserAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResendOtpRequest;
use App\Http\Requests\StartRegistrationRequest;
use App\Http\Requests\SubmitPhoneRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\VerifyEmailOtpRequest;
use App\Http\Requests\VerifyPhoneOtpRequest;
use App\Services\RegistrationService;
use App\Services\UserService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Class UserAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class UserAPIController extends Controller
{
    /** @var UserService */
    private $userService;

    /** @var RegistrationService */
    private $registrationService;

    public function __construct(UserService $userService, RegistrationService $registrationService)
    {
        $this->userService = $userService;
        $this->registrationService = $registrationService;
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $this->validate($request, [
                'email' => 'required|email',
                'password' => 'required',
            ]);
            $user = $this->userService->login(
                $request->input('email'),
                $request->input('password'),
                $request->input('device_token', '')
            );
            return $this->sendResponse($user, 'User retrieved successfully');
        } catch (ValidationException $e) {
            return $this->sendError(array_values($e->errors()));
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 401);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $user = $this->userService->logout($request->input('api_token'));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($user['name'], 'User logout successfully');
    }

    public function user(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            if (!$user) {
                return $this->sendError('Unauthenticated', 401);
            }
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($user, 'User retrieved successfully');
    }

    public function settings(Request $request): JsonResponse
    {
        try {
            $settings = $this->userService->getSettings();
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($settings, 'Settings retrieved successfully');
    }

    public function update(int $id, UpdateUserRequest $request): JsonResponse
    {
        try {
            $user = $this->userService->updateUser($id, $request->except(['api_token']), $request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($user, __('lang.updated_successfully', ['operator' => __('lang.user')]));
    }

    public function updateProfile(UpdateUserRequest $request): JsonResponse
    {
        return $this->update(auth()->id(), $request);
    }

    public function changePassword(Request $request): JsonResponse
    {
        try {
            $this->validate($request, [
                'current_password' => 'required',
                'password' => 'required|min:6|confirmed',
            ]);
            $this->userService->changePassword(
                $request->input('current_password'),
                $request->input('password')
            );
        } catch (ValidationException $e) {
            return $this->sendError(array_values($e->errors()));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse(true, 'Password changed successfully');
    }

    public function sendResetLinkEmail(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['email' => 'required|email|exists:users']);
            $this->userService->sendResetLinkEmail($request->input('email'));
        } catch (ValidationException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendError('Email not configured in your admin panel settings');
        }
        return $this->sendResponse(true, 'Reset link was sent successfully');
    }

    public function destroy(): JsonResponse
    {
        try {
            $user = $this->userService->deleteAuthUser();
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($user, __('lang.deleted_successfully', ['operator' => __('lang.user')]));
    }

    // ============================================================================
    // 4-STEP CUSTOMER REGISTRATION FLOW
    // ============================================================================

    public function startRegistration(StartRegistrationRequest $request): JsonResponse
    {
        try {
            $registrationSession = $this->registrationService->startRegistration($request->validated());
            Log::info('Registration started', ['registration_id' => $registrationSession->id, 'email' => $registrationSession->email]);

            return $this->sendResponse([
                'registration_id' => $registrationSession->id,
                'email'           => $registrationSession->email,
                'next_step'       => 'email_verification',
                'otp_expires_in'  => 600,
            ], 'OTP sent to email', 201);
        } catch (Exception $e) {
            Log::error('Registration start failed', ['error' => $e->getMessage()]);
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function verifyEmailOtp(VerifyEmailOtpRequest $request): JsonResponse
    {
        try {
            $this->registrationService->verifyEmailOtp(
                $request->input('registration_id'),
                $request->input('otp')
            );
            Log::info('Email OTP verified', ['registration_id' => $request->input('registration_id')]);

            return $this->sendResponse([
                'registration_id' => $request->input('registration_id'),
                'next_step'       => 'phone_collection',
            ], 'Email verified successfully');
        } catch (Exception $e) {
            $statusCode = str_contains($e->getMessage(), 'Maximum OTP attempts exceeded') ? 429 : 400;
            return $this->sendError($e->getMessage(), $statusCode);
        }
    }

    public function submitPhone(SubmitPhoneRequest $request): JsonResponse
    {
        try {
            $this->registrationService->submitPhoneNumber(
                $request->input('registration_id'),
                $request->input('country_code'),
                $request->input('phone_number')
            );

            return $this->sendResponse([
                'registration_id' => $request->input('registration_id'),
                'phone_masked'    => $this->maskPhoneNumber($request->input('country_code'), $request->input('phone_number')),
                'next_step'       => 'phone_verification',
                'otp_expires_in'  => 600,
            ], 'OTP sent to phone');
        } catch (Exception $e) {
            return $this->sendError($e->getMessage(), 400);
        }
    }

    public function verifyPhoneOtp(VerifyPhoneOtpRequest $request): JsonResponse
    {
        try {
            $user = $this->registrationService->verifyPhoneOtpAndCreateUser(
                $request->input('registration_id'),
                $request->input('otp')
            );

            return $this->sendResponse([
                'user' => [
                    'id'            => $user->id,
                    'first_name'    => $user->first_name,
                    'last_name'     => $user->last_name,
                    'name'          => $user->name,
                    'email'         => $user->email,
                    'phone_number'  => $user->phone_number,
                    'date_of_birth' => $user->date_of_birth,
                    'gender'        => $user->gender,
                    'postal_code'   => $user->postal_code,
                    'roles'         => $user->roles->pluck('name')->toArray(),
                ],
                'access_token'          => $user->api_token,
                'registration_complete' => true,
            ], 'Phone verified successfully. Account created!', 201);
        } catch (Exception $e) {
            $statusCode = str_contains($e->getMessage(), 'Maximum OTP attempts exceeded') ? 429 : 400;
            return $this->sendError($e->getMessage(), $statusCode);
        }
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        try {
            $this->registrationService->resendOtp(
                $request->input('registration_id'),
                $request->input('otp_type')
            );

            return $this->sendResponse([
                'otp_type'       => $request->input('otp_type'),
                'otp_expires_in' => 600,
            ], 'OTP resent successfully');
        } catch (Exception $e) {
            $statusCode = str_contains($e->getMessage(), 'Cannot resend') ? 429 : 400;
            return $this->sendError($e->getMessage(), $statusCode);
        }
    }

    protected function maskPhoneNumber(string $countryCode, string $phoneNumber): string
    {
        $length = strlen($phoneNumber);
        if ($length >= 10) {
            return "{$countryCode} (" . substr($phoneNumber, 0, 3) . ') ' . substr($phoneNumber, 3, 3) . '-' . substr($phoneNumber, -4);
        }
        return "{$countryCode} " . str_repeat('*', max(0, $length - 4)) . substr($phoneNumber, -4);
    }
}
