<?php

namespace Tests\Unit\Policies;

use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use PHPUnit\Framework\TestCase;

class ProjectPolicyTest extends TestCase
{
    private ProjectPolicy $policy;

    private User $owner;

    private User $other;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new ProjectPolicy;

        $this->owner = new User;
        $this->owner->id = 1;

        $this->other = new User;
        $this->other->id = 2;

        $this->project = new Project;
        $this->project->id = 10;
        $this->project->user_id = $this->owner->id;
    }

    public function test_the_owner_can_update_and_delete_their_project(): void
    {
        $this->assertTrue($this->policy->update($this->owner, $this->project));
        $this->assertTrue($this->policy->delete($this->owner, $this->project));
    }

    public function test_another_user_cannot_update_or_delete_the_project(): void
    {
        $this->assertFalse($this->policy->update($this->other, $this->project));
        $this->assertFalse($this->policy->delete($this->other, $this->project));
    }

    public function test_remaining_abilities_are_denied(): void
    {
        $this->assertFalse($this->policy->viewAny($this->owner));
        $this->assertFalse($this->policy->view($this->owner, $this->project));
        $this->assertFalse($this->policy->create($this->owner));
        $this->assertFalse($this->policy->restore($this->owner, $this->project));
        $this->assertFalse($this->policy->forceDelete($this->owner, $this->project));
    }
}
