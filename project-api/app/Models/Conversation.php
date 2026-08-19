<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    use HasFactory;

    /**
     * Les attributs qui sont mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'project_id',
        'creator_id',
        'visitor_id',
        'content',
    ];

    /**
     * Le projet lié à cette conversation.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Le créateur du projet (porteur de projet).
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Le visiteur intéressé par le projet.
     */
    public function visitor()
    {
        return $this->belongsTo(User::class, 'visitor_id');
    }

    /**
     * Les messages de cette conversation.
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Récupère le dernier message de la conversation.
     */
    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latest();
    }

    /**
     * Vérifie si un utilisateur fait partie de cette conversation.
     */
    public function hasUser(User $user): bool
    {
        return $this->creator_id === $user->id || $this->visitor_id === $user->id;
    }

    /**
     * Récupère l'autre participant (pour l'affichage).
     */
    public function otherParticipant(User $user)
    {
        if ($this->creator_id === $user->id) {
            return $this->visitor;
        }
        return $this->creator;
    }
}
