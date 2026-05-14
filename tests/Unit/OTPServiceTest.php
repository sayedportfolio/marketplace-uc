<?php

namespace Tests\Unit;

use App\Services\OTPService;
use Carbon\Carbon;
use Tests\TestCase;

class OTPServiceTest extends TestCase
{
    private OTPService $otpService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->otpService = app(OTPService::class);
    }

    public function test_generate_otp_returns_six_digits()
    {
        $otp = $this->otpService->generateOtp();
        
        $this->assertIsString($otp);
        $this->assertEquals(6, strlen($otp));
        $this->assertTrue(ctype_digit($otp));
    }

    public function test_generate_otp_in_dev_mode_returns_default_otp()
    {
        config(['app.env' => 'local']);
        
        $otp = $this->otpService->generateOtp();
        
        $this->assertEquals('123456', $otp);
    }

    public function test_validate_otp_accepts_correct_otp()
    {
        $storedOtp = '123456';
        $providedOtp = '123456';
        $expiresAt = Carbon::now()->addMinutes(10);
        
        $result = $this->otpService->validateOtp($storedOtp, $providedOtp, $expiresAt);
        
        $this->assertTrue($result);
    }

    public function test_validate_otp_rejects_incorrect_otp()
    {
        $storedOtp = '123456';
        $providedOtp = '654321';
        $expiresAt = Carbon::now()->addMinutes(10);
        
        $result = $this->otpService->validateOtp($storedOtp, $providedOtp, $expiresAt);
        
        $this->assertFalse($result);
    }

    public function test_validate_otp_rejects_expired_otp()
    {
        $storedOtp = '123456';
        $providedOtp = '123456';
        $expiresAt = Carbon::now()->subMinutes(1);
        
        $result = $this->otpService->validateOtp($storedOtp, $providedOtp, $expiresAt);
        
        $this->assertFalse($result);
    }

    public function test_validate_otp_accepts_default_otp_in_dev_mode()
    {
        config(['app.env' => 'local']);
        
        $storedOtp = '654321';
        $providedOtp = '123456';
        $expiresAt = Carbon::now()->addMinutes(10);
        
        $result = $this->otpService->validateOtp($storedOtp, $providedOtp, $expiresAt);
        
        $this->assertTrue($result);
    }

    public function test_send_email_otp_logs_in_dev_mode()
    {
        config(['app.env' => 'local']);
        
        $this->otpService->sendEmailOtp('test@example.com', '123456');
        
        $this->assertTrue(true); // If no exception, test passes
    }

    public function test_send_sms_otp_logs_in_dev_mode()
    {
        config(['app.env' => 'local']);
        
        $this->otpService->sendSmsOtp('+12025551234', '123456');
        
        $this->assertTrue(true); // If no exception, test passes
    }
}
