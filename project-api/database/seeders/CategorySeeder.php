<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Agriculture', 'slug' => 'agriculture', 'description' => 'Projets agricoles et agroalimentaires'],
            ['name' => 'Technologie', 'slug' => 'technologie', 'description' => 'Startups tech, applications, logiciels'],
            ['name' => 'Santé', 'slug' => 'sante', 'description' => 'Projets dans le domaine médical et la santé'],
            ['name' => 'Éducation', 'slug' => 'education', 'description' => 'Formation, e-learning, edtech'],
            ['name' => 'Énergie', 'slug' => 'energie', 'description' => 'Énergies renouvelables et durables'],
            ['name' => 'Immobilier', 'slug' => 'immobilier', 'description' => 'Construction, promotion immobilière'],
            ['name' => 'Commerce', 'slug' => 'commerce', 'description' => 'E-commerce, retail, distribution'],
            ['name' => 'Finance', 'slug' => 'finance', 'description' => 'Fintech, investissement, banque'],
            ['name' => 'Art & Culture', 'slug' => 'art-culture', 'description' => 'Projets artistiques et culturels'],
            ['name' => 'Transport', 'slug' => 'transport', 'description' => 'Logistique, mobilité, transport'],
            ['name' => 'Environnement', 'slug' => 'environnement', 'description' => 'Écologie, développement durable'],
            ['name' => 'Tourisme', 'slug' => 'tourisme', 'description' => 'Hôtellerie, voyage, loisirs'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}