<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_send_message_to_conversation(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $visitor = User::factory()->create(['role' => 'visitor']);

        $category = Category::create([
            'name' => 'Technologie',
            'slug' => 'technologie',
            'description' => 'Tests',
        ]);

        $project = $creator->projects()->create([
            'category_id' => $category->id,
            'title' => 'Projet test',
            'short_description' => 'Description courte',
            'description' => 'Description complète',
            'status' => 'publié',
        ]);

        $conversation = Conversation::create([
            'project_id' => $project->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);

        $response = $this->actingAs($visitor, 'sanctum')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'Bonjour, je souhaite en savoir plus.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('content', 'Bonjour, je souhaite en savoir plus.')
            ->assertJsonPath('user.id', $visitor->id);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'user_id' => $visitor->id,
            'content' => 'Bonjour, je souhaite en savoir plus.',
        ]);
    }
}
