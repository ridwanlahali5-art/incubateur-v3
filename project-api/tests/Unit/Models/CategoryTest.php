<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_has_many_projects(): void
    {
        $category = Category::factory()->create();
        Project::factory()->count(2)->create(['category_id' => $category->id]);
        Project::factory()->create();

        $this->assertCount(2, $category->projects);
    }

    public function test_it_is_mass_assignable_from_name_slug_and_description(): void
    {
        $category = Category::create([
            'name' => 'Technologie',
            'slug' => 'technologie',
            'description' => 'Startups tech',
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Technologie',
            'slug' => 'technologie',
            'description' => 'Startups tech',
        ]);
    }
}
