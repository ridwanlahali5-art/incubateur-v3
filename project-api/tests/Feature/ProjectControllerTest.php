<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_only_returns_published_projects(): void
    {
        $published = Project::factory()->published()->create();
        Project::factory()->draft()->create();

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id);
    }

    public function test_index_filters_by_category_slug_and_id(): void
    {
        $category = Category::factory()->create(['slug' => 'technologie']);
        $expected = Project::factory()->published()->create(['category_id' => $category->id]);
        Project::factory()->published()->create();

        $this->getJson('/api/projects?category=technologie')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expected->id);

        $this->getJson("/api/projects?category_id={$category->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expected->id);
    }

    public function test_index_searches_title_and_descriptions(): void
    {
        $byTitle = Project::factory()->published()->create(['title' => 'Ferme solaire']);
        $byDescription = Project::factory()->published()->create([
            'title' => 'Autre projet',
            'description' => 'Une ferme solaire innovante',
        ]);
        Project::factory()->published()->create([
            'title' => 'Boulangerie',
            'short_description' => 'Pain artisanal',
            'description' => 'Boulangerie de quartier',
        ]);

        $ids = $this->getJson('/api/projects?search=solaire')
            ->assertOk()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing([$byTitle->id, $byDescription->id], $ids);
    }

    public function test_index_filters_by_location_and_budget_range(): void
    {
        $expected = Project::factory()->published()->create([
            'location' => 'Dakar',
            'budget' => 5000,
        ]);
        Project::factory()->published()->create(['location' => 'Paris', 'budget' => 5000]);
        Project::factory()->published()->create(['location' => 'Dakar', 'budget' => 50]);
        Project::factory()->published()->create(['location' => 'Dakar', 'budget' => 900000]);

        $this->getJson('/api/projects?location=Dak&budget_min=1000&budget_max=10000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expected->id);
    }

    public function test_index_sorts_by_an_allowed_column(): void
    {
        Project::factory()->published()->create(['title' => 'B projet']);
        Project::factory()->published()->create(['title' => 'A projet']);

        $titles = $this->getJson('/api/projects?sort_by=title&sort_order=asc')
            ->assertOk()
            ->json('data.*.title');

        $this->assertSame(['A projet', 'B projet'], $titles);
    }

    public function test_index_ignores_a_disallowed_sort_column(): void
    {
        Project::factory()->published()->count(2)->create();

        $this->getJson('/api/projects?sort_by=user_id')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_show_returns_the_project_with_its_relations(): void
    {
        $project = Project::factory()->create();

        $this->getJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('id', $project->id)
            ->assertJsonPath('user.name', $project->user->name)
            ->assertJsonPath('category.id', $project->category_id);
    }

    public function test_store_creates_a_project_for_the_authenticated_user(): void
    {
        $creator = User::factory()->creator()->create();
        $category = Category::factory()->create();

        $this->actingAs($creator, 'sanctum')
            ->postJson('/api/projects', [
                'title' => 'Mon projet',
                'short_description' => 'Description courte',
                'description' => 'Description complète',
                'category_id' => $category->id,
                'status' => 'publié',
                'location' => 'Dakar',
                'budget' => 1500,
            ])->assertStatus(201)
            ->assertJsonPath('title', 'Mon projet')
            ->assertJsonPath('category.id', $category->id);

        $this->assertDatabaseHas('projects', [
            'title' => 'Mon projet',
            'user_id' => $creator->id,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $creator = User::factory()->creator()->create();

        $this->actingAs($creator, 'sanctum')
            ->postJson('/api/projects', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'short_description', 'description', 'category_id']);
    }

    public function test_store_rejects_an_unknown_category_and_an_invalid_status(): void
    {
        $creator = User::factory()->creator()->create();

        $this->actingAs($creator, 'sanctum')
            ->postJson('/api/projects', [
                'title' => 'Mon projet',
                'short_description' => 'Description courte',
                'description' => 'Description complète',
                'category_id' => 999,
                'status' => 'archivé',
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['category_id', 'status']);
    }

    public function test_update_is_allowed_for_the_owner_only(): void
    {
        $project = Project::factory()->create();
        $intruder = User::factory()->creator()->create();

        $this->actingAs($project->user, 'sanctum')
            ->putJson("/api/projects/{$project->id}", ['title' => 'Titre mis à jour'])
            ->assertOk()
            ->assertJsonPath('title', 'Titre mis à jour');

        $this->actingAs($intruder, 'sanctum')
            ->putJson("/api/projects/{$project->id}", ['title' => 'Piraté'])
            ->assertStatus(403);

        $this->assertSame('Titre mis à jour', $project->fresh()->title);
    }

    public function test_destroy_is_allowed_for_the_owner_only(): void
    {
        $project = Project::factory()->create();
        $intruder = User::factory()->creator()->create();

        $this->actingAs($intruder, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}")
            ->assertStatus(403);

        $this->actingAs($project->user, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_my_projects_lists_and_filters_the_projects_of_the_creator(): void
    {
        $creator = User::factory()->creator()->create();
        $category = Category::factory()->create(['slug' => 'technologie']);
        $draft = Project::factory()->draft()->create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Application mobile',
        ]);
        Project::factory()->published()->create(['user_id' => $creator->id]);
        Project::factory()->create();

        $this->actingAs($creator, 'sanctum')
            ->getJson('/api/my-projects')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($creator, 'sanctum')
            ->getJson('/api/my-projects?status=brouillon&category=technologie&search=Application')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $draft->id);
    }

    public function test_write_routes_require_authentication(): void
    {
        $project = Project::factory()->create();

        $this->postJson('/api/projects', [])->assertStatus(401);
        $this->putJson("/api/projects/{$project->id}", [])->assertStatus(401);
        $this->deleteJson("/api/projects/{$project->id}")->assertStatus(401);
        $this->getJson('/api/my-projects')->assertStatus(401);
    }
}
