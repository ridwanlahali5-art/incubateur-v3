<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $interest = $user->interests()->where('project_id', $project->id)->first();
        if (! $interest) {
            return response()->json([
                'message' => 'Vous devez être intéressé par le projet pour démarrer une conversation.',
            ], 403);
        }

        [$conversation, $created] = DB::transaction(function () use ($project, $user) {
            // Vérifier si une conversation existe déjà pour ce projet entre ces deux utilisateurs
            $existing = Conversation::where('project_id', $project->id)
                ->where(function ($query) use ($user, $project) {
                    $query->where(function ($query) use ($user, $project) {
                        $query->where('creator_id', $project->user_id)
                            ->where('visitor_id', $user->id);
                    })->orWhere(function ($query) use ($user, $project) {
                        $query->where('creator_id', $user->id)
                            ->where('visitor_id', $project->user_id);
                    });
                })
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [$existing, false];
            }

            return [Conversation::create([
                'project_id' => $project->id,
                'creator_id' => $project->user_id,
                'visitor_id' => $user->id,
            ]), true];
        });

        return response()->json(
            $conversation->load(['project:id,title', 'creator:id,name', 'visitor:id,name']),
            $created ? 201 : 200
        );
    }

    /**
     * Liste des conversations de l'utilisateur.
     */
    public function index(Request $request)
    {
        $request->validate(['project_id' => 'sometimes|integer|exists:projects,id']);

        $user = $request->user();

        $query = Conversation::where(function ($query) use ($user) {
            $query->where('creator_id', $user->id)
                ->orWhere('visitor_id', $user->id);
        })
            ->with(['project:id,title', 'creator:id,name', 'visitor:id,name'])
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
        $conversation->load([
            'project:id,title',
            'creator:id,name',
            'visitor:id,name',
            'messages.user:id,name'
        ]);

        return response()->json($conversation);
    }
}
