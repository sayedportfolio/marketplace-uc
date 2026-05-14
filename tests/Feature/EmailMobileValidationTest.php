<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Test Suite for EXT-4: Email Unique, Mobile Optional
 * 
 * Tests that:
 * - Email must be unique across all users
 * - Mobile number can be duplicate or null
 * - Registration and update flows work correctly
 */
class EmailMobileValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test: Register with duplicate mobile number should pass
     * 
     * @return void
     */
    public function test_register_with_duplicate_mobile_should_pass()
    {
        // Create first user with mobile number
        $firstUser = User::factory()->create([
            'email' => 'first@example.com',
            'phone_number' => '1234567890',
        ]);

        // Attempt to register second user with same mobile number
        $response = $this->postJson('/api/register', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'phone_number' => '1234567890', // Same as first user
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => ['id', 'name', 'email', 'phone_number'],
        ]);

        // Verify both users exist with same mobile
        $this->assertDatabaseHas('users', [
            'email' => 'first@example.com',
            'phone_number' => '1234567890',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'second@example.com',
            'phone_number' => '1234567890',
        ]);
    }

    /**
     * Test: Register with duplicate email should fail
     * 
     * @return void
     */
    public function test_register_with_duplicate_email_should_fail()
    {
        // Create first user
        $firstUser = User::factory()->create([
            'email' => 'duplicate@example.com',
            'phone_number' => '1111111111',
        ]);

        // Attempt to register with same email
        $response = $this->postJson('/api/register', [
            'name' => 'Second User',
            'email' => 'duplicate@example.com', // Same as first user
            'phone_number' => '2222222222', // Different mobile
            'password' => 'password123',
        ]);

        $response->assertStatus(200); // API returns 200 with error
        $response->assertJson([
            'success' => false,
        ]);

        // Verify only one user exists with this email
        $this->assertEquals(1, User::where('email', 'duplicate@example.com')->count());
    }

    /**
     * Test: Register without mobile number should pass
     * 
     * @return void
     */
    public function test_register_without_mobile_should_pass()
    {
        $response = $this->postJson('/api/register', [
            'name' => 'User Without Mobile',
            'email' => 'nomobile@example.com',
            'phone_number' => null, // No mobile number
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => ['id', 'name', 'email'],
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'nomobile@example.com',
            'phone_number' => null,
        ]);
    }

    /**
     * Test: Update mobile to existing number should pass
     * 
     * @return void
     */
    public function test_update_mobile_to_existing_number_should_pass()
    {
        // Create two users with different mobile numbers
        $user1 = User::factory()->create([
            'email' => 'user1@example.com',
            'phone_number' => '1111111111',
        ]);

        $user2 = User::factory()->create([
            'email' => 'user2@example.com',
            'phone_number' => '2222222222',
        ]);

        // Update user2's mobile to match user1's mobile
        $this->actingAs($user2, 'api');

        $response = $this->putJson("/api/users/{$user2->id}", [
            'name' => $user2->name,
            'email' => $user2->email,
            'phone_number' => '1111111111', // Same as user1
        ]);

        $response->assertStatus(200);

        // Verify both users now have same mobile
        $this->assertDatabaseHas('users', [
            'id' => $user1->id,
            'phone_number' => '1111111111',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user2->id,
            'phone_number' => '1111111111',
        ]);
    }

    /**
     * Test: Update email to existing email should fail
     * 
     * @return void
     */
    public function test_update_email_to_existing_email_should_fail()
    {
        // Create two users
        $user1 = User::factory()->create([
            'email' => 'user1@example.com',
        ]);

        $user2 = User::factory()->create([
            'email' => 'user2@example.com',
        ]);

        // Attempt to update user2's email to match user1's email
        $this->actingAs($user2, 'api');

        $response = $this->putJson("/api/users/{$user2->id}", [
            'name' => $user2->name,
            'email' => 'user1@example.com', // Same as user1
            'phone_number' => $user2->phone_number,
        ]);

        $response->assertStatus(200); // API returns 200 with error
        $response->assertJson([
            'success' => false,
        ]);

        // Verify user2's email hasn't changed
        $this->assertDatabaseHas('users', [
            'id' => $user2->id,
            'email' => 'user2@example.com',
        ]);
    }

    /**
     * Test: Multiple users can have null mobile number
     * 
     * @return void
     */
    public function test_multiple_users_can_have_null_mobile()
    {
        // Create three users with null mobile
        $user1 = User::factory()->create([
            'email' => 'user1@example.com',
            'phone_number' => null,
        ]);

        $user2 = User::factory()->create([
            'email' => 'user2@example.com',
            'phone_number' => null,
        ]);

        $user3 = User::factory()->create([
            'email' => 'user3@example.com',
            'phone_number' => null,
        ]);

        // Verify all three exist with null mobile
        $this->assertEquals(3, User::whereNull('phone_number')->count());
    }

    /**
     * Test: Email validation is case-insensitive
     * 
     * @return void
     */
    public function test_email_validation_is_case_insensitive()
    {
        // Create user with lowercase email
        $user1 = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        // Attempt to register with uppercase email
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'TEST@EXAMPLE.COM', // Same email, different case
            'phone_number' => '1234567890',
            'password' => 'password123',
        ]);

        // Should fail because email is not unique (case-insensitive)
        $response->assertStatus(200);
        $response->assertJson([
            'success' => false,
        ]);
    }

    /**
     * Test: Provider onboarding accepts duplicate mobile
     * 
     * @return void
     */
    public function test_provider_onboarding_accepts_duplicate_mobile()
    {
        // Create a user with mobile number
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
            'phone_number' => '9999999999',
        ]);

        // Create provider user
        $providerUser = User::factory()->create([
            'email' => 'provider@example.com',
        ]);

        // Create provider profile
        $provider = \App\Models\EProvider::factory()->create([
            'name' => 'Test Provider',
        ]);

        $providerUser->eProviders()->attach($provider->id);

        // Update provider personal info with duplicate mobile
        $this->actingAs($providerUser, 'api');

        $response = $this->putJson('/api/provider/personal-info', [
            'name' => 'Provider Name',
            'phone_number' => '9999999999', // Same as existing user
            'mobile_number' => '9999999999',
            'date_of_birth' => '1990-01-01',
            'gender' => 'male',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Verify provider has the duplicate mobile
        $this->assertDatabaseHas('e_providers', [
            'id' => $provider->id,
            'phone_number' => '9999999999',
        ]);
    }
}
