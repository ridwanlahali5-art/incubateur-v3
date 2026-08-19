<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_the_messages_oldest_first(): void
    {
        $conversation = Conversation::factory()->create();
        $second = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->creator_id,
            'created_at' => now(),
        ]);
        $first = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->visitor_id,
            'created_at' => now()->subDay(),
        ]);

        $this->actingAs($conversation->visitor, 'sanctum')
            ->getJson("/api/conversations/{$conversation->id}/messages")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $first->id)
            ->assertJsonPath('1.id', $second->id)
            ->assertJsonPath('0.user.name', $conversation->visitor->name);
    }

    public function test_index_is_forbidden_for_a_non_participant(): void
    {
        $conversation = Conversation::factory()->create();
        $outsider = User::factory()->create();

        $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/conversations/{$conversation->id}/messages")
            ->assertStatus(403);
    }

    public function test_the_creator_can_reply_in_the_conversation(): void
    {
        $conversation = Conversation::factory()->create();

        $this->actingAs($conversation->creator, 'sanctum')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'Merci pour votre intérêt.',
            ])->assertStatus(201)
            ->assertJsonPath('content', 'Merci pour votre intérêt.')
            ->assertJsonPath('user.id', $conversation->creator_id);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->creator_id,
        ]);
    }

    public function test_store_requires_a_content(): void
    {
        $conversation = Conversation::factory()->create();

        $this->actingAs($conversation->visitor, 'sanctum')
            ->postJson("/api/conversations/{$conversation->id}/messages", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('content');
    }

    public function test_store_is_forbidden_for_a_non_participant(): void
    {
        $conversation = Conversation::factory()->create();
        $outsider = User::factory()->create();

        $this->actingAs($outsider, 'sanctum')
            ->postJson("/api/conversations/{$conversation->id}/messages", ['content' => 'Coucou'])
            ->assertStatus(403);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_message_routes_require_authentication(): void
    {
        $conversation = Conversation::factory()->create();

        $this->getJson("/api/conversations/{$conversation->id}/messages")->assertStatus(401);
        $this->postJson("/api/conversations/{$conversation->id}/messages", [])->assertStatus(401);
    }
}
