<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_categories_with_their_project_count(): void
    {
        $category = Category::factory()->create();
        Project::factory()->count(2)->create(['category_id' => $category->id]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $category->id)
            ->assertJsonPath('0.projects_count', 2);
    }

    public function test_show_returns_only_published_projects_of_the_category(): void
    {
        $category = Category::factory()->create();
        $published = Project::factory()->published()->create(['category_id' => $category->id]);
        Project::factory()->draft()->create(['category_id' => $category->id]);
        Project::factory()->published()->create();

        $response = $this->getJson("/api/categories/{$category->id}")->assertOk();

        $response->assertJsonPath('category.id', $category->id)
            ->assertJsonCount(1, 'projects.data')
            ->assertJsonPath('projects.data.0.id', $published->id)
            ->assertJsonPath('projects.data.0.user.name', $published->user->name);
    }

    public function test_show_returns_404_for_an_unknown_category(): void
    {
        $this->getJson('/api/categories/999')->assertStatus(404);
    }
}
