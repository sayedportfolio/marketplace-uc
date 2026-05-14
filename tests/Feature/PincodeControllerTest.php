<?php

namespace Tests\Feature;

use App\Models\Pincode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PincodeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create an admin user for testing
        $this->user = User::factory()->create([
            'email' => 'admin@test.com',
        ]);
    }

    /** @test */
    public function it_can_display_pincode_create_form()
    {
        $response = $this->actingAs($this->user)
            ->get(route('pincodes.create'));

        $response->assertStatus(200);
        $response->assertViewIs('pincodes.create');
    }

    /** @test */
    public function it_can_create_a_pincode_with_valid_data()
    {
        $data = [
            'pincode' => '1010',
            'area_name' => 'Auckland Central',
            'city' => 'Auckland',
            'district' => 'Auckland',
            'state' => 'Auckland',
            'is_active' => true,
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pincodes.store'), $data);

        $response->assertRedirect(route('pincodes.index'));
        $this->assertDatabaseHas('pincodes', [
            'pincode' => '1010',
            'area_name' => 'Auckland Central',
            'city' => 'Auckland',
            'district' => 'Auckland',
            'state' => 'Auckland',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_pincode()
    {
        $response = $this->actingAs($this->user)
            ->post(route('pincodes.store'), []);

        $response->assertSessionHasErrors(['pincode', 'area_name', 'city', 'district', 'state']);
    }

    /** @test */
    public function it_validates_pincode_uniqueness()
    {
        Pincode::factory()->create(['pincode' => '1010']);

        $data = [
            'pincode' => '1010',
            'area_name' => 'Test Area',
            'city' => 'Test City',
            'district' => 'Test District',
            'state' => 'Test State',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('pincodes.store'), $data);

        $response->assertSessionHasErrors(['pincode']);
    }

    /** @test */
    public function it_can_display_pincode_edit_form()
    {
        $pincode = Pincode::factory()->create();

        $response = $this->actingAs($this->user)
            ->get(route('pincodes.edit', $pincode->id));

        $response->assertStatus(200);
        $response->assertViewIs('pincodes.edit');
        $response->assertViewHas('pincode', $pincode);
    }

    /** @test */
    public function it_can_update_a_pincode()
    {
        $pincode = Pincode::factory()->create([
            'pincode' => '1010',
            'area_name' => 'Old Area',
        ]);

        $data = [
            'pincode' => '1010',
            'area_name' => 'Updated Area',
            'city' => 'Updated City',
            'district' => 'Updated District',
            'state' => 'Updated State',
            'is_active' => false,
        ];

        $response = $this->actingAs($this->user)
            ->patch(route('pincodes.update', $pincode->id), $data);

        $response->assertRedirect(route('pincodes.index'));
        $this->assertDatabaseHas('pincodes', [
            'id' => $pincode->id,
            'pincode' => '1010',
            'area_name' => 'Updated Area',
            'city' => 'Updated City',
            'district' => 'Updated District',
            'state' => 'Updated State',
            'is_active' => false,
        ]);
    }

    /** @test */
    public function it_can_toggle_pincode_status()
    {
        $pincode = Pincode::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->user)
            ->get(route('pincodes.toggle', $pincode->id));

        $response->assertRedirect(route('pincodes.index'));
        $this->assertDatabaseHas('pincodes', [
            'id' => $pincode->id,
            'is_active' => false,
        ]);
    }

    /** @test */
    public function it_can_display_coverage_report()
    {
        // Create pincodes with and without providers
        Pincode::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get(route('pincodes.coverage'));

        $response->assertStatus(200);
        $response->assertViewIs('pincodes.coverage_report');
        $response->assertViewHas(['totalPincodes', 'pincodesWithProviders', 'pincodesWithoutProviders']);
    }

    /** @test */
    public function it_can_export_coverage_report_to_excel()
    {
        Pincode::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get(route('pincodes.coverage.export.excel'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition'), 'pincode_coverage_report_')
        );
    }

    /** @test */
    public function it_can_export_coverage_report_to_pdf()
    {
        Pincode::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get(route('pincodes.coverage.export.pdf'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition'), 'pincode_coverage_report_')
        );
    }
}
