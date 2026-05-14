<?php

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\EProviderType;
use App\Models\ProviderDocument;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CleanupRejectedDocumentsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
    }

    /** @test */
    public function command_runs_successfully()
    {
        $exitCode = Artisan::call('documents:cleanup-rejected');
        
        $this->assertEquals(0, $exitCode);
    }

    /** @test */
    public function command_deletes_old_documents_for_rejected_vendors()
    {
        $providerType = EProviderType::factory()->create();
        
        $rejectedVendor = EProvider::factory()->create([
            'accepted' => 'rejected',
            'e_provider_type_id' => $providerType->id,
        ]);

        // Create an old document (100 days old)
        $oldDocument = ProviderDocument::factory()->create([
            'provider_id' => $rejectedVendor->id,
            'created_at' => Carbon::now()->subDays(100),
        ]);

        Storage::disk('private')->put($oldDocument->file_path, 'test content');

        Artisan::call('documents:cleanup-rejected');

        $this->assertDatabaseMissing('provider_documents', [
            'id' => $oldDocument->id,
        ]);
    }


    /** @test */
    public function command_logs_cleanup_actions()
    {
        $providerType = EProviderType::factory()->create();
        
        $rejectedVendor = EProvider::factory()->create([
            'accepted' => 'rejected',
            'e_provider_type_id' => $providerType->id,
        ]);

        $oldDocument = ProviderDocument::factory()->create([
            'provider_id' => $rejectedVendor->id,
            'created_at' => Carbon::now()->subDays(100),
        ]);

        Storage::disk('private')->put($oldDocument->file_path, 'test content');

        Artisan::call('documents:cleanup-rejected');

        // Check that the command output contains expected messages
        $output = Artisan::output();
        $this->assertStringContainsString('Starting cleanup', $output);
        $this->assertStringContainsString('Cleanup completed', $output);
    }

    /** @test */
    public function command_respects_90_day_threshold()
    {
        $providerType = EProviderType::factory()->create();
        
        $rejectedVendor = EProvider::factory()->create([
            'accepted' => 'rejected',
            'e_provider_type_id' => $providerType->id,
        ]);

        // Create a document that's exactly 89 days old (should NOT be deleted)
        $recentDocument = ProviderDocument::factory()->create([
            'provider_id' => $rejectedVendor->id,
            'created_at' => Carbon::now()->subDays(89),
        ]);

        // Create a document that's exactly 91 days old (should be deleted)
        $oldDocument = ProviderDocument::factory()->create([
            'provider_id' => $rejectedVendor->id,
            'created_at' => Carbon::now()->subDays(91),
        ]);

        Storage::disk('private')->put($recentDocument->file_path, 'test content');
        Storage::disk('private')->put($oldDocument->file_path, 'test content');

        Artisan::call('documents:cleanup-rejected');

        // Recent document should still exist
        $this->assertDatabaseHas('provider_documents', [
            'id' => $recentDocument->id,
        ]);

        // Old document should be deleted
        $this->assertDatabaseMissing('provider_documents', [
            'id' => $oldDocument->id,
        ]);
    }
}
