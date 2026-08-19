<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_add_then_remove_an_interest(): void
    {
        $visitor = User::factory()->visitor()->create();
        $project = Project::factory()->create();

        $this->actingAs($visitor, 'sanctum')
            ->postJson("/api/projects/{$project->id}/interest")
            ->assertOk()
            ->assertJsonPath('status', 'added');

        $this->assertDatabaseHas('interests', [
            'user_id' => $visitor->id,
            'project_id' => $project->id,
        ]);

        $this->actingAs($visitor, 'sanctum')
            ->postJson("/api/projects/{$project->id}/interest")
            ->assertOk()
            ->assertJsonPath('status', 'removed');

        $this->assertDatabaseMissing('interests', [
            'user_id' => $visitor->id,
            'project_id' => $project->id,
        ]);
    }

    public function test_a_creator_cannot_mark_an_interest(): void
    {
        $creator = User::factory()->creator()->create();
        $project = Project::factory()->create();

        $this->actingAs($creator, 'sanctum')
            ->postJson("/api/projects/{$project->id}/interest")
            ->assertStatus(403)
            ->assertJsonPath('message', 'Seuls les visiteurs peuvent marquer un intérêt.');

        $this->assertDatabaseCount('interests', 0);
    }

    public function test_index_lists_the_interests_of_the_authenticated_visitor(): void
    {
        $visitor = User::factory()->visitor()->create();
        $project = Project::factory()->create();
        Interest::factory()->create(['user_id' => $visitor->id, 'project_id' => $project->id]);
        Interest::factory()->create();

        $this->actingAs($visitor, 'sanctum')
            ->getJson('/api/my-interests')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.project.id', $project->id)
            ->assertJsonPath('0.project.category.name', $project->category->name);
    }

    public function test_check_reports_the_interest_state(): void
    {
        $visitor = User::factory()->visitor()->create();
        $project = Project::factory()->create();

        $this->actingAs($visitor, 'sanctum')
            ->getJson("/api/projects/{$project->id}/interest/check")
            ->assertOk()
            ->assertJsonPath('interested', false);

        Interest::factory()->create(['user_id' => $visitor->id, 'project_id' => $project->id]);

        $this->actingAs($visitor, 'sanctum')
            ->getJson("/api/projects/{$project->id}/interest/check")
            ->assertOk()
            ->assertJsonPath('interested', true);
    }

    public function test_interest_routes_require_authentication(): void
    {
        $project = Project::factory()->create();

        $this->postJson("/api/projects/{$project->id}/interest")->assertStatus(401);
        $this->getJson('/api/my-interests')->assertStatus(401);
    }
}
