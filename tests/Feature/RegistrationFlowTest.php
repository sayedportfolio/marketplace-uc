<?php

namespace Tests\Feature;

use App\Models\RegistrationSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.env' => 'local']);
    }

    public function test_complete_registration_flow()
    {
        // Step 1: Start registration
        $response = $this->postJson('/api/auth/register/start', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'registration_id',
                'email',
                'next_step',
                'otp_expires_in',
            ],
        ]);

        $registrationId = $response->json('data.registration_id');
        $session = RegistrationSession::where('id', $registrationId)->first();
        $this->assertNotNull($session);
        $this->assertEquals('basic_info', $session->current_step);

        // Step 2: Verify email OTP
        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $registrationId,
            'otp' => '123456',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'registration_id',
                'next_step',
            ],
        ]);

        $session->refresh();
        $this->assertEquals('email_verification', $session->current_step);
        $this->assertNotNull($session->email_verified_at);

        // Step 3: Submit phone number
        $response = $this->postJson('/api/auth/register/submit-phone', [
            'registration_id' => $registrationId,
            'country_code' => '+1',
            'phone_number' => '2025551234',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'registration_id',
                'phone_masked',
                'next_step',
                'otp_expires_in',
            ],
        ]);

        $session->refresh();
        $this->assertEquals('phone_collection', $session->current_step);

        // Step 4: Verify phone OTP
        $response = $this->postJson('/api/auth/register/verify-phone-otp', [
            'registration_id' => $registrationId,
            'otp' => '123456',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'first_name',
                    'last_name',
                    'email',
                    'phone_number',
                    'api_token',
                    'roles',
                ],
                'registration_complete',
            ],
        ]);

        $user = User::where('email', 'john@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('active', $user->registration_status);
        $this->assertNotNull($user->api_token);
        $this->assertFalse(RegistrationSession::where('id', $registrationId)->exists());
    }

    public function test_start_registration_with_invalid_email()
    {
        $response = $this->postJson('/api/auth/register/start', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'invalid-email',
            'password' => 'SecurePass123',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_start_registration_with_weak_password()
    {
        $response = $this->postJson('/api/auth/register/start', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'weak',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('password');
    }

    public function test_start_registration_with_underage_user()
    {
        $response = $this->postJson('/api/auth/register/start', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => now()->subYears(17)->format('Y-m-d'),
            'gender' => 'male',
            'postal_code' => '10001',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('date_of_birth');
    }

    public function test_start_registration_with_duplicate_email()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/auth/register/start', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'existing@example.com',
            'password' => 'SecurePass123',
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'postal_code' => '10001',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_verify_email_otp_with_invalid_otp()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->addMinutes(10),
            'email_otp_attempts' => 0,
        ]);

        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '654321',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['success' => false]);
    }

    public function test_verify_email_otp_with_expired_session()
    {
        $session = RegistrationSession::factory()->create([
            'expires_at' => Carbon::now()->subMinutes(1),
        ]);

        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => $session->id,
            'otp' => '123456',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['success' => false]);
    }

    public function test_submit_phone_with_invalid_phone_format()
    {
        $session = RegistrationSession::factory()->create([
            'current_step' => 'email_verification',
            'email_verified_at' => Carbon::now(),
        ]);

        $response = $this->postJson('/api/auth/register/submit-phone', [
            'registration_id' => $session->id,
            'country_code' => '+1',
            'phone_number' => 'invalid',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('phone_number');
    }

    public function test_resend_otp_for_email()
    {
        $session = RegistrationSession::factory()->create([
            'email_otp' => '123456',
            'email_otp_expires_at' => Carbon::now()->subMinutes(15),
            'current_step' => 'basic_info',
        ]);

        $response = $this->postJson('/api/auth/register/resend-otp', [
            'registration_id' => $session->id,
            'otp_type' => 'email',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $session->refresh();
        $this->assertGreaterThan(Carbon::now(), $session->email_otp_expires_at);
    }

    public function test_resend_otp_for_phone()
    {
        $session = RegistrationSession::factory()->create([
            'phone_otp' => '123456',
            'phone_otp_expires_at' => Carbon::now()->subMinutes(15),
            'current_step' => 'phone_collection',
        ]);

        $response = $this->postJson('/api/auth/register/resend-otp', [
            'registration_id' => $session->id,
            'otp_type' => 'phone',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $session->refresh();
        $this->assertGreaterThan(Carbon::now(), $session->phone_otp_expires_at);
    }

    public function test_verify_phone_otp_with_max_attempts_exceeded()
    {
        $session = RegistrationSession::factory()->create([
            'phone_otp' => '123456',
            'phone_otp_expires_at' => Carbon::now()->addMinutes(10),
            'phone_otp_attempts' => 3,
            'current_step' => 'phone_collection',
        ]);

        $response = $this->postJson('/api/auth/register/verify-phone-otp', [
            'registration_id' => $session->id,
            'otp' => '654321',
        ]);

        $response->assertStatus(429);
    }

    public function test_registration_session_not_found()
    {
        $response = $this->postJson('/api/auth/register/verify-email-otp', [
            'registration_id' => 'invalid-id',
            'otp' => '123456',
        ]);

        $response->assertStatus(404);
    }
}
