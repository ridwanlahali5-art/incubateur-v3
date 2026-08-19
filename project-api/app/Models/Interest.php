<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Interest extends Model
{
    /**
     * Les attributs qui sont mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'project_id',
    ];

    /**
     * Limite à l'intérêt d'un utilisateur pour un projet.
     */
    public function scopeForUserAndProject(Builder $query, User $user, Project $project): Builder
    {
        return $query->where('user_id', $user->id)->where('project_id', $project->id);
    }

    /**
     * L'utilisateur qui a marqué l'intérêt.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Le projet qui a reçu l'intérêt.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
