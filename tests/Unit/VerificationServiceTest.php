<?php
/*
 * File name: VerificationServiceTest.php
 * Last modified: 2026.02.25 at 12:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\EProvider;
use App\Models\EProviderType;
use App\Models\Pincode;
use App\Models\ProviderDocument;
use App\Models\User;
use App\Services\VerificationNotifier;
use App\Services\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected VerificationService $service;
    protected User $admin;
    protected User $vendorUser;
    protected EProvider $vendor;
    protected EProviderType $providerType;

    protected function setUp(): void
    {
        parent::setUp();

        $notifier = $this->app->make(VerificationNotifier::class);
        $this->service = new VerificationService($notifier);

        // Create admin user
        $this->admin = User::factory()->create();

        // Create provider type
        $this->providerType = EProviderType::factory()->create([
            'name' => 'Individual',
        ]);

        // Create vendor user
        $this->vendorUser = User::factory()->create();

        // Create pending vendor
        $this->vendor = EProvider::factory()->create([
            'name' => 'Test Vendor',
            'e_provider_type_id' => $this->providerType->id,
            'accepted' => 'pending',
            'verification_status' => 'pending',
            'business_type' => 'individual',
        ]);

        $this->vendor->users()->attach($this->vendorUser->id);

        // Create documents
        ProviderDocument::factory()->create([
            'provider_id' => $this->vendor->id,
            'document_type' => 'government_id_front',
            'status' => 'pending',
        ]);

        // Create categories and pincodes
        $category = Category::factory()->create();
        $pincode = Pincode::factory()->create();

        $this->vendor->categories()->attach($category->id);
        $this->vendor->pincodes()->attach($pincode->id);
    }

    /** @test */
    public function it_can_list_pending_vendors()
    {
        $vendors = $this->service->listPendingVendors();

        $this->assertCount(1, $vendors);
        $this->assertEquals($this->vendor->id, $vendors->first()->id);
    }

    /** @test */
    public function it_only_lists_pending_vendors()
    {
        // Create approved vendor
        $approvedVendor = EProvider::factory()->create([
            'e_provider_type_id' => $this->providerType->id,
            'accepted' => 'accepted',
        ]);

        $vendors = $this->service->listPendingVendors();

        $this->assertCount(1, $vendors);
        $this->assertEquals($this->vendor->id, $vendors->first()->id);
    }

    /** @test */
    public function it_can_get_vendor_details()
    {
        $details = $this->service->getVendorDetails($this->vendor);

        $this->assertIsArray($details);
        $this->assertEquals($this->vendor->id, $details['id']);
        $this->assertEquals($this->vendor->name, $details['name']);
        $this->assertEquals($this->vendor->business_type, $details['business_type']);
        $this->assertArrayHasKey('documents', $details);
        $this->assertArrayHasKey('categories', $details);
        $this->assertArrayHasKey('pincodes', $details);
    }

    /** @test */
    public function it_can_approve_vendor()
    {
        $this->service->approveVendor($this->vendor, $this->admin);

        $this->vendor->refresh();
        $this->assertEquals('accepted', $this->vendor->accepted);
        $this->assertEquals('approved', $this->vendor->verification_status);
        $this->assertNull($this->vendor->rejection_reason);

        // Check documents updated
        $this->assertEquals('verified', $this->vendor->documents->first()->status);

        // Check audit log
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_approved',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);
    }

    /** @test */
    public function it_can_reject_vendor_with_reason()
    {
        $reason = 'Invalid documents';

        $this->service->rejectVendor($this->vendor, $reason, $this->admin);

        $this->vendor->refresh();
        $this->assertEquals('rejected', $this->vendor->accepted);
        $this->assertEquals('rejected', $this->vendor->verification_status);
        $this->assertEquals($reason, $this->vendor->rejection_reason);

        // Check documents updated
        $this->assertEquals('rejected', $this->vendor->documents->first()->status);

        // Check audit log
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_rejected',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);
    }

    /** @test */
    public function it_can_suspend_vendor()
    {
        // First approve the vendor
        $this->vendor->update(['accepted' => 'accepted']);

        $this->service->suspendVendor($this->vendor, $this->admin);

        $this->vendor->refresh();
        $this->assertEquals('suspended', $this->vendor->accepted);
        $this->assertEquals('suspended', $this->vendor->verification_status);
        $this->assertFalse($this->vendor->available);

        // Check audit log
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_suspended',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);
    }

    /** @test */
    public function it_can_reactivate_vendor()
    {
        // First suspend the vendor
        $this->vendor->update([
            'accepted' => 'suspended',
            'available' => false,
        ]);

        $this->service->reactivateVendor($this->vendor, $this->admin);

        $this->vendor->refresh();
        $this->assertEquals('accepted', $this->vendor->accepted);
        $this->assertEquals('approved', $this->vendor->verification_status);
        $this->assertTrue($this->vendor->available);

        // Check audit log
        $this->assertDatabaseHas('audit_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'vendor_reactivated',
            'entity_type' => 'EProvider',
            'entity_id' => $this->vendor->id,
        ]);
    }

    /** @test */
    public function it_stores_old_and_new_values_in_audit_log()
    {
        $this->service->approveVendor($this->vendor, $this->admin);

        $auditLog = AuditLog::where('entity_id', $this->vendor->id)
            ->where('action', 'vendor_approved')
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertStringContainsString('pending', $auditLog->old_values);
        $this->assertStringContainsString('accepted', $auditLog->new_values);
    }
}
