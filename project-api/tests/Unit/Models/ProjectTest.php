<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_belongs_to_a_user_and_a_category(): void
    {
        $creator = User::factory()->creator()->create();
        $category = Category::factory()->create();
        $project = Project::factory()->create([
            'user_id' => $creator->id,
            'category_id' => $category->id,
        ]);

        $this->assertTrue($project->user->is($creator));
        $this->assertTrue($project->category->is($category));
    }

    public function test_it_has_many_interests_and_conversations(): void
    {
        $project = Project::factory()->create();
        Interest::factory()->count(2)->create(['project_id' => $project->id]);
        Conversation::factory()->create([
            'project_id' => $project->id,
            'creator_id' => $project->user_id,
        ]);

        $this->assertCount(2, $project->interests);
        $this->assertCount(1, $project->conversations);
    }

    public function test_images_are_cast_to_an_array(): void
    {
        $project = Project::factory()->create(['images' => ['a.jpg', 'b.jpg']]);

        $this->assertSame(['a.jpg', 'b.jpg'], $project->fresh()->images);
    }

    public function test_budget_is_cast_to_a_two_decimal_string(): void
    {
        $project = Project::factory()->create(['budget' => 1500]);

        $this->assertSame('1500.00', $project->fresh()->budget);
    }

    public function test_user_id_is_guarded_against_mass_assignment(): void
    {
        $creator = User::factory()->creator()->create();
        $other = User::factory()->creator()->create();
        $category = Category::factory()->create();

        $project = $creator->projects()->create([
            'user_id' => $other->id,
            'category_id' => $category->id,
            'title' => 'Projet',
            'short_description' => 'Courte description',
            'description' => 'Description complète',
        ]);

        $this->assertSame($creator->id, $project->user_id);
    }
}
