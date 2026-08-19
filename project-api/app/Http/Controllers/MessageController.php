<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    use AuthorizesRequests;
    /**
     * Messages d'une conversation.
     */
    public function index(Conversation $conversation)
    {
        $this->authorize('view', $conversation);
        $messages = $conversation->messages()
            ->with('user:id,name')
            ->oldest()
            ->get();
        
        return response()->json($messages);
    }

    /**
     * Envoyer un message.
     */
    public function store(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $request->validate(['content' => 'required|string|max:5000']);

        $message = $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'content' => $request->content,
        ]);

        return response()->json($message->load('user:id,name'), 201);
    }
}
