<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\EProvider;
use App\Models\EService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function can_delete_provider_in_dev_environment()
    {
        $provider = EProvider::factory()->create();

        $response = $this->deleteJson("/api/dev/providers/{$provider->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Provider deleted successfully',
            ]);

        $this->assertDatabaseMissing('e_providers', ['id' => $provider->id]);
    }

    /** @test */
    public function can_delete_user_in_dev_environment()
    {
        $user = User::factory()->create();

        $response = $this->deleteJson("/api/dev/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User deleted successfully',
            ]);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    /** @test */
    public function can_delete_service_in_dev_environment()
    {
        $provider = EProvider::factory()->create();
        $service = EService::factory()->create(['e_provider_id' => $provider->id]);

        $response = $this->deleteJson("/api/dev/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Service deleted successfully',
            ]);

        $this->assertDatabaseMissing('e_services', ['id' => $service->id]);
    }

    /** @test */
    public function can_delete_booking_in_dev_environment()
    {
        $user = User::factory()->create();
        $provider = EProvider::factory()->create();
        $service = EService::factory()->create(['e_provider_id' => $provider->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'e_service_id' => $service->id,
            'e_provider_id' => $provider->id,
        ]);

        $response = $this->deleteJson("/api/dev/bookings/{$booking->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Booking deleted successfully',
            ]);

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    /** @test */
    public function returns_404_for_nonexistent_provider()
    {
        $response = $this->deleteJson('/api/dev/providers/99999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Provider not found',
            ]);
    }

    /** @test */
    public function returns_404_for_nonexistent_user()
    {
        $response = $this->deleteJson('/api/dev/users/99999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User not found',
            ]);
    }

    /** @test */
    public function dev_endpoints_blocked_in_production()
    {
        // Temporarily set environment to production
        app()->detectEnvironment(function () {
            return 'production';
        });

        $provider = EProvider::factory()->create();

        $response = $this->deleteJson("/api/dev/providers/{$provider->id}");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'This endpoint is only available in development environment',
            ]);

        // Provider should still exist
        $this->assertDatabaseHas('e_providers', ['id' => $provider->id]);
    }
}
