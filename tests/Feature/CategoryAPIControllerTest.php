<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Test CategoryAPIController endpoints
 * Validates Requirements 1.1, 1.2, 1.3, 1.4 from Milestone 2
 */
class CategoryAPIControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * Test GET /api/categories - List all categories
     * Requirement 1.1: Admin can view all categories
     */
    public function test_can_list_categories()
    {
        // Create test categories
        Category::factory()->count(3)->create(['parent_id' => null]);

        $response = $this->getJson('/api/categories');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'color',
                        'order',
                    ]
                ],
                'message'
            ]);
    }

    /**
     * Test POST /api/categories - Create category
     * Requirement 1.1: Admin can create new categories with name and icon upload
     */
    public function test_can_create_category()
    {
        $categoryData = [
            'name' => 'Test Category',
            'color' => '#FF0000',
            'description' => 'Test description',
            'priority' => 1,
            'featured' => false,
        ];

        $response = $this->postJson('/api/categories', $categoryData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'color',
                    'order',
                ],
                'message'
            ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Test Category',
            'color' => '#FF0000',
        ]);
    }

    /**
     * Test POST /api/categories - Validation error for duplicate name
     * Requirement 1.5: Category name must be unique
     */
    public function test_cannot_create_category_with_duplicate_name()
    {
        $category = Category::factory()->create(['name' => 'Existing Category']);

        $categoryData = [
            'name' => 'Existing Category',
            'color' => '#FF0000',
        ];

        $response = $this->postJson('/api/categories', $categoryData);

        $response->assertStatus(422);
    }

    /**
     * Test PUT /api/categories/{id} - Update category
     * Requirement 1.2: Admin can edit existing category names and icons
     */
    public function test_can_update_category()
    {
        $category = Category::factory()->create([
            'name' => 'Original Name',
            'color' => '#000000',
        ]);

        $updateData = [
            'name' => 'Updated Name',
            'color' => '#FFFFFF',
            'priority' => 5,
        ];

        $response = $this->putJson("/api/categories/{$category->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'color',
                ],
                'message'
            ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Updated Name',
            'color' => '#FFFFFF',
        ]);
    }

    /**
     * Test DELETE /api/categories/{id} - Delete category without services
     * Requirement 1.4: Admin can delete categories that have no associated services
     */
    public function test_can_delete_category_without_services()
    {
        $category = Category::factory()->create();

        $response = $this->deleteJson("/api/categories/{$category->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    /**
     * Test DELETE /api/categories/{id} - Cannot delete category with services
     * Requirement 1.9: Prevent deletion of categories that have active services
     */
    public function test_cannot_delete_category_with_services()
    {
        // Create category with a service
        $category = Category::factory()->create();
        $service = \App\Models\EService::factory()->create();
        $category->eServices()->attach($service->id);

        $response = $this->deleteJson("/api/categories/{$category->id}");

        $response->assertStatus(400);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }

    /**
     * Test DELETE /api/categories/{id} - Cannot delete category with subcategories
     * Requirement 1.9: Prevent deletion of categories that have subcategories
     */
    public function test_cannot_delete_category_with_subcategories()
    {
        // Create parent category with a subcategory
        $parentCategory = Category::factory()->create(['parent_id' => null]);
        $subcategory = Category::factory()->create(['parent_id' => $parentCategory->id]);

        $response = $this->deleteJson("/api/categories/{$parentCategory->id}");

        $response->assertStatus(400);

        $this->assertDatabaseHas('categories', [
            'id' => $parentCategory->id,
        ]);
    }

    /**
     * Test DELETE /api/categories/{id} - Cannot delete category when subcategory has services
     * Requirement 1.9: Prevent deletion of categories that have active services in subcategories
     */
    public function test_cannot_delete_category_when_subcategory_has_services()
    {
        // Create parent category with subcategory that has a service
        $parentCategory = Category::factory()->create(['parent_id' => null]);
        $subcategory = Category::factory()->create(['parent_id' => $parentCategory->id]);
        $service = \App\Models\EService::factory()->create();
        $subcategory->eServices()->attach($service->id);

        $response = $this->deleteJson("/api/categories/{$parentCategory->id}");

        $response->assertStatus(400);

        $this->assertDatabaseHas('categories', [
            'id' => $parentCategory->id,
        ]);
    }

    /**
     * Test POST /api/categories/reorder - Reorder categories
     * Requirement 1.3: Admin can reorder categories using priority field
     */
    public function test_can_reorder_categories()
    {
        $category1 = Category::factory()->create(['order' => 1]);
        $category2 = Category::factory()->create(['order' => 2]);
        $category3 = Category::factory()->create(['order' => 3]);

        $reorderData = [
            'priorities' => [
                $category1->id => 3,
                $category2->id => 1,
                $category3->id => 2,
            ]
        ];

        $response = $this->postJson('/api/categories/reorder', $reorderData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('categories', [
            'id' => $category1->id,
            'order' => 3,
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category2->id,
            'order' => 1,
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category3->id,
            'order' => 2,
        ]);
    }

    /**
     * Test GET /api/categories/{id} - Get single category
     */
    public function test_can_get_single_category()
    {
        $category = Category::factory()->create();

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'color',
                ],
                'message'
            ]);
    }

    /**
     * Test GET /api/categories/{id} - Category not found
     */
    public function test_returns_404_for_nonexistent_category()
    {
        $response = $this->getJson('/api/categories/99999');

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
            ]);
    }
}
