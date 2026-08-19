<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectFilterTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(User $creator, Category $category, array $attributes = []): Project
    {
        return $creator->projects()->create(array_merge([
            'category_id' => $category->id,
            'title' => 'Projet test',
            'short_description' => 'Description courte',
            'description' => 'Description complète',
            'status' => Project::STATUS_PUBLISHED,
        ], $attributes));
    }

    public function test_index_only_returns_published_projects_of_the_requested_category(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $tech = Category::create(['name' => 'Technologie', 'slug' => 'technologie']);
        $food = Category::create(['name' => 'Alimentation', 'slug' => 'alimentation']);

        $this->createProject($creator, $tech, ['title' => 'Projet publié']);
        $this->createProject($creator, $tech, ['title' => 'Projet brouillon', 'status' => 'brouillon']);
        $this->createProject($creator, $food, ['title' => 'Autre catégorie']);

        $response = $this->getJson('/api/projects?category=technologie');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Projet publié');
    }

    public function test_index_searches_title_and_descriptions(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $category = Category::create(['name' => 'Technologie', 'slug' => 'technologie']);

        $this->createProject($creator, $category, ['title' => 'Ruche connectée']);
        $this->createProject($creator, $category, ['title' => 'Autre', 'description' => 'Une ruche urbaine']);
        $this->createProject($creator, $category, ['title' => 'Sans rapport']);

        $response = $this->getJson('/api/projects?search=ruche');

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_index_ignores_unknown_sort_column(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $category = Category::create(['name' => 'Technologie', 'slug' => 'technologie']);
        $this->createProject($creator, $category);

        $this->getJson('/api/projects?sort_by=password&sort_order=asc')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_my_projects_search_is_limited_to_the_title(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $category = Category::create(['name' => 'Technologie', 'slug' => 'technologie']);

        $this->createProject($creator, $category, ['title' => 'Ruche connectée']);
        $this->createProject($creator, $category, ['title' => 'Autre', 'description' => 'Une ruche urbaine']);

        $this->actingAs($creator, 'sanctum')
            ->getJson('/api/my-projects?search=ruche')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Ruche connectée');
    }
}
