<?php

namespace Tests\Unit\Models;

use App\Models\Interest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterestTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_belongs_to_a_user_and_a_project(): void
    {
        $user = User::factory()->visitor()->create();
        $project = Project::factory()->create();
        $interest = Interest::factory()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
        ]);

        $this->assertTrue($interest->user->is($user));
        $this->assertTrue($interest->project->is($project));
    }

    public function test_a_user_cannot_be_interested_twice_in_the_same_project(): void
    {
        $user = User::factory()->visitor()->create();
        $project = Project::factory()->create();
        Interest::factory()->create(['user_id' => $user->id, 'project_id' => $project->id]);

        $this->expectException(QueryException::class);
        Interest::factory()->create(['user_id' => $user->id, 'project_id' => $project->id]);
    }
}
