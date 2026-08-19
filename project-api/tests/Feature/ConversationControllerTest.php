<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_interested_visitor_can_start_a_conversation(): void
    {
        $visitor = User::factory()->visitor()->create();
        $project = Project::factory()->create();
        Interest::factory()->create(['user_id' => $visitor->id, 'project_id' => $project->id]);

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/conversations', ['project_id' => $project->id])
            ->assertStatus(201)
            ->assertJsonPath('project.id', $project->id)
            ->assertJsonPath('creator.id', $project->user_id)
            ->assertJsonPath('visitor.id', $visitor->id);

        $this->assertDatabaseHas('conversations', [
            'project_id' => $project->id,
            'creator_id' => $project->user_id,
            'visitor_id' => $visitor->id,
        ]);
    }

    public function test_a_visitor_without_interest_cannot_start_a_conversation(): void
    {
        $visitor = User::factory()->visitor()->create();
        $project = Project::factory()->create();

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/conversations', ['project_id' => $project->id])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Vous devez être intéressé par le projet pour démarrer une conversation.');

        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_store_returns_the_existing_conversation_instead_of_a_duplicate(): void
    {
        $visitor = User::factory()->visitor()->create();
        $project = Project::factory()->create();
        Interest::factory()->create(['user_id' => $visitor->id, 'project_id' => $project->id]);
        $existing = Conversation::factory()->create([
            'project_id' => $project->id,
            'creator_id' => $project->user_id,
            'visitor_id' => $visitor->id,
        ]);

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/conversations', ['project_id' => $project->id])
            ->assertOk()
            ->assertJsonPath('id', $existing->id);

        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_store_does_not_reuse_a_conversation_from_another_project(): void
    {
        $visitor = User::factory()->visitor()->create();
        $creator = User::factory()->creator()->create();
        $other = Project::factory()->create(['user_id' => $creator->id]);
        $project = Project::factory()->create(['user_id' => $creator->id]);
        Interest::factory()->create(['user_id' => $visitor->id, 'project_id' => $project->id]);
        Conversation::factory()->create([
            'project_id' => $other->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/conversations', ['project_id' => $project->id])
            ->assertStatus(201)
            ->assertJsonPath('project.id', $project->id);

        $this->assertDatabaseCount('conversations', 2);
    }

    public function test_store_validates_the_project_id(): void
    {
        $visitor = User::factory()->visitor()->create();

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/conversations', ['project_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors('project_id');
    }

    public function test_index_lists_conversations_of_the_user_with_the_last_message(): void
    {
        $conversation = Conversation::factory()->create();
        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->visitor_id,
            'content' => 'Ancien message',
            'created_at' => now()->subDay(),
        ]);
        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->creator_id,
            'content' => 'Dernier message',
        ]);
        Conversation::factory()->create();

        $this->actingAs($conversation->visitor, 'sanctum')
            ->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $conversation->id)
            ->assertJsonCount(1, '0.messages')
            ->assertJsonPath('0.messages.0.content', 'Dernier message');
    }

    public function test_index_can_be_filtered_by_project(): void
    {
        $creator = User::factory()->creator()->create();
        $first = Project::factory()->create(['user_id' => $creator->id]);
        $second = Project::factory()->create(['user_id' => $creator->id]);
        $expected = Conversation::factory()->create([
            'project_id' => $first->id,
            'creator_id' => $creator->id,
        ]);
        Conversation::factory()->create([
            'project_id' => $second->id,
            'creator_id' => $creator->id,
        ]);

        $this->actingAs($creator, 'sanctum')
            ->getJson("/api/conversations?project_id={$first->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $expected->id);
    }

    public function test_show_is_restricted_to_the_participants(): void
    {
        $conversation = Conversation::factory()->create();
        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->visitor_id,
        ]);
        $outsider = User::factory()->create();

        $this->actingAs($conversation->creator, 'sanctum')
            ->getJson("/api/conversations/{$conversation->id}")
            ->assertOk()
            ->assertJsonPath('id', $conversation->id)
            ->assertJsonCount(1, 'messages');

        $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/conversations/{$conversation->id}")
            ->assertStatus(403);
    }

    public function test_conversation_routes_require_authentication(): void
    {
        $conversation = Conversation::factory()->create();

        $this->getJson('/api/conversations')->assertStatus(401);
        $this->postJson('/api/conversations', [])->assertStatus(401);
        $this->getJson("/api/conversations/{$conversation->id}")->assertStatus(401);
    }
}
