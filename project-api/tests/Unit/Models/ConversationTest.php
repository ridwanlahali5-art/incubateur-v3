<?php

namespace Tests\Unit\Models;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_belongs_to_a_project_a_creator_and_a_visitor(): void
    {
        $project = Project::factory()->create();
        $visitor = User::factory()->visitor()->create();

        $conversation = Conversation::factory()->create([
            'project_id' => $project->id,
            'creator_id' => $project->user_id,
            'visitor_id' => $visitor->id,
        ]);

        $this->assertTrue($conversation->project->is($project));
        $this->assertTrue($conversation->creator->is($project->user));
        $this->assertTrue($conversation->visitor->is($visitor));
    }

    public function test_it_has_many_messages(): void
    {
        $conversation = Conversation::factory()->create();
        Message::factory()->count(3)->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->visitor_id,
        ]);

        $this->assertCount(3, $conversation->messages);
    }

    public function test_last_message_returns_the_most_recent_message(): void
    {
        $conversation = Conversation::factory()->create();

        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->visitor_id,
            'content' => 'Premier message',
            'created_at' => now()->subDay(),
        ]);
        $latest = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->creator_id,
            'content' => 'Dernier message',
            'created_at' => now(),
        ]);

        $this->assertTrue($conversation->lastMessage->is($latest));
    }

    public function test_has_user_is_true_only_for_participants(): void
    {
        $conversation = Conversation::factory()->create();
        $outsider = User::factory()->create();

        $this->assertTrue($conversation->hasUser($conversation->creator));
        $this->assertTrue($conversation->hasUser($conversation->visitor));
        $this->assertFalse($conversation->hasUser($outsider));
    }

    public function test_other_participant_returns_the_counterpart(): void
    {
        $conversation = Conversation::factory()->create();

        $this->assertTrue(
            $conversation->otherParticipant($conversation->creator)->is($conversation->visitor)
        );
        $this->assertTrue(
            $conversation->otherParticipant($conversation->visitor)->is($conversation->creator)
        );
    }

    public function test_other_participant_returns_the_creator_for_a_non_participant(): void
    {
        $conversation = Conversation::factory()->create();
        $outsider = User::factory()->create();

        $this->assertTrue($conversation->otherParticipant($outsider)->is($conversation->creator));
    }
}
