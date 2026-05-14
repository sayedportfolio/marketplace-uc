<?php
/*
 * File name: DocumentUploadTest.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace Tests\Feature;

use App\Models\EProvider;
use App\Models\ProviderDocument;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected EProvider $provider;
    protected DocumentService $documentService;

    protected function setUp(): void
    {
        parent::setUp();
        
        Storage::fake('private');
        
        $this->documentService = app(DocumentService::class);
        
        // Create a user with provider role
        $this->user = User::factory()->create();
        $this->user->assignRole('provider');
        
        // Create a provider associated with the user
        $this->provider = EProvider::factory()->create();
        $this->provider->users()->attach($this->user->id);
    }

    /** @test */
    public function it_validates_file_format()
    {
        // Valid formats
        $pdfFile = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');
        $this->assertTrue($this->documentService->validateFile($pdfFile));
        
        $jpegFile = UploadedFile::fake()->image('photo.jpg');
        $this->assertTrue($this->documentService->validateFile($jpegFile));
        
        $pngFile = UploadedFile::fake()->image('photo.png');
        $this->assertTrue($this->documentService->validateFile($pngFile));
        
        // Invalid format
        $txtFile = UploadedFile::fake()->create('document.txt', 1024, 'text/plain');
        $this->assertFalse($this->documentService->validateFile($txtFile));
    }

    /** @test */
    public function it_validates_file_size()
    {
        // Valid size (under 5MB)
        $validFile = UploadedFile::fake()->create('document.pdf', 4096, 'application/pdf');
        $this->assertTrue($this->documentService->validateFile($validFile));
        
        // Invalid size (over 5MB)
        $largeFile = UploadedFile::fake()->create('large.pdf', 6144, 'application/pdf');
        $this->assertFalse($this->documentService->validateFile($largeFile));
    }

    /** @test */
    public function it_scans_for_malware()
    {
        // Clean file
        $cleanFile = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');
        $this->assertTrue($this->documentService->scanForMalware($cleanFile));
    }

    /** @test */
    public function it_uploads_document_successfully()
    {
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $document = $this->documentService->uploadDocument(
            $this->provider,
            $file,
            'government_id_front'
        );
        
        $this->assertInstanceOf(ProviderDocument::class, $document);
        $this->assertEquals($this->provider->id, $document->provider_id);
        $this->assertEquals('government_id_front', $document->document_type);
        $this->assertEquals('pending', $document->status);
        $this->assertEquals('id_front.pdf', $document->original_filename);
        $this->assertDatabaseHas('provider_documents', [
            'provider_id' => $this->provider->id,
            'document_type' => 'government_id_front',
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function it_deletes_document_successfully()
    {
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $document = $this->documentService->uploadDocument(
            $this->provider,
            $file,
            'government_id_front'
        );
        
        $documentId = $document->id;
        
        $result = $this->documentService->deleteDocument($document);
        
        $this->assertTrue($result);
        $this->assertDatabaseMissing('provider_documents', [
            'id' => $documentId,
        ]);
    }

    /** @test */
    public function it_uploads_document_via_api()
    {
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/vendor/documents', [
                'file' => $file,
                'document_type' => 'government_id_front',
            ]);
        
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Document uploaded successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'document_id',
                    'document_type',
                    'status',
                    'uploaded_at',
                ],
            ]);
        
        $this->assertDatabaseHas('provider_documents', [
            'provider_id' => $this->provider->id,
            'document_type' => 'government_id_front',
        ]);
    }

    /** @test */
    public function it_rejects_invalid_file_format_via_api()
    {
        $file = UploadedFile::fake()->create('document.txt', 1024, 'text/plain');
        
        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/vendor/documents', [
                'file' => $file,
                'document_type' => 'government_id_front',
            ]);
        
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /** @test */
    public function it_rejects_oversized_file_via_api()
    {
        $file = UploadedFile::fake()->create('large.pdf', 6144, 'application/pdf');
        
        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/vendor/documents', [
                'file' => $file,
                'document_type' => 'government_id_front',
            ]);
        
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    /** @test */
    public function it_requires_authentication_for_upload()
    {
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $response = $this->postJson('/api/vendor/documents', [
            'file' => $file,
            'document_type' => 'government_id_front',
        ]);
        
        $response->assertStatus(401);
    }

    /** @test */
    public function it_deletes_document_via_api()
    {
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $document = $this->documentService->uploadDocument(
            $this->provider,
            $file,
            'government_id_front'
        );
        
        $response = $this->actingAs($this->user, 'api')
            ->deleteJson("/api/vendor/documents/{$document->id}");
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Document deleted successfully',
            ]);
        
        $this->assertDatabaseMissing('provider_documents', [
            'id' => $document->id,
        ]);
    }

    /** @test */
    public function it_prevents_deleting_other_providers_documents()
    {
        // Create another provider
        $otherProvider = EProvider::factory()->create();
        
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $document = $this->documentService->uploadDocument(
            $otherProvider,
            $file,
            'government_id_front'
        );
        
        $response = $this->actingAs($this->user, 'api')
            ->deleteJson("/api/vendor/documents/{$document->id}");
        
        $response->assertStatus(404);
        
        // Document should still exist
        $this->assertDatabaseHas('provider_documents', [
            'id' => $document->id,
        ]);
    }

    /** @test */
    public function it_requires_valid_document_type()
    {
        $file = UploadedFile::fake()->create('id_front.pdf', 1024, 'application/pdf');
        
        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/vendor/documents', [
                'file' => $file,
                'document_type' => 'invalid_type',
            ]);
        
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['document_type']);
    }

    /** @test */
    public function it_cleans_up_rejected_documents()
    {
        // Create a rejected provider
        $rejectedProvider = EProvider::factory()->create([
            'accepted' => 'rejected',
        ]);
        
        // Create an old document (91 days ago)
        $oldDocument = ProviderDocument::create([
            'provider_id' => $rejectedProvider->id,
            'document_type' => 'government_id_front',
            'file_path' => 'test/path.pdf',
            'status' => 'pending',
            'original_filename' => 'test.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'created_at' => now()->subDays(91),
        ]);
        
        // Create a recent document (30 days ago)
        $recentDocument = ProviderDocument::create([
            'provider_id' => $rejectedProvider->id,
            'document_type' => 'government_id_back',
            'file_path' => 'test/path2.pdf',
            'status' => 'pending',
            'original_filename' => 'test2.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'created_at' => now()->subDays(30),
        ]);
        
        $count = $this->documentService->cleanupRejectedDocuments();
        
        $this->assertEquals(1, $count);
        $this->assertDatabaseMissing('provider_documents', [
            'id' => $oldDocument->id,
        ]);
        $this->assertDatabaseHas('provider_documents', [
            'id' => $recentDocument->id,
        ]);
    }
}
