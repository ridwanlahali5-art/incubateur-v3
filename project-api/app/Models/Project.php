<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    public const STATUS_PUBLISHED = 'publié';

    /**
     * Colonnes utilisées par la recherche textuelle publique.
     *
     * @var array<string>
     */
    public const SEARCHABLE_COLUMNS = ['title', 'short_description', 'description'];

    /**
     * Colonnes autorisées pour le tri.
     *
     * @var array<string>
     */
    public const SORTABLE_COLUMNS = ['created_at', 'title', 'budget'];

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

    /**
     * Limite aux projets publiés.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Filtre par slug de catégorie.
     */
    public function scopeInCategorySlug(Builder $query, string $slug): Builder
    {
        return $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug));
    }

    /**
     * Recherche textuelle sur les colonnes données.
     *
     * @param  array<string>  $columns
     */
    public function scopeSearch(Builder $query, string $term, array $columns = self::SEARCHABLE_COLUMNS): Builder
    {
        return $query->where(function (Builder $q) use ($term, $columns) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'like', "%{$term}%");
            }
        });
    }

    /**
     * Tri restreint aux colonnes autorisées.
     */
    public function scopeSorted(Builder $query, ?string $sortBy, ?string $sortOrder): Builder
    {
        if (! in_array($sortBy, self::SORTABLE_COLUMNS, true)) {
            return $query;
        }

        return $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
    }
}
