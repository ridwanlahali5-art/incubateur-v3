<?php

namespace Tests\Unit\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Policies\ConversationPolicy;
use PHPUnit\Framework\TestCase;

class ConversationPolicyTest extends TestCase
{
    public function test_participants_can_view_the_conversation(): void
    {
        $policy = new ConversationPolicy;

        $creator = new User;
        $creator->id = 1;
        $visitor = new User;
        $visitor->id = 2;
        $outsider = new User;
        $outsider->id = 3;

        $conversation = new Conversation;
        $conversation->creator_id = $creator->id;
        $conversation->visitor_id = $visitor->id;

        $this->assertTrue($policy->view($creator, $conversation));
        $this->assertTrue($policy->view($visitor, $conversation));
        $this->assertFalse($policy->view($outsider, $conversation));
    }
}
