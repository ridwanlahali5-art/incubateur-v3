<?php

namespace App\Http\Controllers;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Request;

class ConversationPolicy extends Controller
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $user->id === $conversation->creator_id || $user->id === $conversation->visitor_id;
    }
}
