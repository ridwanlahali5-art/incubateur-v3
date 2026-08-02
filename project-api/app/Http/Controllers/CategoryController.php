<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('projects')->get();
        return response()->json($categories);
    }

    public function show(Category $category)
    {
        $projects = $category->projects()
            ->where('status', 'publié')
            ->with('user:id,name')
            ->latest()
            ->paginate(12);

        return response()->json([
            'category' => $category,
            'projects' => $projects,
        ]);
    }
}
