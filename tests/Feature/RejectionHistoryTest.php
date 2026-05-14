<?php

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\ProviderRejection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class RejectionHistoryTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $admin;
    protected User $vendor;
    protected EProvider $eProvider;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->admin = User::factory()->create([
            'email' => 'admin@test.com',
        ]);
        $this->admin->assignRole('admin');

        // Create vendor user
        $this->vendor = User::factory()->create([
            'email' => 'vendor@test.com',
        ]);

        // Create e-provider
        $this->eProvider = EProvider::factory()->create([
            'name' => 'Test Provider',
            'accepted' => 'pending',
        ]);

        // Associate vendor with e-provider
        $this->eProvider->users()->attach($this->vendor->id);
    }

    /** @test */
    public function rejection_creates_history_record()
    {
        $reason = 'Documents are incomplete and need verification.';

        $this->actingAs($this->admin)
            ->postJson("/api/admin/providers/{$this->eProvider->id}/reject", [
                'reason' => $reason,
            ]);

        $this->assertDatabaseHas('provider_rejections', [
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => $reason,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function can_retrieve_rejection_history()
    {
        // Create rejection record
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'First rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/admin/providers/{$this->eProvider->id}/rejection-history");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'provider_id' => $this->eProvider->id,
                    'provider_name' => 'Test Provider',
                    'total_rejections' => 1,
                ],
            ]);

        $rejections = $response->json('data.rejections');
        $this->assertCount(1, $rejections);
        $this->assertEquals('First rejection', $rejections[0]['rejection_reason']);
    }

    /** @test */
    public function multiple_rejections_are_tracked()
    {
        // First rejection
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'First rejection',
            'rejected_at' => now()->subDays(5),
            'status' => 'resubmitted',
        ]);

        // Second rejection
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Second rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/admin/providers/{$this->eProvider->id}/rejection-history");

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertEquals(2, $data['total_rejections']);
        $this->assertCount(2, $data['rejections']);
    }

    /** @test */
    public function rejection_history_ordered_by_date_desc()
    {
        // Older rejection
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Older rejection',
            'rejected_at' => now()->subDays(10),
            'status' => 'resolved',
        ]);

        // Newer rejection
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Newer rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/admin/providers/{$this->eProvider->id}/rejection-history");

        $rejections = $response->json('data.rejections');
        $this->assertEquals('Newer rejection', $rejections[0]['rejection_reason']);
        $this->assertEquals('Older rejection', $rejections[1]['rejection_reason']);
    }

    /** @test */
    public function can_mark_rejection_as_resubmitted()
    {
        $rejection = ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Test rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $result = $rejection->markAsResubmitted();

        $this->assertTrue($result);
        $this->assertEquals('resubmitted', $rejection->fresh()->status);
        $this->assertNotNull($rejection->fresh()->resubmitted_at);
    }

    /** @test */
    public function can_mark_rejection_as_resolved()
    {
        $rejection = ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Test rejection',
            'rejected_at' => now(),
            'status' => 'resubmitted',
            'resubmitted_at' => now(),
        ]);

        $result = $rejection->markAsResolved();

        $this->assertTrue($result);
        $this->assertEquals('resolved', $rejection->fresh()->status);
    }

    /** @test */
    public function scope_pending_filters_correctly()
    {
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Pending rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Resolved rejection',
            'rejected_at' => now(),
            'status' => 'resolved',
        ]);

        $pending = ProviderRejection::pending()->get();
        $this->assertCount(1, $pending);
        $this->assertEquals('pending', $pending->first()->status);
    }

    /** @test */
    public function scope_resubmitted_filters_correctly()
    {
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Resubmitted rejection',
            'rejected_at' => now(),
            'status' => 'resubmitted',
            'resubmitted_at' => now(),
        ]);

        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Pending rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $resubmitted = ProviderRejection::resubmitted()->get();
        $this->assertCount(1, $resubmitted);
        $this->assertEquals('resubmitted', $resubmitted->first()->status);
    }

    /** @test */
    public function scope_resolved_filters_correctly()
    {
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Resolved rejection',
            'rejected_at' => now(),
            'status' => 'resolved',
        ]);

        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Pending rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $resolved = ProviderRejection::resolved()->get();
        $this->assertCount(1, $resolved);
        $this->assertEquals('resolved', $resolved->first()->status);
    }

    /** @test */
    public function rejection_history_includes_admin_details()
    {
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Test rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/admin/providers/{$this->eProvider->id}/rejection-history");

        $rejections = $response->json('data.rejections');
        $this->assertEquals($this->admin->name, $rejections[0]['rejected_by']);
        $this->assertEquals($this->admin->email, $rejections[0]['rejected_by_email']);
    }

    /** @test */
    public function provider_has_rejection_count_attribute()
    {
        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'First rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Second rejection',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $this->assertEquals(2, $this->eProvider->rejection_count);
    }

    /** @test */
    public function rejection_history_returns_404_for_nonexistent_provider()
    {
        $response = $this->actingAs($this->admin)
            ->getJson("/api/admin/providers/99999/rejection-history");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Provider not found',
            ]);
    }

    /** @test */
    public function status_text_attribute_returns_readable_text()
    {
        $rejection = ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Test',
            'rejected_at' => now(),
            'status' => 'pending',
        ]);

        $this->assertEquals('Awaiting Resubmission', $rejection->status_text);

        $rejection->update(['status' => 'resubmitted']);
        $this->assertEquals('Resubmitted', $rejection->fresh()->status_text);

        $rejection->update(['status' => 'resolved']);
        $this->assertEquals('Resolved (Approved)', $rejection->fresh()->status_text);
    }

    /** @test */
    public function days_since_rejection_attribute_calculates_correctly()
    {
        $rejection = ProviderRejection::create([
            'provider_id' => $this->eProvider->id,
            'rejected_by_user_id' => $this->admin->id,
            'rejection_reason' => 'Test',
            'rejected_at' => now()->subDays(5),
            'status' => 'pending',
        ]);

        $this->assertEquals(5, $rejection->days_since_rejection);
    }
}
