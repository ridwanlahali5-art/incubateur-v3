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
        $query = Project::with(['user:id,name', 'category:id,name,slug'])->published();

        // Filtre par catégorie (slug)
        if ($request->filled('category')) {
            $query->inCategorySlug($request->category);
        }

        // Filtre par catégorie ID
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Recherche textuelle (titre, description courte, description longue)
        if ($request->filled('search')) {
            $query->search($request->search);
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
        $query->sorted($request->get('sort_by', 'created_at'), $request->get('sort_order', 'desc'));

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
            $query->inCategorySlug($request->category);
        }
        if ($request->filled('search')) {
            $query->search($request->search, ['title']);
        }

        $projects = $query->latest()->paginate(10);
        return response()->json($projects);
    }

    // Création d'un projet
    public function store(Request $request)
    {
        $request->validate($this->validationRules('required'));

        $project = $request->user()->projects()->create($request->all());
        return response()->json($project->load('category'), 201);
    }

    // Afficher un projet
    public function show(Project $project)
    {
        $project->load(['user:id,name', 'category']);
        return response()->json($project);
    }

    // Mise à jour
    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $request->validate($this->validationRules('sometimes'));

        $project->update($request->all());
        return response()->json($project->load('category'));
    }

    // Suppression
    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);
        $project->delete();
        return response()->json(null, 204);
    }

    /**
     * Règles de validation d'un projet.
     *
     * @param  string  $presence  'required' à la création, 'sometimes' à la mise à jour.
     * @return array<string, string>
     */
    private function validationRules(string $presence): array
    {
        return [
            'title' => "{$presence}|string|max:255",
            'short_description' => "{$presence}|string|max:255",
            'description' => "{$presence}|string",
            'category_id' => "{$presence}|exists:categories,id",
            'status' => 'sometimes|in:brouillon,publié,terminé',
            'images' => 'nullable|array',
            'location' => 'nullable|string|max:255',
            'budget' => 'nullable|numeric|min:0',
        ];
    }
}
