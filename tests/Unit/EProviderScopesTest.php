<?php

namespace Tests\Unit;

use App\Models\EProvider;
use App\Models\EProviderType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EProviderScopesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a provider type for testing
        EProviderType::factory()->create(['id' => 1]);
    }

    /** @test */
    public function it_filters_verified_providers()
    {
        // Create providers with different statuses
        $verifiedProvider = EProvider::factory()->create([
            'accepted' => 'accepted',
            'e_provider_type_id' => 1
        ]);
        
        $pendingProvider = EProvider::factory()->create([
            'accepted' => 'pending',
            'e_provider_type_id' => 1
        ]);
        
        $rejectedProvider = EProvider::factory()->create([
            'accepted' => 'rejected',
            'e_provider_type_id' => 1
        ]);

        // Test the verified scope
        $verifiedProviders = EProvider::verified()->get();

        $this->assertCount(1, $verifiedProviders);
        $this->assertTrue($verifiedProviders->contains($verifiedProvider));
        $this->assertFalse($verifiedProviders->contains($pendingProvider));
        $this->assertFalse($verifiedProviders->contains($rejectedProvider));
    }

    /** @test */
    public function it_filters_available_providers()
    {
        // Create providers with different availability
        $availableProvider = EProvider::factory()->create([
            'available' => true,
            'e_provider_type_id' => 1
        ]);
        
        $unavailableProvider = EProvider::factory()->create([
            'available' => false,
            'e_provider_type_id' => 1
        ]);

        // Test the available scope
        $availableProviders = EProvider::available()->get();

        $this->assertCount(1, $availableProviders);
        $this->assertTrue($availableProviders->contains($availableProvider));
        $this->assertFalse($availableProviders->contains($unavailableProvider));
    }

    /** @test */
    public function it_chains_verified_and_available_scopes()
    {
        // Create providers with different combinations
        $verifiedAndAvailable = EProvider::factory()->create([
            'accepted' => 'accepted',
            'available' => true,
            'e_provider_type_id' => 1
        ]);
        
        $verifiedButUnavailable = EProvider::factory()->create([
            'accepted' => 'accepted',
            'available' => false,
            'e_provider_type_id' => 1
        ]);
        
        $availableButNotVerified = EProvider::factory()->create([
            'accepted' => 'pending',
            'available' => true,
            'e_provider_type_id' => 1
        ]);

        // Test chaining both scopes
        $providers = EProvider::verified()->available()->get();

        $this->assertCount(1, $providers);
        $this->assertTrue($providers->contains($verifiedAndAvailable));
        $this->assertFalse($providers->contains($verifiedButUnavailable));
        $this->assertFalse($providers->contains($availableButNotVerified));
    }
}
