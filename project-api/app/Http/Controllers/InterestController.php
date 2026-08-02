<?php

namespace App\Http\Controllers;

use App\Models\Interest;
use App\Models\Project;
use Illuminate\Http\Request;

class InterestController extends Controller
{
    // Toggle intérêt
    public function toggle(Request $request, Project $project)
    {
        $user = $request->user();
        if ($user->role !== 'visitor') {
            return response()->json(['message' => 'Seuls les visiteurs peuvent marquer un intérêt.'], 403);
        }

        $interest = Interest::where('user_id', $user->id)->where('project_id', $project->id)->first();
        if ($interest) {
            $interest->delete();
            return response()->json(['status' => 'removed']);
        }

        Interest::create(['user_id' => $user->id, 'project_id' => $project->id]);
        return response()->json(['status' => 'added']);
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