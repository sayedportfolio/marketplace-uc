<?php

namespace Tests\Unit;

use App\Models\EProvider;
use App\Models\ProviderDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProviderDocumentStorageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that the private disk is configured correctly.
     *
     * @return void
     */
    public function test_private_disk_is_configured()
    {
        $this->assertTrue(
            array_key_exists('private', config('filesystems.disks')),
            'Private disk should be configured in filesystems.php'
        );

        $privateDisk = config('filesystems.disks.private');
        $this->assertEquals('local', $privateDisk['driver']);
        $this->assertEquals('private', $privateDisk['visibility']);
    }

    /**
     * Test that EProvider model has documents media collection configured.
     *
     * @return void
     */
    public function test_provider_has_documents_collection()
    {
        $provider = EProvider::factory()->create();
        
        // Verify the provider can use media library
        $this->assertTrue(
            method_exists($provider, 'addMedia'),
            'EProvider should have addMedia method from Spatie Media Library'
        );
    }

    /**
     * Test that provider_documents table exists with correct structure.
     *
     * @return void
     */
    public function test_provider_documents_table_structure()
    {
        $this->assertTrue(
            \Schema::hasTable('provider_documents'),
            'provider_documents table should exist'
        );

        $columns = \Schema::getColumnListing('provider_documents');
        
        $expectedColumns = [
            'id',
            'provider_id',
            'document_type',
            'file_path',
            'status',
            'original_filename',
            'file_size',
            'mime_type',
            'created_at',
            'updated_at'
        ];

        foreach ($expectedColumns as $column) {
            $this->assertContains(
                $column,
                $columns,
                "provider_documents table should have {$column} column"
            );
        }
    }

    /**
     * Test that provider_categories pivot table exists with correct structure.
     *
     * @return void
     */
    public function test_provider_categories_table_structure()
    {
        $this->assertTrue(
            \Schema::hasTable('provider_categories'),
            'provider_categories table should exist'
        );

        $columns = \Schema::getColumnListing('provider_categories');
        
        $expectedColumns = [
            'provider_id',
            'category_id',
            'created_at'
        ];

        foreach ($expectedColumns as $column) {
            $this->assertContains(
                $column,
                $columns,
                "provider_categories table should have {$column} column"
            );
        }
    }

    /**
     * Test that ProviderDocument model relationships work correctly.
     *
     * @return void
     */
    public function test_provider_document_relationships()
    {
        $provider = EProvider::factory()->create();
        
        $document = ProviderDocument::create([
            'provider_id' => $provider->id,
            'document_type' => 'government_id_front',
            'file_path' => 'test/path/document.pdf',
            'status' => 'pending',
            'original_filename' => 'id_front.pdf',
            'file_size' => 1024000,
            'mime_type' => 'application/pdf',
        ]);

        // Test provider relationship
        $this->assertInstanceOf(EProvider::class, $document->provider);
        $this->assertEquals($provider->id, $document->provider->id);

        // Test documents relationship from provider
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $provider->documents);
        $this->assertEquals(1, $provider->documents->count());
        $this->assertEquals($document->id, $provider->documents->first()->id);
    }
}
