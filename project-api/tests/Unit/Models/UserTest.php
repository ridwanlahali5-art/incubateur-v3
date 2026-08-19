<?php

namespace Tests\Unit\Models;

use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_default_to_the_visitor_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame('visitor', $user->fresh()->role);
    }

    public function test_it_has_projects_interests_and_messages(): void
    {
        $creator = User::factory()->creator()->create();
        $project = Project::factory()->create(['user_id' => $creator->id]);

        $visitor = User::factory()->visitor()->create();
        Interest::factory()->create(['user_id' => $visitor->id, 'project_id' => $project->id]);

        $conversation = Conversation::factory()->create([
            'project_id' => $project->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);
        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $visitor->id,
        ]);

        $this->assertCount(1, $creator->projects);
        $this->assertCount(1, $visitor->interests);
        $this->assertCount(1, $visitor->messages);
    }

    public function test_conversation_relations_are_split_by_role(): void
    {
        $conversation = Conversation::factory()->create();

        $this->assertCount(1, $conversation->creator->conversationsAsCreator);
        $this->assertCount(0, $conversation->creator->conversationsAsVisitor);
        $this->assertCount(1, $conversation->visitor->conversationsAsVisitor);
        $this->assertCount(0, $conversation->visitor->conversationsAsCreator);
    }

    public function test_password_is_hashed_and_hidden_from_serialization(): void
    {
        $user = User::create([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ]);

        $this->assertNotSame('secret123', $user->password);
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }
}
