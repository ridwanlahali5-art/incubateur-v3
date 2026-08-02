<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed'];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
    public function interests()
    {
        return $this->hasMany(Interest::class);
    }
    public function conversationsAsCreator()
    {
        return $this->hasMany(Conversation::class, 'creator_id');
    }
    public function conversationsAsVisitor()
    {
        return $this->hasMany(Conversation::class, 'visitor_id');
    }
    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
