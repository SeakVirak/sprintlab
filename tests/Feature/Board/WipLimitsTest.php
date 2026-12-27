<?php

namespace Tests\Feature\Board;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WipLimitsTest extends TestCase
{
    use RefreshDatabase;

    private User $pm;

    private User $admin;

    private User $po;

    private User $dev;

    private User $qa;

    private Project $project;

    private Project $otherProject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $this->admin = User::query()->where('email', 'admin@sprintlab.test')->firstOrFail();
        $this->po = User::query()->where('email', 'po@sprintlab.test')->firstOrFail();
        $this->dev = User::query()->where('email', 'dev@sprintlab.test')->firstOrFail();
        $this->qa = User::query()->where('email', 'qa@sprintlab.test')->firstOrFail();

        $this->project = Project::query()->firstOrFail();
        $this->project->members()->syncWithoutDetaching([
            $this->pm->id,
            $this->po->id,
            $this->dev->id,
            $this->qa->id,
        ]);

        $this->otherProject = Project::factory()->create([
            'created_by' => $this->admin->id,
        ]);
    }

    /** PM who created the project can set WIP limits. */
    public function test_pm_can_set_wip_limits(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.wip.update', $this->project), [
                'todo' => 2,
                'in_progress' => 3,
                'review' => '',
                'done' => 99,
            ])
            ->assertRedirect(route('projects.show', $this->project))
            ->assertSessionHas('status', 'WIP limits updated.');

        $this->project->refresh();

        $this->assertSame(2, $this->project->wip_limits['todo']);
        $this->assertSame(3, $this->project->wip_limits['in_progress']);
        $this->assertArrayNotHasKey('review', $this->project->wip_limits);
        $this->assertArrayNotHasKey('done', $this->project->wip_limits);
    }

    /** Admin can set WIP limits on any project. */
    public function test_admin_can_set_wip_limits(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('projects.wip.update', $this->otherProject), [
                'todo' => 5,
            ])
            ->assertRedirect(route('projects.show', $this->otherProject));

        $this->otherProject->refresh();
        $this->assertSame(5, $this->otherProject->wip_limits['todo']);
    }

    /** Product Owner cannot set WIP limits. */
    public function test_po_cannot_set_wip_limits(): void
    {
        $this->actingAs($this->po)
            ->patch(route('projects.wip.update', $this->project), [
                'todo' => 2,
            ])
            ->assertForbidden();

        $this->project->refresh();
        $this->assertNull($this->project->wip_limits);
    }

    /** Developer cannot set WIP limits. */
    public function test_developer_cannot_set_wip_limits(): void
    {
        $this->actingAs($this->dev)
            ->patch(route('projects.wip.update', $this->project), [
                'todo' => 2,
            ])
            ->assertForbidden();
    }

    /** QA cannot set WIP limits. */
    public function test_qa_cannot_set_wip_limits(): void
    {
        $this->actingAs($this->qa)
            ->patch(route('projects.wip.update', $this->project), [
                'todo' => 2,
            ])
            ->assertForbidden();
    }

    /** PM who is not a member cannot set WIP limits on another project. */
    public function test_non_member_pm_cannot_set_wip_limits(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.wip.update', $this->otherProject), [
                'todo' => 2,
            ])
            ->assertForbidden();
    }

    /** Empty input means no limit for that column. */
    public function test_empty_input_means_no_limit(): void
    {
        $this->project->update(['wip_limits' => ['todo' => 3]]);

        $this->actingAs($this->pm)
            ->patch(route('projects.wip.update', $this->project), [
                'todo' => '',
            ])
            ->assertRedirect(route('projects.show', $this->project));

        $this->project->refresh();
        $this->assertArrayNotHasKey('todo', $this->project->wip_limits);
    }

    /** Board column highlights when item count exceeds WIP limit. */
    public function test_board_highlights_column_over_wip_limit(): void
    {
        $this->project->update(['wip_limits' => ['todo' => 1]]);

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-10',
            'type' => ItemType::Story->value,
            'title' => 'Over limit item 1',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 10,
            'created_by' => $this->pm->id,
        ]);
        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-11',
            'type' => ItemType::Task->value,
            'title' => 'Over limit item 2',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 11,
            'created_by' => $this->pm->id,
        ]);

        $this->actingAs($this->pm)
            ->get(route('projects.board', $this->project))
            ->assertOk()
            ->assertSee('border-amber-400');
    }
}
