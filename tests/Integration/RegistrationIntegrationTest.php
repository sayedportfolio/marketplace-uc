<?php

namespace Tests\Integration;

use App\Models\RegistrationSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.env' => 'local']);
    }

    public function test_user_can_complete_full_registration_flow()
    {
        // Step 1: Start registration with basic info
        $startResponse = $this->postJson('/api/auth/register/start', [
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => '1995-03-20',
            'gender' => 'female',
            'postal_code' => '90210',
        ]);

        $this->assertTrue($startResponse->json('success'));
        $registrationId = $startResponse->json('data.registration_id');

        // Verify session created
        $session = RegistrationSession::find($registrationId);
        $this->assertNotNull($session);
        $this->assertEquals('jane@example.com', $session->email);
        $this->assertEquals('Jane', $session->first_name);
        $this->assertEquals('Smith', $session->last_name);

        // Step 2: Verify email OTP
        $emailVerifyResponse = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $registrationId,
            'otp' => '123456',
        ]);

        $this->assertTrue($emailVerifyResponse->json('success'));
        $session->refresh();
        $this->assertNotNull($session->email_verified_at);

        // Step 3: Submit phone number
        $phoneResponse = $this->postJson('/api/auth/register/submit-phone', [
            'registration_id' => $registrationId,
            'country_code' => '+1',
            'phone_number' => '3105551234',
        ]);

        $this->assertTrue($phoneResponse->json('success'));
        $this->assertStringContainsString('(310)', $phoneResponse->json('data.phone_masked'));

        // Step 4: Verify phone OTP and create account
        $phoneVerifyResponse = $this->postJson('/api/auth/register/verify-phone-otp', [
            'registration_id' => $registrationId,
            'otp' => '123456',
        ]);

        $this->assertTrue($phoneVerifyResponse->json('success'));
        $this->assertTrue($phoneVerifyResponse->json('data.registration_complete'));

        // Verify user created
        $user = User::where('email', 'jane@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Jane', $user->first_name);
        $this->assertEquals('Smith', $user->last_name);
        $this->assertEquals('active', $user->registration_status);
        $this->assertNotNull($user->api_token);

        // Verify registration session deleted
        $this->assertNull(RegistrationSession::find($registrationId));

        // Verify user has customer role
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_user_can_resend_email_otp_and_retry()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->addMinutes(10),
            'email_otp_attempts' => 0,
            'current_step' => 'basic_info',
        ]);

        // First attempt with wrong OTP
        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '000000',
        ]);

        $this->assertFalse($response->json('success'));

        // Resend OTP
        $resendResponse = $this->postJson('/api/auth/register/resend-otp', [
            'registration_id' => $session->id,
            'otp_type' => 'email',
        ]);

        $this->assertTrue($resendResponse->json('success'));

        // Verify with correct OTP
        $verifyResponse = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $this->assertTrue($verifyResponse->json('success'));
    }

    public function test_registration_session_expires_after_24_hours()
    {
        $session = RegistrationSession::factory()->create([
            'expires_at' => Carbon::now()->subMinutes(1),
        ]);

        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $this->assertFalse($response->json('success'));
        $this->assertStringContainsString('expired', strtolower($response->json('message')));
    }

    public function test_otp_expires_after_10_minutes()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->subMinutes(11),
            'current_step' => 'basic_info',
        ]);

        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $this->assertFalse($response->json('success'));
    }

    public function test_max_otp_attempts_prevents_further_verification()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->addMinutes(10),
            'email_otp_attempts' => 3,
            'current_step' => 'basic_info',
        ]);

        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $this->assertFalse($response->json('success'));
        $this->assertEquals(429, $response->status());
    }

    public function test_user_cannot_skip_email_verification()
    {
        $session = RegistrationSession::factory()->create([
            'current_step' => 'basic_info',
            'email_verified_at' => null,
        ]);

        $response = $this->postJson('/api/auth/register/submit-phone', [
            'registration_id' => $session->id,
            'country_code' => '+1',
            'phone_number' => '2025551234',
        ]);

        $this->assertFalse($response->json('success'));
    }

    public function test_user_cannot_skip_phone_verification()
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
            'current_step' => 'phone_collection',
            'phone_verified_at' => null,
        ]);

        $response = $this->postJson('/api/auth/register/verify-phone-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        // Should fail if phone_otp is not set
        $this->assertFalse($response->json('success'));
    }

    public function test_created_user_has_all_required_fields()
    {
        $this->postJson('/api/auth/register/start', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ]);

        $session = RegistrationSession::where('email', 'test@example.com')->first();

        $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $this->postJson('/api/auth/register/submit-phone', [
            'registration_id' => $session->id,
            'country_code' => '+1',
            'phone_number' => '2025551234',
        ]);

        $this->postJson('/api/auth/register/verify-phone-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $user = User::where('email', 'test@example.com')->first();

        $this->assertEquals('Test', $user->first_name);
        $this->assertEquals('User', $user->last_name);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertEquals('+12025551234', $user->phone_number);
        $this->assertEquals('+1', $user->country_code);
        $this->assertEquals('10001', $user->postal_code);
        $this->assertEquals('1990-05-15', $user->date_of_birth->format('Y-m-d'));
        $this->assertEquals('male', $user->gender);
        $this->assertEquals('active', $user->registration_status);
        $this->assertNotNull($user->api_token);
    }
}
