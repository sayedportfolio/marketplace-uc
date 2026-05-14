<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\EProvider;
use App\Models\State;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeographyMasterTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function can_get_all_states()
    {
        State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        State::create(['name' => 'Karnataka', 'code' => 'KA']);

        $response = $this->getJson('/api/states');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function can_get_districts_by_state()
    {
        $state = State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        District::create(['state_id' => $state->id, 'name' => 'Mumbai']);
        District::create(['state_id' => $state->id, 'name' => 'Pune']);

        $response = $this->getJson("/api/districts/{$state->id}");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function can_get_cities_by_district()
    {
        $state = State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        $district = District::create(['state_id' => $state->id, 'name' => 'Mumbai']);
        City::create(['district_id' => $district->id, 'name' => 'Mumbai City']);
        City::create(['district_id' => $district->id, 'name' => 'Navi Mumbai']);

        $response = $this->getJson("/api/cities/{$district->id}");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function provider_can_have_multiple_cities()
    {
        $provider = EProvider::factory()->create();
        $state = State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        $district = District::create(['state_id' => $state->id, 'name' => 'Mumbai']);
        $city1 = City::create(['district_id' => $district->id, 'name' => 'Mumbai']);
        $city2 = City::create(['district_id' => $district->id, 'name' => 'Thane']);

        $provider->cities()->attach([$city1->id, $city2->id]);

        $this->assertCount(2, $provider->cities);
    }

    /** @test */
    public function scope_active_filters_inactive_records()
    {
        State::create(['name' => 'Active State', 'code' => 'AS', 'is_active' => true]);
        State::create(['name' => 'Inactive State', 'code' => 'IS', 'is_active' => false]);

        $active = State::active()->get();
        $this->assertCount(1, $active);
    }

    /** @test */
    public function city_belongs_to_district_and_state()
    {
        $state = State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        $district = District::create(['state_id' => $state->id, 'name' => 'Mumbai']);
        $city = City::create(['district_id' => $district->id, 'name' => 'Mumbai City']);

        $this->assertEquals('Mumbai', $city->district->name);
        $this->assertEquals('Maharashtra', $city->district->state->name);
    }

    /** @test */
    public function can_get_all_cities_with_hierarchy()
    {
        $state = State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        $district = District::create(['state_id' => $state->id, 'name' => 'Mumbai']);
        City::create(['district_id' => $district->id, 'name' => 'Mumbai City']);

        $response = $this->getJson('/api/cities');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'district', 'state', 'full_name']
                ]
            ]);
    }
}
