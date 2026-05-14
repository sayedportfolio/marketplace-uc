<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Notifications\SmsOtpNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * OTPService
 * 
 * Handles OTP generation, validation, and delivery via email and SMS.
 * 
 * Features:
 * - Development mode: Uses default OTP (123456) for testing
 * - Production mode: Generates random OTP and sends via configured gateways
 * - Ready for email and SMS gateway integration
 * 
 * Task: 2.1 - Create OTPService
 */
class OTPService
{
    /**
     * Default OTP for development/testing
     * Used when APP_ENV is not 'production' or when gateways are not configured
     */
    const DEFAULT_OTP = '123456';

    /**
     * Check if we're in development mode (no real gateway configured)
     * 
     * @return bool
     */
    protected function isDevMode(): bool
    {
        return app()->environment() !== 'production' || 
               (!config('services.email_gateway.enabled', false) && 
                !config('services.sms_gateway.enabled', false));
    }

    /**
     * Generate a 6-digit OTP
     * 
     * In development mode: Returns default OTP (123456)
     * In production mode: Generates random OTP using cryptographically secure random generation
     * 
     * @return string
     */
    public function generateOtp(): string
    {
        if ($this->isDevMode()) {
            Log::info('OTP Service: Using default OTP for development mode', [
                'otp' => self::DEFAULT_OTP,
                'environment' => app()->environment()
            ]);
            return self::DEFAULT_OTP;
        }

        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Send OTP via email notification
     * 
     * In development mode: Logs OTP instead of sending
     * In production mode: Sends via configured email gateway
     * 
     * @param string $email
     * @param string $otp
     * @return void
     * @throws \Exception
     */
    public function sendEmailOtp(string $email, string $otp): void
    {
        try {
            if ($this->isDevMode()) {
                // Development mode: Log OTP instead of sending
                Log::info('OTP Service: Email OTP (Development Mode)', [
                    'email' => $email,
                    'otp' => $otp,
                    'expires_in_minutes' => 10
                ]);
                return;
            }

            // Production mode: Send via configured email gateway
            if (!config('services.email_gateway.enabled', false)) {
                throw new \Exception("Email gateway is not configured");
            }

            // Create a temporary user object for notification
            $user = new User();
            $user->email = $email;
            
            Notification::route('mail', $email)
                ->notify(new EmailOtpNotification($otp));

            Log::info('OTP Service: Email OTP sent successfully', [
                'email' => $email,
                'gateway' => config('services.email_gateway.provider', 'default')
            ]);
        } catch (\Exception $e) {
            Log::error('OTP Service: Failed to send email OTP', [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("We couldn't send the verification email. Please try again or contact support.");
        }
    }

    /**
     * Send OTP via SMS notification
     * 
     * In development mode: Logs OTP instead of sending
     * In production mode: Sends via configured SMS gateway (Twilio, AWS SNS, etc.)
     * 
     * @param string $phoneNumber
     * @param string $otp
     * @return void
     * @throws \Exception
     */
    public function sendSmsOtp(string $phoneNumber, string $otp): void
    {
        try {
            if ($this->isDevMode()) {
                // Development mode: Log OTP instead of sending
                Log::info('OTP Service: SMS OTP (Development Mode)', [
                    'phone_number' => $phoneNumber,
                    'otp' => $otp,
                    'expires_in_minutes' => 10
                ]);
                return;
            }

            // Production mode: Send via configured SMS gateway
            if (!config('services.sms_gateway.enabled', false)) {
                throw new \Exception("SMS gateway is not configured");
            }

            // Create a temporary user object for notification
            $user = new User();
            $user->phone_number = $phoneNumber;
            
            Notification::route('sms', $phoneNumber)
                ->notify(new SmsOtpNotification($otp));

            Log::info('OTP Service: SMS OTP sent successfully', [
                'phone_number' => $phoneNumber,
                'gateway' => config('services.sms_gateway.provider', 'default')
            ]);
        } catch (\Exception $e) {
            Log::error('OTP Service: Failed to send SMS OTP', [
                'phone_number' => $phoneNumber,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("We couldn't send the verification SMS. Please try again or contact support.");
        }
    }

    /**
     * Validate OTP format, expiry, and correctness
     * 
     * In development mode: Accepts both the generated OTP and default OTP (123456)
     * In production mode: Only accepts the generated OTP
     * 
     * @param string $storedOtp
     * @param string $providedOtp
     * @param Carbon $expiresAt
     * @return bool
     */
    public function validateOtp(string $storedOtp, string $providedOtp, Carbon $expiresAt): bool
    {
        // Check if OTP has expired
        if (now()->isAfter($expiresAt)) {
            Log::warning('OTP Service: OTP validation failed - OTP expired', [
                'provided_otp' => $providedOtp,
                'expires_at' => $expiresAt
            ]);
            return false;
        }

        // Trim and compare OTPs
        $storedOtp = trim($storedOtp);
        $providedOtp = trim($providedOtp);

        // In development mode: Accept both stored OTP and default OTP
        if ($this->isDevMode()) {
            $isValid = $storedOtp === $providedOtp || $providedOtp === self::DEFAULT_OTP;
            
            if ($isValid) {
                Log::info('OTP Service: OTP validation successful (Development Mode)', [
                    'provided_otp' => $providedOtp,
                    'is_default_otp' => $providedOtp === self::DEFAULT_OTP
                ]);
            }
            
            return $isValid;
        }

        // In production mode: Only accept the stored OTP
        $isValid = $storedOtp === $providedOtp;

        if (!$isValid) {
            Log::warning('OTP Service: OTP validation failed - Invalid OTP', [
                'provided_otp' => $providedOtp
            ]);
        }

        return $isValid;
    }

    /**
     * Get OTP for testing purposes (development only)
     * 
     * @return string
     */
    public function getDefaultOtp(): string
    {
        return self::DEFAULT_OTP;
    }
}
