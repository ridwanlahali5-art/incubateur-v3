<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    use AuthorizesRequests;
    // Liste publique avec filtres
    public function index(Request $request)
    {
        $query = Project::with(['user:id,name', 'category:id,name,slug'])
            ->where('status', 'publié');

        // Filtre par catégorie (slug)
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Filtre par catégorie ID
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Recherche textuelle (titre, description courte, description longue)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Localisation
        if ($request->filled('location')) {
            $query->where('location', 'like', "%{$request->location}%");
        }

        // Budget min / max
        if ($request->filled('budget_min')) {
            $query->where('budget', '>=', $request->budget_min);
        }
        if ($request->filled('budget_max')) {
            $query->where('budget', '<=', $request->budget_max);
        }

        // Tri
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowedSorts = ['created_at', 'title', 'budget'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
        }

        $projects = $query->paginate(12);
        return response()->json($projects);
    }

    // Projets du créateur connecté avec filtres
    public function myProjects(Request $request)
    {
        $query = $request->user()->projects()->with('category:id,name,slug');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        $projects = $query->latest()->paginate(10);
        return response()->json($projects);
    }

    // Création d'un projet
    public function store(Request $request)
    {
        $this->authorize('create', Project::class);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'short_description' => 'required|string|max:255',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'status' => 'sometimes|in:brouillon,publié,terminé',
            'images' => 'nullable|array',
            'images.*' => 'string|max:2048',
            'location' => 'nullable|string|max:255',
            'budget' => 'nullable|numeric|min:0',
        ]);

        $project = $request->user()->projects()->create($data);
        return response()->json($project->load('category'), 201);
    }

    // Afficher un projet
    public function show(Project $project)
    {
        if ($project->status !== 'publié' && auth('sanctum')->id() !== $project->user_id) {
            abort(404);
        }

        $project->load(['user:id,name', 'category']);
        return response()->json($project);
    }

    // Mise à jour
    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'short_description' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'category_id' => 'sometimes|exists:categories,id',
            'status' => 'sometimes|in:brouillon,publié,terminé',
            'images' => 'nullable|array',
            'images.*' => 'string|max:2048',
            'location' => 'nullable|string|max:255',
            'budget' => 'nullable|numeric|min:0',
        ]);

        $project->update($data);
        return response()->json($project->load('category'));
    }

    // Suppression
    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);
        $project->delete();
        return response()->json(null, 204);
    }
}
