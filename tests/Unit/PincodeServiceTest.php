<?php

namespace Tests\Unit;

use App\Models\Pincode;
use App\Models\EProvider;
use App\Services\PincodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PincodeServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PincodeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PincodeService();
    }

    /** @test */
    public function it_validates_active_pincode()
    {
        // Create an active pincode
        Pincode::factory()->create([
            'pincode' => '1010',
            'is_active' => true,
        ]);

        $result = $this->service->validatePincode('1010');

        $this->assertTrue($result);
    }

    /** @test */
    public function it_rejects_inactive_pincode()
    {
        // Create an inactive pincode
        Pincode::factory()->create([
            'pincode' => '1010',
            'is_active' => false,
        ]);

        $result = $this->service->validatePincode('1010');

        $this->assertFalse($result);
    }

    /** @test */
    public function it_rejects_non_existent_pincode()
    {
        $result = $this->service->validatePincode('9999');

        $this->assertFalse($result);
    }

    /** @test */
    public function it_imports_valid_csv_file()
    {
        Storage::fake('local');

        // Create a valid CSV file
        $csvContent = "pincode,area_name,city,district,state\n";
        $csvContent .= "1010,Auckland CBD,Auckland,Auckland,Auckland\n";
        $csvContent .= "1011,Ponsonby,Auckland,Auckland,Auckland\n";

        $file = UploadedFile::fake()->createWithContent('pincodes.csv', $csvContent);

        $result = $this->service->importPincodes($file);

        $this->assertEquals(2, $result['success']);
        $this->assertEquals(0, $result['failed']);
        $this->assertEmpty($result['errors']);

        $this->assertDatabaseHas('pincodes', ['pincode' => '1010']);
        $this->assertDatabaseHas('pincodes', ['pincode' => '1011']);
    }

    /** @test */
    public function it_handles_duplicate_pincodes_in_csv()
    {
        // Create existing pincode
        Pincode::factory()->create(['pincode' => '1010']);

        Storage::fake('local');

        // Create CSV with duplicate pincode
        $csvContent = "pincode,area_name,city,district,state\n";
        $csvContent .= "1010,Auckland CBD,Auckland,Auckland,Auckland\n";
        $csvContent .= "1011,Ponsonby,Auckland,Auckland,Auckland\n";

        $file = UploadedFile::fake()->createWithContent('pincodes.csv', $csvContent);

        $result = $this->service->importPincodes($file);

        $this->assertEquals(1, $result['success']);
        $this->assertEquals(1, $result['failed']);
        $this->assertCount(1, $result['errors']);
    }

    /** @test */
    public function it_generates_coverage_report()
    {
        // Create pincodes
        $pincode1 = Pincode::factory()->create(['is_active' => true]);
        $pincode2 = Pincode::factory()->create(['is_active' => true]);
        $pincode3 = Pincode::factory()->create(['is_active' => true]);

        // Create provider and associate with pincode1
        $provider = EProvider::factory()->create([
            'accepted' => true,
            'available' => true,
        ]);
        $provider->pincodes()->attach($pincode1->id);

        $report = $this->service->getCoverageReport();

        $this->assertEquals(3, $report['total_pincodes']);
        $this->assertEquals(1, $report['pincodes_with_providers']);
        $this->assertEquals(2, $report['pincodes_without_providers']);
        $this->assertCount(2, $report['pincodes_without_providers_list']);
    }
}
