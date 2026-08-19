<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'short_description',
        'description',
        'category_id',
        'status',
        'images',
        'location',
        'budget'
    ];

    protected $casts = [
        'images' => 'array',
        'budget' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function interests()
    {
        return $this->hasMany(Interest::class);
    }
    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }
}
