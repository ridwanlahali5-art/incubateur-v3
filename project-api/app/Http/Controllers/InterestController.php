<?php

namespace App\Http\Controllers;

use App\Models\Interest;
use App\Models\Project;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InterestController extends Controller
{
    // Toggle intérêt
    public function toggle(Request $request, Project $project)
    {
        $user = $request->user();
        if ($user->role !== 'visitor') {
            return response()->json(['message' => 'Seuls les visiteurs peuvent marquer un intérêt.'], 403);
        }

        $status = DB::transaction(function () use ($user, $project) {
            $interest = Interest::where('user_id', $user->id)
                ->where('project_id', $project->id)
                ->lockForUpdate()
                ->first();

            if ($interest) {
                if (! $interest->delete()) {
                    throw new RuntimeException("La suppression de l'intérêt a échoué.");
                }

                return 'removed';
            }

            try {
                Interest::create(['user_id' => $user->id, 'project_id' => $project->id]);
            } catch (UniqueConstraintViolationException) {
                // L'intérêt a été créé par une requête concurrente : l'état voulu est déjà atteint.
            }

            return 'added';
        });

        return response()->json(['status' => $status]);
    }

    // Liste des intérêts du visiteur
    public function index(Request $request)
    {
        $interests = $request->user()->interests()
            ->with(['project' => function ($q) {
                $q->with('user:id,name', 'category:id,name');
            }])
            ->latest()
            ->get();
        return response()->json($interests);
    }

    // Vérifier si intéressé
    public function check(Request $request, Project $project)
    {
        $isInterested = Interest::where('user_id', $request->user()->id)
            ->where('project_id', $project->id)
            ->exists();
        return response()->json(['interested' => $isInterested]);
    }
}