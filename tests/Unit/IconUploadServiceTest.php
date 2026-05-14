<?php

namespace Tests\Unit;

use App\Services\IconUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Test IconUploadService
 * Validates Requirements 1.6, 1.7, 14.2, and 21.1
 */
class IconUploadServiceTest extends TestCase
{
    private IconUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new IconUploadService();
        Storage::fake('public');
    }

    /**
     * Test that valid JPEG file passes validation
     * Requirement 1.6: Accept JPEG format
     */
    public function test_validates_jpeg_file()
    {
        $file = UploadedFile::fake()->image('icon.jpg')->size(1024); // 1MB
        
        $result = $this->service->validateCategoryIcon($file);
        
        $this->assertTrue($result);
    }

    /**
     * Test that valid PNG file passes validation
     * Requirement 1.6: Accept PNG format
     */
    public function test_validates_png_file()
    {
        $file = UploadedFile::fake()->image('icon.png')->size(1024); // 1MB
        
        $result = $this->service->validateCategoryIcon($file);
        
        $this->assertTrue($result);
    }

    /**
     * Test that file exceeding 2MB is rejected
     * Requirement 1.7: Max 2MB file size
     */
    public function test_rejects_file_exceeding_2mb()
    {
        $this->expectException(ValidationException::class);
        
        $file = UploadedFile::fake()->image('icon.jpg')->size(3072); // 3MB
        
        $this->service->validateCategoryIcon($file);
    }

    /**
     * Test that file at exactly 2MB passes validation
     * Requirement 1.7: Max 2MB file size
     */
    public function test_accepts_file_at_2mb_limit()
    {
        $file = UploadedFile::fake()->image('icon.jpg')->size(2048); // 2MB
        
        $result = $this->service->validateCategoryIcon($file);
        
        $this->assertTrue($result);
    }

    /**
     * Test that invalid file type is rejected
     * Requirement 1.6: Only accept JPEG, PNG, SVG, WebP
     */
    public function test_rejects_invalid_file_type()
    {
        $this->expectException(ValidationException::class);
        
        $file = UploadedFile::fake()->create('document.pdf', 1024);
        
        $this->service->validateCategoryIcon($file);
    }

    /**
     * Test getAllowedMimeTypes returns correct types
     */
    public function test_get_allowed_mime_types()
    {
        $mimeTypes = $this->service->getAllowedMimeTypes();
        
        $this->assertIsArray($mimeTypes);
        $this->assertContains('image/jpeg', $mimeTypes);
        $this->assertContains('image/png', $mimeTypes);
        $this->assertContains('image/svg+xml', $mimeTypes);
        $this->assertContains('image/webp', $mimeTypes);
    }

    /**
     * Test getMaxFileSize returns 2MB in bytes
     */
    public function test_get_max_file_size()
    {
        $maxSize = $this->service->getMaxFileSize();
        
        $this->assertEquals(2 * 1024 * 1024, $maxSize);
    }

    /**
     * Test getAllowedExtensions returns correct extensions
     */
    public function test_get_allowed_extensions()
    {
        $extensions = $this->service->getAllowedExtensions();
        
        $this->assertIsArray($extensions);
        $this->assertContains('jpeg', $extensions);
        $this->assertContains('jpg', $extensions);
        $this->assertContains('png', $extensions);
        $this->assertContains('svg', $extensions);
        $this->assertContains('webp', $extensions);
    }

    /**
     * Test generateUniqueFilename creates unique filename
     * Requirement 14.2: Generate unique filenames to prevent collisions
     */
    public function test_generates_unique_filename()
    {
        $file = UploadedFile::fake()->image('icon.jpg');
        
        $filename = $this->service->generateUniqueFilename($file);
        
        $this->assertIsString($filename);
        $this->assertStringStartsWith('icon_', $filename);
        $this->assertStringEndsWith('.jpg', $filename);
    }

    /**
     * Test generateUniqueFilename preserves file extension
     * Requirement 14.2: Generate unique filenames to prevent collisions
     */
    public function test_generates_unique_filename_preserves_extension()
    {
        $pngFile = UploadedFile::fake()->image('icon.png');
        $jpgFile = UploadedFile::fake()->image('icon.jpg');
        
        $pngFilename = $this->service->generateUniqueFilename($pngFile);
        $jpgFilename = $this->service->generateUniqueFilename($jpgFile);
        
        $this->assertStringEndsWith('.png', $pngFilename);
        $this->assertStringEndsWith('.jpg', $jpgFilename);
    }

    /**
     * Test generateUniqueFilename creates different filenames for multiple calls
     * Requirement 14.2: Generate unique filenames to prevent collisions
     */
    public function test_generates_different_filenames_for_multiple_calls()
    {
        $file = UploadedFile::fake()->image('icon.jpg');
        
        $filename1 = $this->service->generateUniqueFilename($file);
        usleep(10000); // Sleep 10ms to ensure different timestamp
        $filename2 = $this->service->generateUniqueFilename($file);
        
        $this->assertNotEquals($filename1, $filename2);
    }

    /**
     * Test generateUniqueFilename format matches expected pattern
     * Requirement 21.1: Ensure fast response times with efficient filename generation
     */
    public function test_generates_filename_with_correct_format()
    {
        $file = UploadedFile::fake()->image('icon.jpg');
        
        $filename = $this->service->generateUniqueFilename($file);
        
        // Format should be: icon_YYYYMMDD_HHMMSS_randomstring.ext
        $pattern = '/^icon_\d{8}_\d{6}_[a-f0-9]{16}\.(jpg|jpeg|png|svg|webp)$/';
        $this->assertMatchesRegularExpression($pattern, $filename);
    }
}

