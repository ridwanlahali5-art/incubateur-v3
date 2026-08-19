<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->creator(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(3),
            'short_description' => fake()->sentence(8),
            'description' => fake()->paragraph(),
            'status' => 'publié',
            'images' => null,
            'location' => fake()->city(),
            'budget' => fake()->randomFloat(2, 1000, 100000),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'brouillon']);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'publié']);
    }
}
