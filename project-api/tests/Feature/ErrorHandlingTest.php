<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    private function category(): Category
    {
        return Category::firstOrCreate(
            ['slug' => 'technologie'],
            ['name' => 'Technologie', 'description' => 'Tests'],
        );
    }

    private function project(User $creator, string $title = 'Projet test'): Project
    {
        return $creator->projects()->create([
            'category_id' => $this->category()->id,
            'title' => $title,
            'short_description' => 'Description courte',
            'description' => 'Description complète',
            'status' => 'publié',
        ]);
    }

    public function test_unauthenticated_api_request_returns_json_401(): void
    {
        $response = $this->getJson('/api/conversations');

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Non authentifié.');
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $response = $this->getJson('/api/projects/999999');

        $response->assertStatus(404)
            ->assertJsonPath('message', 'Ressource introuvable.');
    }

    public function test_unauthorized_conversation_access_returns_json_403(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $visitor = User::factory()->create(['role' => 'visitor']);
        $outsider = User::factory()->create(['role' => 'visitor']);

        $conversation = Conversation::create([
            'project_id' => $this->project($creator)->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);

        $response = $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/conversations/{$conversation->id}");

        $response->assertStatus(403)
            ->assertJsonPath('message', "Cette action n'est pas autorisée.");
    }

    public function test_unauthorized_project_update_returns_json_403(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $other = User::factory()->create(['role' => 'creator']);
        $project = $this->project($creator);

        $response = $this->actingAs($other, 'sanctum')
            ->putJson("/api/projects/{$project->id}", ['title' => 'Piraté']);

        $response->assertStatus(403);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'title' => 'Projet test']);
    }

    public function test_invalid_sort_parameter_is_rejected_instead_of_ignored(): void
    {
        $response = $this->getJson('/api/projects?sort_by=password');

        $response->assertStatus(422)
            ->assertJsonValidationErrors('sort_by');
    }

    public function test_invalid_category_filter_is_rejected(): void
    {
        $response = $this->getJson('/api/projects?category_id=999999');

        $response->assertStatus(422)
            ->assertJsonValidationErrors('category_id');
    }

    public function test_interest_toggle_is_idempotent_and_reports_state(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $visitor = User::factory()->create(['role' => 'visitor']);
        $project = $this->project($creator);

        $this->actingAs($visitor, 'sanctum')
            ->postJson("/api/projects/{$project->id}/interest")
            ->assertStatus(200)
            ->assertJsonPath('status', 'added');

        $this->assertDatabaseCount('interests', 1);

        $this->actingAs($visitor, 'sanctum')
            ->postJson("/api/projects/{$project->id}/interest")
            ->assertStatus(200)
            ->assertJsonPath('status', 'removed');

        $this->assertDatabaseCount('interests', 0);
    }

    public function test_conversation_is_not_reused_across_projects(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $visitor = User::factory()->create(['role' => 'visitor']);
        $first = $this->project($creator, 'Premier projet');
        $second = $this->project($creator, 'Second projet');

        Interest::create(['user_id' => $visitor->id, 'project_id' => $second->id]);

        $existing = Conversation::create([
            'project_id' => $first->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);

        $response = $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/conversations', ['project_id' => $second->id]);

        $response->assertStatus(201)
            ->assertJsonPath('project_id', $second->id);
        $this->assertNotSame($existing->id, $response->json('id'));
    }

    public function test_profile_update_ignores_unvalidated_fields(): void
    {
        $visitor = User::factory()->create(['role' => 'visitor']);

        $this->actingAs($visitor, 'sanctum')
            ->putJson('/api/user/profile', ['name' => 'Nouveau nom', 'role' => 'creator'])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id' => $visitor->id,
            'name' => 'Nouveau nom',
            'role' => 'visitor',
        ]);
    }

    public function test_logout_without_api_token_returns_400(): void
    {
        $visitor = User::factory()->create(['role' => 'visitor']);

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/logout')
            ->assertStatus(400);
    }

    public function test_logout_with_api_token_revokes_it(): void
    {
        $visitor = User::factory()->create(['role' => 'visitor']);
        $token = $visitor->createToken('api-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
