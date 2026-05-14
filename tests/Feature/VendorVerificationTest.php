<?php
/*
 * File name: VendorVerificationTest.php
 * Last modified: 2026.02.25 at 12:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\EProvider;
use App\Models\EProviderType;
use App\Models\Pincode;
use App\Models\ProviderDocument;
use App\Models\User;
use App\Notifications\VendorApprovedNotification;
use App\Notifications\VendorRejectedNotification;
use App\Notifications\VendorReactivatedNotification;
use App\Notifications\VendorSuspendedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VendorVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $vendorUser;
    protected EProvider $vendor;
    protected EProviderType $providerType;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user
        $this->admin = User::factory()->create([
            'email' => 'admin@test.com',
        ]);

        // Create provider type
        $this->providerType = EProviderType::factory()->create([
            'name' => 'Individual',
        ]);

        // Create vendor user
        $this->vendorUser = User::factory()->create([
            'email' => 'vendor@test.com',
        ]);

        // Create pending vendor
        $this->vendor = EProvider::factory()->create([
            'name' => 'Test Vendor',
            'e_provider_type_id' => $this->providerType->id,
            'accepted' => 'pending',
            'verification_status' => 'pending',
            'business_type' => 'individual',
            'phone_number' => '1234567890',
        ]);

        // Associate vendor with user
        $this->vendor->users()->attach($this->vendorUser->id);

        // Create some documents
        ProviderDocument::factory()->create([
            'provider_id' => $this->vendor->id,
            'document_type' => 'government_id_front',
            'status' => 'pending',
        ]);

        // Create categories and pincodes
        $category = Category::factory()->create(['name' => 'Plumbing']);
        $pincode = Pincode::factory()->create(['pincode' => '1010']);

        $this->vendor->categories()->attach($category->id);
        $this->vendor->pincodes()->attach($pincode->id);
    }

    /** @test */
    public function it_can_list_pending_vendors()
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/vendors/pending');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1,
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'business_type',
                        'phone_number',
                        'email',
                        'documents_count',
                        'categories_count',
                        'pincodes_count',
                        'created_at',
                    ],
                ],
                'count',
            ]);
    }

    /** @test */
    public function it_can_get_vendor_details()
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/vendors/{$this->vendor->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'business_type',
                    'phone_number',
                    'email',
                    'verification_status',
                    'documents',
                    'categories',
                    'pincodes',
                    'created_at',
                ],
            ]);
    }

    /** @test */
    public function it_can_approve_a_vendor()
    {
        Notification::fake();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/approve");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor approved successfully',
                'data' => [
                    'vendor_id' => $this->vendor->id,
                    'status' => 'accepted',
                ],
            ]);

        // Verify vendor status updated
        $this->vendor->refresh();
        $this->assertEquals('accepted', $this->vendor->accepted);
        $this->assertEquals('approved', $this->vendor->verification_status);
        $this->assertNull($this->vendor->rejection_reason);

        // Verify documents updated
        $this->assertEquals('verified', $this->vendor->documents->first()->status);

        // Verify audit log created
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_approved',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);

        // Verify notification sent
        Notification::assertSentTo(
            $this->vendorUser,
            VendorApprovedNotification::class
        );
    }

    /** @test */
    public function it_cannot_approve_already_approved_vendor()
    {
        $this->vendor->update(['accepted' => 'accepted']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/approve");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Vendor is already approved',
            ]);
    }

    /** @test */
    public function it_can_reject_a_vendor_with_reason()
    {
        Notification::fake();

        $reason = 'Invalid documents provided';

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/reject", [
                'reason' => $reason,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor rejected successfully',
                'data' => [
                    'vendor_id' => $this->vendor->id,
                    'status' => 'rejected',
                    'reason' => $reason,
                ],
            ]);

        // Verify vendor status updated
        $this->vendor->refresh();
        $this->assertEquals('rejected', $this->vendor->accepted);
        $this->assertEquals('rejected', $this->vendor->verification_status);
        $this->assertEquals($reason, $this->vendor->rejection_reason);

        // Verify documents updated
        $this->assertEquals('rejected', $this->vendor->documents->first()->status);

        // Verify audit log created
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_rejected',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);

        // Verify notification sent
        Notification::assertSentTo(
            $this->vendorUser,
            VendorRejectedNotification::class
        );
    }

    /** @test */
    public function it_requires_reason_when_rejecting_vendor()
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/reject", [
                'reason' => '',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed',
            ])
            ->assertJsonValidationErrors(['reason']);
    }

    /** @test */
    public function it_requires_minimum_10_characters_for_rejection_reason()
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/reject", [
                'reason' => 'Short',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }

    /** @test */
    public function it_can_suspend_an_active_vendor()
    {
        Notification::fake();

        // First approve the vendor
        $this->vendor->update([
            'accepted' => 'accepted',
            'verification_status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/suspend");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor suspended successfully',
                'data' => [
                    'vendor_id' => $this->vendor->id,
                    'status' => 'suspended',
                ],
            ]);

        // Verify vendor status updated
        $this->vendor->refresh();
        $this->assertEquals('suspended', $this->vendor->accepted);
        $this->assertEquals('suspended', $this->vendor->verification_status);
        $this->assertFalse($this->vendor->available);

        // Verify audit log created
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_suspended',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);

        // Verify notification sent
        Notification::assertSentTo(
            $this->vendorUser,
            VendorSuspendedNotification::class
        );
    }

    /** @test */
    public function it_cannot_suspend_already_suspended_vendor()
    {
        $this->vendor->update(['accepted' => 'suspended']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/suspend");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Vendor is already suspended',
            ]);
    }

    /** @test */
    public function it_cannot_suspend_non_active_vendor()
    {
        // Vendor is pending
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/suspend");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Only active vendors can be suspended',
            ]);
    }

    /** @test */
    public function it_can_reactivate_a_suspended_vendor()
    {
        Notification::fake();

        // First suspend the vendor
        $this->vendor->update([
            'accepted' => 'suspended',
            'verification_status' => 'suspended',
            'available' => false,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/reactivate");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Vendor reactivated successfully',
                'data' => [
                    'vendor_id' => $this->vendor->id,
                    'status' => 'accepted',
                ],
            ]);

        // Verify vendor status updated
        $this->vendor->refresh();
        $this->assertEquals('accepted', $this->vendor->accepted);
        $this->assertEquals('approved', $this->vendor->verification_status);
        $this->assertTrue($this->vendor->available);

        // Verify audit log created
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_reactivated',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);

        // Verify notification sent
        Notification::assertSentTo(
            $this->vendorUser,
            VendorReactivatedNotification::class
        );
    }

    /** @test */
    public function it_cannot_reactivate_already_active_vendor()
    {
        $this->vendor->update(['accepted' => 'accepted']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/reactivate");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Vendor is already active',
            ]);
    }

    /** @test */
    public function it_cannot_reactivate_non_suspended_vendor()
    {
        // Vendor is pending
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/vendors/{$this->vendor->id}/reactivate");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Only suspended vendors can be reactivated',
            ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_vendor()
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/vendors/99999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Vendor not found',
            ]);
    }

    /** @test */
    public function it_requires_authentication_for_verification_endpoints()
    {
        $response = $this->getJson('/api/admin/vendors/pending');
        $response->assertStatus(401);

        $response = $this->getJson("/api/admin/vendors/{$this->vendor->id}");
        $response->assertStatus(401);

        $response = $this->postJson("/api/admin/vendors/{$this->vendor->id}/approve");
        $response->assertStatus(401);

        $response = $this->postJson("/api/admin/vendors/{$this->vendor->id}/reject", [
            'reason' => 'Test reason',
        ]);
        $response->assertStatus(401);

        $response = $this->postJson("/api/admin/vendors/{$this->vendor->id}/suspend");
        $response->assertStatus(401);

        $response = $this->postJson("/api/admin/vendors/{$this->vendor->id}/reactivate");
        $response->assertStatus(401);
    }
}
