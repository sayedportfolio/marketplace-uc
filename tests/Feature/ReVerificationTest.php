<?php

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test suite for re-verification workflow
 * 
 * Task: EXT-6 - Re-verification Flow
 * Tests admin requesting re-verification and provider submitting re-verification
 */
class ReVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected VerificationService $verificationService;
    protected User $admin;
    protected EProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->verificationService = app(VerificationService::class);
        
        // Create admin user
        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
        ]);
        
        // Create approved provider
        $this->provider = EProvider::factory()->create([
            'name' => 'Test Provider',
            'accepted' => 'accepted',
            'verification_status' => 'approved',
        ]);
    }

    /** @test */
    public function admin_can_request_reverification()
    {
        $reason = 'Please update your business license document';

        $this->verificationService->requestReVerification(
            $this->provider,
            $reason,
            $this->admin
        );

        $this->provider->refresh();

        $this->assertEquals('re_verification_required', $this->provider->accepted);
        $this->assertEquals('re_verification_required', $this->provider->verification_status);
        $this->assertEquals($reason, $this->provider->reverification_reason);
        $this->assertNotNull($this->provider->reverification_requested_at);
        $this->assertEquals($this->admin->id, $this->provider->reverification_requested_by);
    }

    /** @test */
    public function provider_can_submit_reverification()
    {
        // First, admin requests re-verification
        $this->verificationService->requestReVerification(
            $this->provider,
            'Please update documents',
            $this->admin
        );

        $this->provider->refresh();
        $this->assertEquals('re_verification_required', $this->provider->accepted);

        // Provider submits re-verification
        $this->verificationService->submitReVerification($this->provider);

        $this->provider->refresh();

        $this->assertEquals('pending', $this->provider->accepted);
        $this->assertEquals('pending', $this->provider->verification_status);
    }

    /** @test */
    public function reverification_status_transitions_correctly()
    {
        // Initial: accepted
        $this->assertEquals('accepted', $this->provider->accepted);

        // Admin requests re-verification: accepted → re_verification_required
        $this->verificationService->requestReVerification(
            $this->provider,
            'Update documents',
            $this->admin
        );
        $this->provider->refresh();
        $this->assertEquals('re_verification_required', $this->provider->accepted);

        // Provider submits: re_verification_required → pending
        $this->verificationService->submitReVerification($this->provider);
        $this->provider->refresh();
        $this->assertEquals('pending', $this->provider->accepted);
    }

    /** @test */
    public function admin_endpoint_requests_reverification()
    {
        $this->actingAs($this->admin, 'web');

        $response = $this->postJson("/api/admin/providers/{$this->provider->id}/request-reverification", [
            'reason' => 'Please update your business license',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Re-verification requested successfully',
                'data' => [
                    'provider_id' => $this->provider->id,
                    'status' => 're_verification_required',
                ],
            ]);

        $this->provider->refresh();
        $this->assertEquals('re_verification_required', $this->provider->accepted);
    }

    /** @test */
    public function admin_endpoint_requires_reason()
    {
        $this->actingAs($this->admin, 'web');

        $response = $this->postJson("/api/admin/providers/{$this->provider->id}/request-reverification", [
            'reason' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    /** @test */
    public function admin_endpoint_requires_minimum_reason_length()
    {
        $this->actingAs($this->admin, 'web');

        $response = $this->postJson("/api/admin/providers/{$this->provider->id}/request-reverification", [
            'reason' => 'Short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    /** @test */
    public function admin_endpoint_returns_404_for_nonexistent_provider()
    {
        $this->actingAs($this->admin, 'web');

        $response = $this->postJson('/api/admin/providers/99999/request-reverification', [
            'reason' => 'Please update your documents',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Provider not found',
            ]);
    }

    /** @test */
    public function provider_endpoint_submits_reverification()
    {
        // Setup: Admin requests re-verification
        $this->verificationService->requestReVerification(
            $this->provider,
            'Update documents',
            $this->admin
        );

        // Create provider user
        $providerUser = User::factory()->create();
        $this->provider->users()->attach($providerUser->id);

        $this->actingAs($providerUser, 'api');

        $response = $this->postJson('/api/provider/submit-reverification');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Re-verification submitted successfully. Your application is now under review.',
                'data' => [
                    'provider_id' => $this->provider->id,
                    'verification_status' => 'pending',
                ],
            ]);

        $this->provider->refresh();
        $this->assertEquals('pending', $this->provider->accepted);
    }

    /** @test */
    public function provider_endpoint_returns_error_if_reverification_not_required()
    {
        // Provider is in 'accepted' status, not 're_verification_required'
        $providerUser = User::factory()->create();
        $this->provider->users()->attach($providerUser->id);

        $this->actingAs($providerUser, 'api');

        $response = $this->postJson('/api/provider/submit-reverification');

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Re-verification not required for this provider',
            ]);
    }

    /** @test */
    public function provider_endpoint_returns_404_if_provider_not_found()
    {
        // User without provider
        $user = User::factory()->create();
        $this->actingAs($user, 'api');

        $response = $this->postJson('/api/provider/submit-reverification');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Provider not found',
            ]);
    }

    /** @test */
    public function reverification_reason_is_stored_correctly()
    {
        $reason = 'Your business license has expired. Please upload a renewed license.';

        $this->verificationService->requestReVerification(
            $this->provider,
            $reason,
            $this->admin
        );

        $this->provider->refresh();
        $this->assertEquals($reason, $this->provider->reverification_reason);
    }

    /** @test */
    public function reverification_requested_at_timestamp_is_set()
    {
        $beforeRequest = now();

        $this->verificationService->requestReVerification(
            $this->provider,
            'Update documents',
            $this->admin
        );

        $this->provider->refresh();
        $this->assertNotNull($this->provider->reverification_requested_at);
        $this->assertTrue($this->provider->reverification_requested_at->greaterThanOrEqualTo($beforeRequest));
    }

    /** @test */
    public function reverification_requested_by_is_set_to_admin()
    {
        $this->verificationService->requestReVerification(
            $this->provider,
            'Update documents',
            $this->admin
        );

        $this->provider->refresh();
        $this->assertEquals($this->admin->id, $this->provider->reverification_requested_by);
    }

    /** @test */
    public function multiple_reverification_requests_update_fields()
    {
        // First request
        $this->verificationService->requestReVerification(
            $this->provider,
            'First reason',
            $this->admin
        );
        $this->provider->refresh();
        $firstRequestTime = $this->provider->reverification_requested_at;

        // Provider submits
        $this->verificationService->submitReVerification($this->provider);
        $this->provider->refresh();

        // Admin approves
        $this->provider->update(['accepted' => 'accepted']);

        // Second request
        sleep(1); // Ensure timestamp difference
        $secondAdmin = User::factory()->create();
        $this->verificationService->requestReVerification(
            $this->provider,
            'Second reason',
            $secondAdmin
        );
        $this->provider->refresh();

        $this->assertEquals('Second reason', $this->provider->reverification_reason);
        $this->assertEquals($secondAdmin->id, $this->provider->reverification_requested_by);
        $this->assertTrue($this->provider->reverification_requested_at->greaterThan($firstRequestTime));
    }
}
