<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    /**
     * Relations chargées pour l'affichage d'une conversation.
     *
     * @var array<string>
     */
    public const PARTICIPANT_RELATIONS = [
        'project:id,title',
        'creator:id,name',
        'visitor:id,name',
    ];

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
     * Limite aux conversations auxquelles l'utilisateur participe.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('creator_id', $user->id)
                ->orWhere('visitor_id', $user->id);
        });
    }

    /**
     * Charge le projet et les participants.
     */
    public function scopeWithParticipants(Builder $query): Builder
    {
        return $query->with(self::PARTICIPANT_RELATIONS);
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
