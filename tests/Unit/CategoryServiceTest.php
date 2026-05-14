<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\EService;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CategoryService $categoryService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->categoryService = app(CategoryService::class);
    }

    /** @test */
    public function it_can_list_categories()
    {
        Category::factory()->count(3)->create();

        $categories = $this->categoryService->listCategories();

        $this->assertCount(3, $categories);
    }

    /** @test */
    public function it_can_create_category()
    {
        $data = [
            'name' => 'Test Category',
            'description' => 'Test Description',
            'color' => '#FF0000',
            'order' => 1,
        ];

        $category = $this->categoryService->createCategory($data);

        $this->assertInstanceOf(Category::class, $category);
        $this->assertEquals('Test Category', $category->name);
        $this->assertDatabaseHas('categories', ['name' => 'Test Category']);
    }

    /** @test */
    public function it_can_update_category()
    {
        $category = Category::factory()->create(['name' => 'Old Name']);

        $updated = $this->categoryService->updateCategory($category->id, [
            'name' => 'New Name',
        ]);

        $this->assertTrue($updated);
        $this->assertDatabaseHas('categories', ['name' => 'New Name']);
        $this->assertDatabaseMissing('categories', ['name' => 'Old Name']);
    }

    /** @test */
    public function it_can_delete_category_without_services()
    {
        $category = Category::factory()->create();

        $result = $this->categoryService->deleteCategory($category->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    /** @test */
    public function it_cannot_delete_category_with_active_services()
    {
        $category = Category::factory()->create();
        
        // Create an active service in this category
        EService::factory()->create([
            'category_id' => $category->id,
            'available' => true,
        ]);

        $result = $this->categoryService->deleteCategory($category->id);

        $this->assertFalse($result);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    /** @test */
    public function it_can_reorder_categories()
    {
        $category1 = Category::factory()->create(['order' => 1]);
        $category2 = Category::factory()->create(['order' => 2]);
        $category3 = Category::factory()->create(['order' => 3]);

        $newOrder = [
            $category3->id => 1,
            $category1->id => 2,
            $category2->id => 3,
        ];

        $result = $this->categoryService->reorderCategories($newOrder);

        $this->assertTrue($result);
        
        $this->assertEquals(1, $category3->fresh()->order);
        $this->assertEquals(2, $category1->fresh()->order);
        $this->assertEquals(3, $category2->fresh()->order);
    }

    /** @test */
    public function it_returns_categories_ordered_by_priority()
    {
        Category::factory()->create(['name' => 'Third', 'order' => 3]);
        Category::factory()->create(['name' => 'First', 'order' => 1]);
        Category::factory()->create(['name' => 'Second', 'order' => 2]);

        $categories = $this->categoryService->listCategories();

        $this->assertEquals('First', $categories->first()->name);
        $this->assertEquals('Third', $categories->last()->name);
    }

    /** @test */
    public function it_validates_category_name_uniqueness()
    {
        Category::factory()->create(['name' => 'Existing Category']);

        $this->expectException(\Exception::class);

        $this->categoryService->createCategory([
            'name' => 'Existing Category',
            'description' => 'Test',
        ]);
    }
}
