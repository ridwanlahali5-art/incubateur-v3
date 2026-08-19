<?php

namespace App\Http\Controllers;
use App\Models\Project;
use App\Models\Conversation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    use AuthorizesRequests;
    /**
     * Créer une conversation.
     */
    public function store(Request $request)
    {
        $request->validate(['project_id' => 'required|exists:projects,id']);

        $project = Project::findOrFail($request->project_id);
        $user = $request->user();

        // Vérifier que le visiteur a marqué un intérêt
        $isInterested = $user->interests()->where('project_id', $project->id)->exists();
        if (! $isInterested) {
            return response()->json([
                'message' => 'Vous devez être intéressé par le projet pour démarrer une conversation.',
            ], 403);
        }

        // Vérifier si une conversation existe déjà
        $existing = Conversation::where('project_id', $project->id)
            ->where(function ($query) use ($user, $project) {
                $query->where(function ($q) use ($user, $project) {
                    $q->where('creator_id', $project->user_id)
                        ->where('visitor_id', $user->id);
                })->orWhere(function ($q) use ($user, $project) {
                    $q->where('creator_id', $user->id)
                        ->where('visitor_id', $project->user_id);
                });
            })
            ->first();

        if ($existing) {
            return response()->json($existing->load(Conversation::PARTICIPANT_RELATIONS));
        }

        $conversation = Conversation::create([
            'project_id' => $project->id,
            'creator_id' => $project->user_id,
            'visitor_id' => $user->id,
        ]);

        return response()->json($conversation->load(Conversation::PARTICIPANT_RELATIONS), 201);
    }

    /**
     * Liste des conversations de l'utilisateur.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Conversation::forUser($user)
            ->withParticipants()
            ->with(['messages' => function ($query) {
                $query->latest()->limit(1);
            }]);

        // Filtre par projet (pour le créateur)
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $conversations = $query->latest()->get();

        return response()->json($conversations);
    }

    /**
     * Afficher une conversation.
     */
    public function show(Conversation $conversation)
    {
        $this->authorize('view', $conversation);
        $conversation->load([...Conversation::PARTICIPANT_RELATIONS, 'messages.user:id,name']);

        return response()->json($conversation);
    }
}
