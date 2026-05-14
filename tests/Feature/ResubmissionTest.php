<?php

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\ProviderRejection;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ResubmissionTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $admin;
    protected User $vendor;
    protected EProvider $eProvider;
    protected VerificationService $verificationService;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        // Create vendor user
        $this->vendor = User::factory()->create();

        // Create e-provider
        $this->eProvider = EProvider::factory()->create([
            'name' => 'Test Provider',
            'accepted' => 'pending',
        ]);

        $this->eProvider->users()->attach($this->vendor->id);

        $this->verificationService = app(VerificationService::class);
    }

    /** @test */
    public function rejection_sets_can_resubmit_to_true()
    {
        $this->verificationService->rejectVendor(
            $this->eProvider,
            'Documents incomplete',
            $this->admin
        );

        $this->eProvider->refresh();
        $this->assertTrue($this->eProvider->can_resubmit);
        $this->assertEquals(0, $this->eProvider->resubmission_count);
    }

    /** @test */
    public function can_allow_resubmission_with_deadline()
    {
        $deadline = now()->addDays(7);
        
        $this->eProvider->update(['accepted' => 'rejected']);
        $this->eProvider->allowResubmission($deadline);

        $this->assertTrue($this->eProvider->can_resubmit);
        $this->assertEquals($deadline->format('Y-m-d H:i'), $this->eProvider->resubmission_deadline->format('Y-m-d H:i'));
    }

    /** @test */
    public function cannot_allow_resubmission_after_max_attempts()
    {
        $this->eProvider->update([
            'accepted' => 'rejected',
            'resubmission_count' => 3,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Maximum resubmission limit (3) reached');

        $this->eProvider->allowResubmission();
    }

    /** @test */
    public function can_resubmit_application()
    {
        // Reject provider
        $this->verificationService->rejectVendor(
            $this->eProvider,
            'Documents incomplete',
            $this->admin
        );

        $this->eProvider->refresh();

        // Resubmit
        $this->verificationService->resubmitApplication($this->eProvider);

        $this->eProvider->refresh();
        $this->assertEquals('pending', $this->eProvider->accepted);
        $this->assertEquals(1, $this->eProvider->resubmission_count);
        $this->assertFalse($this->eProvider->can_resubmit);
        $this->assertNotNull($this->eProvider->last_resubmitted_at);
        $this->assertNull($this->eProvider->rejection_reason);
    }

    /** @test */
    public function resubmission_marks_rejection_as_resubmitted()
    {
        // Reject provider
        $this->verificationService->rejectVendor(
            $this->eProvider,
            'Documents incomplete',
            $this->admin
        );

        // Resubmit
        $this->verificationService->resubmitApplication($this->eProvider->fresh());

        $rejection = $this->eProvider->rejections()->first();
        $this->assertEquals('resubmitted', $rejection->status);
        $this->assertNotNull($rejection->resubmitted_at);
    }

    /** @test */
    public function scope_rejected_filters_correctly()
    {
        EProvider::factory()->create(['accepted' => 'accepted']);
        EProvider::factory()->create(['accepted' => 'rejected']);
        EProvider::factory()->create(['accepted' => 'pending']);

        $rejected = EProvider::rejected()->get();
        $this->assertCount(1, $rejected);
        $this->assertEquals('rejected', $rejected->first()->accepted);
    }

    /** @test */
    public function scope_can_resubmit_filters_correctly()
    {
        EProvider::factory()->create([
            'accepted' => 'rejected',
            'can_resubmit' => true,
        ]);

        EProvider::factory()->create([
            'accepted' => 'rejected',
            'can_resubmit' => false,
        ]);

        EProvider::factory()->create([
            'accepted' => 'accepted',
            'can_resubmit' => true,
        ]);

        $canResubmit = EProvider::canResubmit()->get();
        $this->assertCount(1, $canResubmit);
    }

    /** @test */
    public function can_check_if_deadline_passed()
    {
        $this->eProvider->update([
            'resubmission_deadline' => now()->subDay(),
        ]);

        $this->assertTrue($this->eProvider->isResubmissionDeadlinePassed());

        $this->eProvider->update([
            'resubmission_deadline' => now()->addDay(),
        ]);

        $this->assertFalse($this->eProvider->isResubmissionDeadlinePassed());
    }

    /** @test */
    public function can_still_resubmit_checks_all_conditions()
    {
        // Can resubmit
        $this->eProvider->update([
            'can_resubmit' => true,
            'resubmission_count' => 1,
            'resubmission_deadline' => now()->addDays(7),
        ]);
        $this->assertTrue($this->eProvider->canStillResubmit());

        // Cannot - max attempts
        $this->eProvider->update(['resubmission_count' => 3]);
        $this->assertFalse($this->eProvider->canStillResubmit());

        // Cannot - deadline passed
        $this->eProvider->update([
            'resubmission_count' => 1,
            'resubmission_deadline' => now()->subDay(),
        ]);
        $this->assertFalse($this->eProvider->canStillResubmit());

        // Cannot - not allowed
        $this->eProvider->update([
            'can_resubmit' => false,
            'resubmission_deadline' => now()->addDays(7),
        ]);
        $this->assertFalse($this->eProvider->canStillResubmit());
    }

    /** @test */
    public function get_resubmission_status_api()
    {
        $this->eProvider->update([
            'accepted' => 'rejected',
            'can_resubmit' => true,
            'resubmission_count' => 1,
            'rejection_reason' => 'Test reason',
        ]);

        $response = $this->actingAs($this->vendor)
            ->getJson('/api/provider/resubmission-status');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'can_resubmit' => true,
                    'resubmission_count' => 1,
                    'max_resubmissions' => 3,
                    'resubmissions_remaining' => 2,
                    'rejection_reason' => 'Test reason',
                ],
            ]);
    }

    /** @test */
    public function can_resubmit_via_api()
    {
        // Reject first
        $this->verificationService->rejectVendor(
            $this->eProvider,
            'Documents incomplete',
            $this->admin
        );

        $response = $this->actingAs($this->vendor)
            ->postJson('/api/provider/resubmit-application');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'verification_status' => 'pending',
                    'resubmission_count' => 1,
                ],
            ]);

        $this->eProvider->refresh();
        $this->assertEquals('pending', $this->eProvider->accepted);
    }

    /** @test */
    public function cannot_resubmit_if_max_attempts_reached()
    {
        $this->eProvider->update([
            'accepted' => 'rejected',
            'can_resubmit' => true,
            'resubmission_count' => 3,
        ]);

        $response = $this->actingAs($this->vendor)
            ->postJson('/api/provider/resubmit-application');

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Maximum resubmission limit (3) reached',
            ]);
    }

    /** @test */
    public function cannot_resubmit_if_deadline_passed()
    {
        $this->eProvider->update([
            'accepted' => 'rejected',
            'can_resubmit' => true,
            'resubmission_count' => 1,
            'resubmission_deadline' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->vendor)
            ->postJson('/api/provider/resubmit-application');

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Resubmission deadline has passed',
            ]);
    }

    /** @test */
    public function cannot_resubmit_if_not_allowed()
    {
        $this->eProvider->update([
            'accepted' => 'rejected',
            'can_resubmit' => false,
        ]);

        $response = $this->actingAs($this->vendor)
            ->postJson('/api/provider/resubmit-application');

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Resubmission not allowed',
            ]);
    }

    /** @test */
    public function multiple_resubmissions_tracked_correctly()
    {
        // First rejection and resubmission
        $this->verificationService->rejectVendor($this->eProvider, 'Reason 1', $this->admin);
        $this->verificationService->resubmitApplication($this->eProvider->fresh());
        
        $this->eProvider->refresh();
        $this->assertEquals(1, $this->eProvider->resubmission_count);

        // Second rejection and resubmission
        $this->verificationService->rejectVendor($this->eProvider, 'Reason 2', $this->admin);
        $this->verificationService->resubmitApplication($this->eProvider->fresh());
        
        $this->eProvider->refresh();
        $this->assertEquals(2, $this->eProvider->resubmission_count);

        // Third rejection and resubmission
        $this->verificationService->rejectVendor($this->eProvider, 'Reason 3', $this->admin);
        $this->verificationService->resubmitApplication($this->eProvider->fresh());
        
        $this->eProvider->refresh();
        $this->assertEquals(3, $this->eProvider->resubmission_count);

        // Fourth rejection - cannot resubmit
        $this->verificationService->rejectVendor($this->eProvider, 'Reason 4', $this->admin);
        
        $this->expectException(\Exception::class);
        $this->verificationService->resubmitApplication($this->eProvider->fresh());
    }
}
