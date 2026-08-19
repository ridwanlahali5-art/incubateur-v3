<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function project(User $creator, string $status = 'publié'): Project
    {
        $category = Category::create([
            'name' => 'Technologie',
            'slug' => 'technologie',
            'description' => 'Tests',
        ]);

        return $creator->projects()->create([
            'category_id' => $category->id,
            'title' => 'Projet test',
            'short_description' => 'Description courte',
            'description' => 'Description complète',
            'status' => $status,
        ]);
    }

    public function test_draft_project_is_not_publicly_visible(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $project = $this->project($creator, 'brouillon');

        $this->getJson("/api/projects/{$project->id}")->assertNotFound();

        $this->actingAs($creator, 'sanctum')
            ->getJson("/api/projects/{$project->id}")
            ->assertOk();
    }

    public function test_visitor_cannot_create_project(): void
    {
        $visitor = User::factory()->create(['role' => 'visitor']);
        $category = Category::create(['name' => 'Tech', 'slug' => 'tech', 'description' => 'Tests']);

        $this->actingAs($visitor, 'sanctum')
            ->postJson('/api/projects', [
                'title' => 'Projet',
                'short_description' => 'Courte',
                'description' => 'Longue',
                'category_id' => $category->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_project_owner_cannot_be_reassigned_through_update(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $attacker = User::factory()->create(['role' => 'creator']);
        $project = $this->project($creator);

        $this->actingAs($creator, 'sanctum')
            ->putJson("/api/projects/{$project->id}", [
                'title' => 'Nouveau titre',
                'user_id' => $attacker->id,
            ])
            ->assertOk();

        $this->assertSame($creator->id, $project->fresh()->user_id);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'user@example.com',
                'password' => 'mauvais-mot-de-passe',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'mauvais-mot-de-passe',
        ])->assertStatus(429);
    }

    public function test_short_passwords_are_rejected_at_registration(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Test',
            'email' => 'nouveau@example.com',
            'password' => 'court7',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }
}
