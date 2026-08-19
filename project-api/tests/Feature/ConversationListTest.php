<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationListTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_filter_by_project_excludes_conversations_of_other_projects(): void
    {
        $category = Category::create(['name' => 'Technologie', 'slug' => 'technologie']);
        $creator = User::factory()->create(['role' => 'creator']);
        $visitor = User::factory()->create(['role' => 'visitor']);

        $project = $this->createProject($creator, $category, 'Premier projet');
        $otherProject = $this->createProject($creator, $category, 'Second projet');

        $expected = Conversation::create([
            'project_id' => $project->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);
        Conversation::create([
            'project_id' => $otherProject->id,
            'creator_id' => $creator->id,
            'visitor_id' => $visitor->id,
        ]);

        $this->actingAs($creator, 'sanctum')
            ->getJson("/api/conversations?project_id={$project->id}")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $expected->id);
    }

    private function createProject(User $creator, Category $category, string $title): Project
    {
        return $creator->projects()->create([
            'category_id' => $category->id,
            'title' => $title,
            'short_description' => 'Description courte',
            'description' => 'Description complète',
            'status' => Project::STATUS_PUBLISHED,
        ]);
    }
}
