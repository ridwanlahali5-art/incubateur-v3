<?php

namespace Tests\Unit\Models;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_belongs_to_a_conversation_and_a_user(): void
    {
        $conversation = Conversation::factory()->create();
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $conversation->visitor_id,
        ]);

        $this->assertTrue($message->conversation->is($conversation));
        $this->assertTrue($message->user->is($conversation->visitor));
    }

    public function test_is_sent_by_distinguishes_the_author(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $message = Message::factory()->create(['user_id' => $author->id]);

        $this->assertTrue($message->isSentBy($author));
        $this->assertFalse($message->isSentBy($other));
    }

    public function test_excerpt_truncates_long_content(): void
    {
        $message = Message::factory()->make(['content' => str_repeat('a', 80)]);

        $this->assertSame(str_repeat('a', 50).'...', $message->excerpt);
    }

    public function test_excerpt_keeps_short_content_intact(): void
    {
        $message = Message::factory()->make(['content' => 'Bonjour']);

        $this->assertSame('Bonjour', $message->excerpt);
    }
}
