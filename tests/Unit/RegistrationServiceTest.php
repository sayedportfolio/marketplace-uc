<?php

namespace Tests\Unit;

use App\Models\RegistrationSession;
use App\Models\User;
use App\Services\RegistrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $registrationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registrationService = app(RegistrationService::class);
        config(['app.env' => 'local']);
    }

    public function test_start_registration_creates_session()
    {
        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ];

        $session = $this->registrationService->startRegistration($data);

        $this->assertInstanceOf(RegistrationSession::class, $session);
        $this->assertEquals('john@example.com', $session->email);
        $this->assertEquals('basic_info', $session->current_step);
        $this->assertNotNull($session->email_otp);
        $this->assertNotNull($session->email_otp_expires_at);
    }

    public function test_start_registration_rejects_duplicate_email()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'existing@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ];

        $this->expectException(\Exception::class);
        $this->registrationService->startRegistration($data);
    }

    public function test_verify_email_otp_with_valid_otp()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->addMinutes(10),
            'current_step' => 'basic_info',
        ]);

        $result = $this->registrationService->verifyEmailOtp($session->id, '123456');

        $this->assertTrue($result);
        $session->refresh();
        $this->assertEquals('email_verification', $session->current_step);
        $this->assertNotNull($session->email_verified_at);
    }

    public function test_verify_email_otp_with_invalid_otp()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->addMinutes(10),
            'email_otp_attempts' => 0,
        ]);

        $this->expectException(\Exception::class);
        $this->registrationService->verifyEmailOtp($session->id, '654321');
    }

    public function test_verify_email_otp_with_expired_otp()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->subMinutes(1),
        ]);

        $this->expectException(\Exception::class);
        $this->registrationService->verifyEmailOtp($session->id, '123456');
    }

    public function test_submit_phone_number_updates_session()
    {
        $session = RegistrationSession::factory()->create([
            'current_step' => 'email_verification',
            'email_verified_at' => Carbon::now(),
        ]);

        $this->registrationService->submitPhoneNumber($session->id, '+1', '2025551234');

        $session->refresh();
        $this->assertEquals('+1', $session->country_code);
        $this->assertEquals('2025551234', $session->phone_number);
        $this->assertEquals('phone_collection', $session->current_step);
        $this->assertNotNull($session->phone_otp);
    }

    public function test_verify_phone_otp_and_create_user()
    {
        $session = RegistrationSession::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password_hash' => bcrypt('SecurePass123'),
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
            'country_code' => '+1',
            'phone_number' => '2025551234',
            'phone_otp' => '123456',
            'phone_otp_expires_at' => Carbon::now()->addMinutes(10),
            'current_step' => 'phone_collection',
        ]);

        $user = $this->registrationService->verifyPhoneOtpAndCreateUser($session->id, '123456');

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('john@example.com', $user->email);
        $this->assertEquals('active', $user->registration_status);
        $this->assertNotNull($user->api_token);
        $this->assertFalse(RegistrationSession::where('id', $session->id)->exists());
    }

    public function test_resend_otp_for_email()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->subMinutes(15),
            'current_step' => 'basic_info',
        ]);

        $this->registrationService->resendOtp($session->id, 'email');

        $session->refresh();
        $this->assertNotNull($session->email_otp);
        $this->assertGreaterThan(Carbon::now(), $session->email_otp_expires_at);
    }

    public function test_resend_otp_for_phone()
    {
        $session = RegistrationSession::factory()->create([
            'phone_otp' => '123456',
            'phone_otp_expires_at' => Carbon::now()->subMinutes(15),
            'current_step' => 'phone_collection',
        ]);

        $this->registrationService->resendOtp($session->id, 'phone');

        $session->refresh();
        $this->assertNotNull($session->phone_otp);
        $this->assertGreaterThan(Carbon::now(), $session->phone_otp_expires_at);
    }

    public function test_cleanup_expired_sessions()
    {
        RegistrationSession::factory()->create([
            'expires_at' => Carbon::now()->subMinutes(1),
        ]);

        RegistrationSession::factory()->create([
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        $this->registrationService->cleanupExpiredSessions();

        $this->assertEquals(1, RegistrationSession::count());
    }
}
