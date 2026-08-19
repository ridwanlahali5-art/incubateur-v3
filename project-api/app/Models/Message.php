<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    /**
     * Les attributs qui sont mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'conversation_id',
        'user_id',
        'content',
    ];

    /**
     * La conversation à laquelle appartient ce message.
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * L'utilisateur qui a envoyé ce message.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Vérifie si le message a été envoyé par un utilisateur donné.
     */
    public function isSentBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Formate le message pour l'affichage (ex: tronquer si trop long).
     */
    public function getExcerptAttribute(): string
    {
        return \Illuminate\Support\Str::limit($this->content, 50);
    }
}
