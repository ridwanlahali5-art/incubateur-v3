<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interest extends Model
{
    use HasFactory;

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
