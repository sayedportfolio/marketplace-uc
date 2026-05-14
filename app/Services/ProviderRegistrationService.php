<?php

namespace App\Services;

use App\Models\RegistrationSession;
use App\Models\User;
use App\Models\EProvider;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * ProviderRegistrationService
 * 
 * Manages the complete 4-step provider registration flow with email and phone OTP verification.
 * 
 * Task: 2.1 - Create ProviderRegistrationService
 */
class ProviderRegistrationService
{
    protected OTPService $otpService;

    public function __construct(OTPService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Start registration with basic information and send email OTP
     * 
     * @param array $data
     * @return RegistrationSession
     * @throws \Exception
     */
    public function startRegistration(array $data): RegistrationSession
    {
        try {
            DB::beginTransaction();

            // Check if a fully registered user already exists with this email
            $existingUser = \App\Models\User::where('email', $data['email'])->first();
            if ($existingUser) {
                DB::rollBack();
                throw new \Exception('An account with this email already exists. Please log in instead.');
            }

            // If an active session already exists for this email, resume it
            // (provider abandoned mid-registration before account was created)
            $existing = RegistrationSession::active()
                ->byEmail($data['email'])
                ->where('type', 'provider')
                ->whereNull('user_id') // user not yet created
                ->latest()
                ->first();

            if ($existing) {
                // Refresh OTP and extend expiry so they can continue
                $emailOtp = $this->otpService->generateOtp();
                $existing->update([
                    'first_name'            => $data['first_name'],
                    'last_name'             => $data['last_name'],
                    'password_hash'         => Hash::make($data['password']),
                    'date_of_birth'         => $data['date_of_birth'],
                    'gender'                => $data['gender'],
                    'postal_code'           => $data['postal_code'] ?? null,
                    'provider_type'         => $data['provider_type'] ?? 'individual',
                    'email_otp'             => $emailOtp,
                    'email_otp_expires_at'  => now()->addMinutes(10),
                    'email_otp_attempts'    => 0,
                    'current_step'          => 'basic_info',
                    'expires_at'            => now()->addHours(24),
                ]);

                $this->otpService->sendEmailOtp($data['email'], $emailOtp);

                DB::commit();
                return $existing;
            }

            // Generate email OTP
            $emailOtp = $this->otpService->generateOtp();

            // Create new registration session
            $registrationSession = RegistrationSession::create([
                'id'                    => (string) Str::uuid(),
                'type'                  => 'provider',
                'first_name'            => $data['first_name'],
                'last_name'             => $data['last_name'],
                'email'                 => $data['email'],
                'password_hash'         => Hash::make($data['password']),
                'date_of_birth'         => $data['date_of_birth'],
                'gender'                => $data['gender'],
                'postal_code'           => $data['postal_code'] ?? null,
                'provider_type'         => $data['provider_type'] ?? 'individual',
                'email_otp'             => $emailOtp,
                'email_otp_expires_at'  => now()->addMinutes(10),
                'email_otp_attempts'    => 0,
                'current_step'          => 'basic_info',
                'expires_at'            => now()->addHours(24),
            ]);

            $this->otpService->sendEmailOtp($data['email'], $emailOtp);

            DB::commit();

            return $registrationSession;
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new \Exception('Registration session not found or has expired.');
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception("We couldn't start your registration. Please try again.");
        }
    }

    /**
     * Verify email OTP and update registration session
     * 
     * @param string $registrationId
     * @param string $otp
     * @return bool
     * @throws \Exception
     */
    public function verifyEmailOtp(string $registrationId, string $otp): bool
    {
        try {
            $session = RegistrationSession::findOrFail($registrationId);

            // Check if session has expired
            if ($session->isExpired()) {
                throw new \Exception("Registration session has expired");
            }

            // Check if email OTP has expired
            if ($session->isEmailOtpExpired()) {
                throw new \Exception("Email OTP has expired");
            }

            // Check if max attempts exceeded
            if ($session->hasExceededEmailOtpAttempts()) {
                throw new \Exception("Maximum OTP attempts exceeded. Please request a new OTP.");
            }

            // Validate OTP
            if (!$this->otpService->validateOtp($session->email_otp, $otp, $session->email_otp_expires_at)) {
                $session->incrementEmailOtpAttempts();
                throw new \Exception("Invalid OTP");
            }

            // Update session
            $session->update([
                'current_step' => 'email_verification',
                'email_verified_at' => now(),
                'email_otp_attempts' => 0,
            ]);

            return true;
        } catch (ModelNotFoundException $e) {
            throw new \Exception('Registration session not found or has expired.');
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Submit phone number and send phone OTP
     * 
     * @param string $registrationId
     * @param string $countryCode
     * @param string $phoneNumber
     * @return void
     * @throws \Exception
     */
    public function submitPhoneNumber(string $registrationId, string $countryCode, string $phoneNumber): void
    {
        try {
            DB::beginTransaction();

            $session = RegistrationSession::findOrFail($registrationId);

            // Check if session has expired
            if ($session->isExpired()) {
                throw new \Exception("Registration session has expired");
            }

            // Check if email is verified — allow re-submission if already on phone step
            if (!in_array($session->current_step, ['email_verification', 'phone_collection'])) {
                throw new \Exception("Email verification required before submitting phone number");
            }

            // Generate phone OTP
            $phoneOtp = $this->otpService->generateOtp();
            $phoneOtpExpiresAt = now()->addMinutes(10);

            // Update session with phone info
            $session->update([
                'country_code' => $countryCode,
                'phone_number' => $phoneNumber,
                'phone_otp' => $phoneOtp,
                'phone_otp_expires_at' => $phoneOtpExpiresAt,
                'phone_otp_attempts' => 0,
                'current_step' => 'phone_collection',
            ]);

            // Send phone OTP
            $this->otpService->sendSmsOtp($phoneNumber, $phoneOtp);

            DB::commit();
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new \Exception('Registration session not found or has expired.');
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Verify phone OTP and create vendor account
     * 
     * @param string $registrationId
     * @param string $otp
     * @return User
     * @throws \Exception
     */
    public function verifyPhoneOtpAndCreateVendor(string $registrationId, string $otp): User
    {
        try {
            DB::beginTransaction();

            $session = RegistrationSession::findOrFail($registrationId);

            // Check if session has expired
            if ($session->isExpired()) {
                throw new \Exception("Registration session has expired");
            }

            // Check if phone OTP has expired
            if ($session->isPhoneOtpExpired()) {
                throw new \Exception("Phone OTP has expired");
            }

            // Check if max attempts exceeded
            if ($session->hasExceededPhoneOtpAttempts()) {
                throw new \Exception("Maximum OTP attempts exceeded. Please request a new OTP.");
            }

            // Validate OTP
            if (!$this->otpService->validateOtp($session->phone_otp, $otp, $session->phone_otp_expires_at)) {
                $session->incrementPhoneOtpAttempts();
                throw new \Exception("Invalid OTP");
            }

            // Create user account
            $user = User::create([
                'first_name' => $session->first_name,
                'last_name' => $session->last_name,
                'name' => $session->first_name . ' ' . $session->last_name,
                'email' => $session->email,
                'phone_number' => $session->phone_number,
                'country_code' => $session->country_code,
                'postal_code' => $session->postal_code,
                'date_of_birth' => $session->date_of_birth,
                'gender' => $session->gender,
                'password' => $session->password_hash,
                'registration_status' => 'active',
                'phone_verified_at' => now(),
                'email_verified_at' => now(),
                'api_token' => $this->generateApiToken(),
            ]);

            // Assign provider role
            $user->assignRole('provider');

            // Create provider profile
            $provider = new EProvider();
            $provider->name = $session->first_name . ' ' . $session->last_name;
            $provider->phone_number = $session->phone_number;
            $provider->mobile_number = $session->phone_number;
            $provider->availability_range = (float) setting('provider_availability_range', 25);
            $provider->available = false;
            $provider->featured = false;
            $provider->verification_status = 'pending';
            $provider->provider_type = $session->provider_type ?? 'individual';
            $provider->business_type = $session->provider_type ?? 'individual';
            $provider->onboarding_step = 0;
            $provider->onboarding_completed_steps = [];
            $provider->save();

            // Associate user with provider
            $provider->users()->attach($user->id);

            // Update session
            $session->update([
                'user_id' => $user->id,
                'current_step' => 'phone_verification',
                'phone_verified_at' => now(),
            ]);

            DB::commit();

            return $user;
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new \Exception('Registration session not found or has expired.');
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Resend OTP for email or phone verification
     * 
     * @param string $registrationId
     * @param string $otpType
     * @return void
     * @throws \Exception
     */
    public function resendOtp(string $registrationId, string $otpType): void
    {
        try {
            DB::beginTransaction();

            $session = RegistrationSession::findOrFail($registrationId);

            // Check if session has expired
            if ($session->isExpired()) {
                throw new \Exception("Registration session has expired");
            }

            if ($otpType === 'email') {
                // Check if can resend email OTP
                if (!$session->canResendEmailOtp()) {
                    throw new \Exception("Cannot resend email OTP at this time. Please wait before requesting another OTP.");
                }

                // Generate new email OTP
                $emailOtp = $this->otpService->generateOtp();
                $emailOtpExpiresAt = now()->addMinutes(10);

                // Update session
                $session->update([
                    'email_otp' => $emailOtp,
                    'email_otp_expires_at' => $emailOtpExpiresAt,
                    'email_otp_attempts' => 0,
                ]);

                // Send email OTP
                $this->otpService->sendEmailOtp($session->email, $emailOtp);
            } elseif ($otpType === 'phone') {
                // Check if can resend phone OTP
                if (!$session->canResendPhoneOtp()) {
                    throw new \Exception("Cannot resend phone OTP at this time. Please wait before requesting another OTP.");
                }

                // Generate new phone OTP
                $phoneOtp = $this->otpService->generateOtp();
                $phoneOtpExpiresAt = now()->addMinutes(10);

                // Update session
                $session->update([
                    'phone_otp' => $phoneOtp,
                    'phone_otp_expires_at' => $phoneOtpExpiresAt,
                    'phone_otp_attempts' => 0,
                ]);

                // Send phone OTP
                $this->otpService->sendSmsOtp($session->phone_number, $phoneOtp);
            } else {
                throw new \Exception("Invalid OTP type. Must be 'email' or 'phone'.");
            }

            DB::commit();
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new \Exception('Registration session not found or has expired.');
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Clean up expired registration sessions
     * 
     * @return int Number of sessions deleted
     */
    public function cleanupExpiredSessions(): int
    {
        return RegistrationSession::expired()->delete();
    }

    /**
     * Generate a 60-character API token
     * 
     * @return string
     */
    protected function generateApiToken(): string
    {
        return Str::random(60);
    }
}
