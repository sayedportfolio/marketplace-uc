<?php

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ApprovalCommentsTest extends TestCase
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
    public function admin_can_approve_vendor_with_comment()
    {
        $comment = 'Great documentation and professional setup. Approved!';

        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/approve", [
                'comment' => $comment,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor approved successfully',
            ]);

        $this->eProvider->refresh();
        $this->assertEquals('accepted', $this->eProvider->accepted);
        $this->assertEquals($comment, $this->eProvider->approval_comment);
        $this->assertEquals($this->admin->id, $this->eProvider->approved_by_user_id);
    }

    /** @test */
    public function admin_can_approve_vendor_without_comment()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/approve");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor approved successfully',
            ]);

        $this->eProvider->refresh();
        $this->assertEquals('accepted', $this->eProvider->accepted);
        $this->assertNull($this->eProvider->approval_comment);
        $this->assertEquals($this->admin->id, $this->eProvider->approved_by_user_id);
    }

    /** @test */
    public function approval_comment_cannot_exceed_500_characters()
    {
        $longComment = str_repeat('a', 501);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/approve", [
                'comment' => $longComment,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['comment']);
    }

    /** @test */
    public function approval_comment_is_optional()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/approve", [
                'comment' => '',
            ]);

        $response->assertStatus(200);

        $this->eProvider->refresh();
        $this->assertNull($this->eProvider->approval_comment);
    }

    /** @test */
    public function rejection_comment_is_still_required_and_minimum_10_characters()
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/reject", [
                'reason' => 'Short',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    /** @test */
    public function rejection_with_valid_comment_works()
    {
        $reason = 'Documents are incomplete and business information needs verification.';

        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/reject", [
                'reason' => $reason,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor rejected successfully',
            ]);

        $this->eProvider->refresh();
        $this->assertEquals('rejected', $this->eProvider->accepted);
        $this->assertEquals($reason, $this->eProvider->rejection_reason);
    }

    /** @test */
    public function vendor_details_include_approval_comment_and_approved_by()
    {
        // Approve with comment
        $comment = 'Excellent provider with complete documentation.';
        $this->eProvider->update([
            'accepted' => 'accepted',
            'approval_comment' => $comment,
            'approved_by_user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/admin/vendors/{$this->eProvider->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'approval_comment' => $comment,
                    'approved_by' => $this->admin->name,
                ],
            ]);
    }

    /** @test */
    public function approval_comment_is_stored_in_audit_log()
    {
        $comment = 'Approved after thorough review.';

        $this->actingAs($this->admin)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/approve", [
                'comment' => $comment,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_approved',
            'entity_type' => 'EProvider',
            'entity_id' => $this->eProvider->id,
        ]);

        $auditLog = \App\Models\AuditLog::where('entity_id', $this->eProvider->id)
            ->where('action', 'vendor_approved')
            ->first();

        $newValues = json_decode($auditLog->new_values, true);
        $this->assertEquals($comment, $newValues['approval_comment']);
    }

    /** @test */
    public function only_admin_can_approve_with_comments()
    {
        $comment = 'Trying to approve as vendor';

        $response = $this->actingAs($this->vendor)
            ->postJson("/api/admin/vendors/{$this->eProvider->id}/approve", [
                'comment' => $comment,
            ]);

        $response->assertStatus(403);

        $this->eProvider->refresh();
        $this->assertEquals('pending', $this->eProvider->accepted);
        $this->assertNull($this->eProvider->approval_comment);
    }
}
