<?php

namespace Tests\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create an admin user with proper permissions
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /**
     * Test category reordering endpoint
     * Requirements: 1.3, 1.8
     *
     * @test
     */
    public function it_can_reorder_categories()
    {
        // Create test categories
        $category1 = Category::factory()->create(['name' => 'Category 1', 'order' => 0]);
        $category2 = Category::factory()->create(['name' => 'Category 2', 'order' => 1]);
        $category3 = Category::factory()->create(['name' => 'Category 3', 'order' => 2]);

        // Reorder categories
        $response = $this->postJson(route('categories.reorder'), [
            'categories' => [
                ['id' => $category3->id, 'order' => 0],
                ['id' => $category1->id, 'order' => 1],
                ['id' => $category2->id, 'order' => 2],
            ]
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Verify the order was updated in database
        $this->assertEquals(0, $category3->fresh()->order);
        $this->assertEquals(1, $category1->fresh()->order);
        $this->assertEquals(2, $category2->fresh()->order);
    }

    /**
     * Test reorder validation requires categories array
     *
     * @test
     */
    public function it_validates_reorder_request()
    {
        $response = $this->postJson(route('categories.reorder'), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['categories']);
    }

    /**
     * Test reorder validation requires valid category IDs
     *
     * @test
     */
    public function it_validates_category_ids_exist()
    {
        $response = $this->postJson(route('categories.reorder'), [
            'categories' => [
                ['id' => 99999, 'order' => 0],
            ]
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['categories.0.id']);
    }

    /**
     * Test reorder validation requires order to be integer
     *
     * @test
     */
    public function it_validates_order_is_integer()
    {
        $category = Category::factory()->create();

        $response = $this->postJson(route('categories.reorder'), [
            'categories' => [
                ['id' => $category->id, 'order' => 'invalid'],
            ]
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['categories.0.order']);
    }

    /**
     * Test reorder validation requires order to be non-negative
     *
     * @test
     */
    public function it_validates_order_is_non_negative()
    {
        $category = Category::factory()->create();

        $response = $this->postJson(route('categories.reorder'), [
            'categories' => [
                ['id' => $category->id, 'order' => -1],
            ]
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['categories.0.order']);
    }

    /**
     * Test creating a subcategory within a parent category
     * Requirements: 2.1, 2.5
     *
     * @test
     */
    public function it_can_create_subcategory()
    {
        $parentCategory = Category::factory()->create(['name' => 'Parent Category']);

        $response = $this->post(route('categories.store'), [
            'name' => 'Subcategory 1',
            'color' => '#FF0000',
            'description' => 'Test subcategory',
            'order' => 0,
            'parent_id' => $parentCategory->id,
        ]);

        $response->assertRedirect(route('categories.index'));
        
        $this->assertDatabaseHas('categories', [
            'name' => 'Subcategory 1',
            'parent_id' => $parentCategory->id,
        ]);
    }

    /**
     * Test subcategory name must be unique within parent category
     * Requirements: 2.5
     *
     * @test
     */
    public function it_validates_subcategory_name_uniqueness_within_parent()
    {
        $parentCategory = Category::factory()->create(['name' => 'Parent Category']);
        Category::factory()->create([
            'name' => 'Existing Subcategory',
            'parent_id' => $parentCategory->id,
        ]);

        $response = $this->post(route('categories.store'), [
            'name' => 'Existing Subcategory',
            'color' => '#FF0000',
            'parent_id' => $parentCategory->id,
        ]);

        $response->assertSessionHasErrors();
    }

    /**
     * Test subcategory can have same name as subcategory in different parent
     * Requirements: 2.5
     *
     * @test
     */
    public function it_allows_same_subcategory_name_in_different_parents()
    {
        $parent1 = Category::factory()->create(['name' => 'Parent 1']);
        $parent2 = Category::factory()->create(['name' => 'Parent 2']);
        
        Category::factory()->create([
            'name' => 'Subcategory',
            'parent_id' => $parent1->id,
        ]);

        $response = $this->post(route('categories.store'), [
            'name' => 'Subcategory',
            'color' => '#FF0000',
            'parent_id' => $parent2->id,
        ]);

        $response->assertRedirect(route('categories.index'));
        
        $this->assertEquals(2, Category::where('name', 'Subcategory')->count());
    }

    /**
     * Test moving subcategory between parent categories
     * Requirements: 2.3
     *
     * @test
     */
    public function it_can_move_subcategory_between_parents()
    {
        $parent1 = Category::factory()->create(['name' => 'Parent 1']);
        $parent2 = Category::factory()->create(['name' => 'Parent 2']);
        $subcategory = Category::factory()->create([
            'name' => 'Subcategory',
            'parent_id' => $parent1->id,
        ]);

        $response = $this->put(route('categories.update', $subcategory->id), [
            'name' => 'Subcategory',
            'color' => '#FF0000',
            'parent_id' => $parent2->id,
        ]);

        $response->assertRedirect(route('categories.index'));
        
        $this->assertEquals($parent2->id, $subcategory->fresh()->parent_id);
    }

    /**
     * Test cannot delete subcategory with active services
     * Requirements: 2.4, 2.7
     *
     * @test
     */
    public function it_prevents_deleting_subcategory_with_services()
    {
        $parentCategory = Category::factory()->create(['name' => 'Parent']);
        $subcategory = Category::factory()->create([
            'name' => 'Subcategory',
            'parent_id' => $parentCategory->id,
        ]);
        
        // Create a service associated with the subcategory
        $service = \App\Models\EService::factory()->create();
        $service->categories()->attach($subcategory->id);

        $response = $this->delete(route('categories.destroy', $subcategory->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        
        $this->assertDatabaseHas('categories', ['id' => $subcategory->id]);
    }

    /**
     * Test can delete subcategory without services
     * Requirements: 2.4
     *
     * @test
     */
    public function it_can_delete_subcategory_without_services()
    {
        $parentCategory = Category::factory()->create(['name' => 'Parent']);
        $subcategory = Category::factory()->create([
            'name' => 'Subcategory',
            'parent_id' => $parentCategory->id,
        ]);

        $response = $this->delete(route('categories.destroy', $subcategory->id));

        $response->assertRedirect();
        
        $this->assertDatabaseMissing('categories', ['id' => $subcategory->id]);
    }
}
