<?php

namespace App\Http\Controllers\API\EProvider;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\VendorStartRegistrationRequest;
use App\Http\Requests\VendorVerifyEmailOtpRequest;
use App\Http\Requests\VendorSubmitPhoneRequest;
use App\Http\Requests\VendorVerifyPhoneOtpRequest;
use App\Http\Requests\VendorResendOtpRequest;
use App\Services\VendorRegistrationService;
use App\Services\VendorUserService;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Class UserAPIController (EProvider)
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class UserAPIController extends Controller
{
    use ApiResponse;

    /** @var VendorUserService */
    private $vendorUserService;

    /** @var VendorRegistrationService */
    private $vendorRegistrationService;

    public function __construct(VendorUserService $vendorUserService, VendorRegistrationService $vendorRegistrationService)
    {
        $this->vendorUserService = $vendorUserService;
        $this->vendorRegistrationService = $vendorRegistrationService;
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['email' => 'required|email', 'password' => 'required']);
            $user = $this->vendorUserService->login($request->input('email'), $request->input('password'), $request->input('device_token', ''));
            return $this->sendResponse($user, 'User retrieved successfully');
        } catch (ValidationException $e) {
            return $this->sendError(array_values($e->errors()));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    public function register(Request $request): JsonResponse
    {
        try {
            $this->validate($request, [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:6|confirmed',
                'phone_number' => 'required|string|max:50|unique:users,phone_number',
                'date_of_birth' => 'required|date|before:-18 years',
                'gender' => 'required|in:male,female,other',
                'provider_type' => 'required|in:individual,business',
            ]);
            $result = $this->vendorUserService->register($request->all());
            return $this->sendResponse($result, 'Vendor registered successfully. Please verify your email with the OTP sent.');
        } catch (ValidationException $e) {
            return $this->sendError(array_values($e->errors()));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $user = $this->vendorUserService->logout($request->input('api_token'));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($user['name'], 'User logout successfully');
    }

    public function user(Request $request): JsonResponse
    {
        $user = $this->vendorUserService->getAuthUser();
        if (!$user) {
            return $this->sendError('User not found', 200);
        }
        return $this->sendResponse($user, 'User retrieved successfully');
    }

    public function settings(Request $request): JsonResponse
    {
        $settings = $this->vendorUserService->getSettings();
        if (!$settings) {
            return $this->sendError('Settings not found', 200);
        }
        return $this->sendResponse($settings, 'Settings retrieved successfully');
    }

    public function update(int $id, UpdateUserRequest $request): JsonResponse
    {
        try {
            $user = $this->vendorUserService->updateUser($id, $request->except(['api_token']), $request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($user, __('lang.updated_successfully', ['operator' => __('lang.user')]));
    }

    public function sendOtp(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['email' => 'required|email|exists:users']);
            $this->vendorUserService->sendOtp($request->input('email'));
        } catch (ValidationException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendError('Email not configured in your admin panel settings: ' . $e->getMessage());
        }
        return $this->sendResponse(true, 'OTP sent successfully to your email');
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['email' => 'required|email|exists:users', 'otp' => 'required|string|size:6']);
            $this->vendorUserService->verifyOtp($request->input('email'), $request->input('otp'));
        } catch (ValidationException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse(true, 'Email verified successfully');
    }

    public function sendResetLinkEmail(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['email' => 'required|email|exists:users']);
            $this->vendorUserService->sendResetLinkEmail($request->input('email'));
        } catch (ValidationException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendError('Email not configured in your admin panel settings');
        }
        return $this->sendResponse(true, 'Reset link was sent successfully');
    }

    public function employees(Request $request): JsonResponse
    {
        try {
            $users = $this->vendorUserService->getEmployees($request);
            $this->filterCollection($request, $users);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($users->toArray(), 'Employees retrieved successfully');
    }

    // ============================================================================
    // 4-STEP VENDOR REGISTRATION FLOW
    // ============================================================================

    public function startRegistration(VendorStartRegistrationRequest $request): JsonResponse
    {
        try {
            $registrationSession = $this->vendorRegistrationService->startRegistration($request->validated());
            Log::info('Vendor registration started', ['registration_id' => $registrationSession->id]);
            return $this->success('Registration started successfully', ['registration_id' => $registrationSession->id], 201);
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    public function verifyEmailOtp(VendorVerifyEmailOtpRequest $request): JsonResponse
    {
        try {
            $this->vendorRegistrationService->verifyEmailOtp($request->input('registration_id'), $request->input('otp'));
            return $this->success('Email OTP verified successfully');
        } catch (Exception $e) {
            $statusCode = str_contains($e->getMessage(), 'Maximum OTP attempts exceeded') ? 429 : 400;
            return $this->error($e->getMessage(), null, $statusCode);
        }
    }

    public function submitPhone(VendorSubmitPhoneRequest $request): JsonResponse
    {
        try {
            $this->vendorRegistrationService->submitPhoneNumber($request->input('registration_id'), $request->input('country_code'), $request->input('phone_number'));
            return $this->success('Phone number submitted successfully');
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    public function verifyPhoneOtp(VendorVerifyPhoneOtpRequest $request): JsonResponse
    {
        try {
            $user = $this->vendorRegistrationService->verifyPhoneOtpAndCreateVendor($request->input('registration_id'), $request->input('otp'));
            $provider = $user->eProviders()->first();
            return $this->success('Account created successfully', [
                'user' => ['id' => $user->id, 'first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email, 'phone_number' => $user->phone_number, 'date_of_birth' => $user->date_of_birth, 'gender' => $user->gender],
                'provider_id' => $provider->id ?? null,
                'accessToken' => $user->api_token,
            ], 201);
        } catch (Exception $e) {
            $statusCode = str_contains($e->getMessage(), 'Maximum OTP attempts exceeded') ? 429 : 400;
            return $this->error($e->getMessage(), null, $statusCode);
        }
    }

    public function resendOtp(VendorResendOtpRequest $request): JsonResponse
    {
        try {
            $this->vendorRegistrationService->resendOtp($request->input('registration_id'), $request->input('otp_type'));
            return $this->success('OTP resent successfully');
        } catch (Exception $e) {
            $statusCode = str_contains($e->getMessage(), 'Cannot resend') ? 429 : 400;
            return $this->error($e->getMessage(), null, $statusCode);
        }
    }
}
