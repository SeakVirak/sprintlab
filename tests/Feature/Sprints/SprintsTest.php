<?php

namespace Tests\Feature\Sprints;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintsTest extends TestCase
{
    use RefreshDatabase;

    private User $pm;

    private User $admin;

    private User $po;

    private User $dev;

    private User $qa;

    private Project $project;

    private Project $liteProject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $this->admin = User::query()->where('email', 'admin@sprintlab.test')->firstOrFail();
        $this->po = User::query()->where('email', 'po@sprintlab.test')->firstOrFail();
        $this->dev = User::query()->where('email', 'dev@sprintlab.test')->firstOrFail();
        $this->qa = User::query()->where('email', 'qa@sprintlab.test')->firstOrFail();

        $this->project = Project::factory()
            ->standard()
            ->withMember($this->pm)
            ->withMember($this->dev)
            ->create(['created_by' => $this->pm->id]);

        $this->liteProject = Project::factory()
            ->lite()
            ->withMember($this->pm)
            ->create(['created_by' => $this->pm->id]);
    }

    /** PM can view sprints index. */
    public function test_pm_can_view_sprints_index(): void
    {
        $this->actingAs($this->pm)
            ->get(route('projects.sprints', $this->project))
            ->assertOk();
    }

    /** Lite project blocks all sprint routes (403). */
    public function test_lite_project_blocks_sprint_routes(): void
    {
        $this->actingAs($this->pm)
            ->get(route('projects.sprints', $this->liteProject))
            ->assertForbidden();

        $this->actingAs($this->pm)
            ->get(route('projects.sprints.create', $this->liteProject))
            ->assertForbidden();

        $this->actingAs($this->pm)
            ->post(route('projects.sprints.store', $this->liteProject), [
                'name' => 'Sprint 1',
                'start_date' => '2027-01-01',
                'end_date' => '2027-01-14',
            ])
            ->assertForbidden();
    }

    /** PM can create a sprint. */
    public function test_pm_can_create_sprint(): void
    {
        $this->actingAs($this->pm)
            ->post(route('projects.sprints.store', $this->project), [
                'name' => 'Sprint 1',
                'goal' => 'Deliver core features',
                'start_date' => '2027-01-02',
                'end_date' => '2027-01-15',
            ])
            ->assertRedirect(route('projects.sprints.show', [$this->project, $this->project->fresh()->sprints()->first()]));

        $this->assertSame('Sprint 1', $this->project->fresh()->sprints()->first()->name);
        $this->assertSame(SprintStatus::Planned, $this->project->fresh()->sprints()->first()->status);
    }

    /** Date overlap rejected. */
    public function test_date_overlap_rejected(): void
    {
        $this->actingAs($this->pm);

        $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');

        $this->post(route('projects.sprints.store', $this->project), [
            'name' => 'Sprint 2',
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-20',
        ])->assertSessionHasErrors('start_date');
    }

    /** Start sets capacity and status active. */
    public function test_start_sets_capacity_and_active(): void
    {
        $this->actingAs($this->pm);
        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');

        $this->post(route('projects.sprints.start.store', [$this->project, $sprint]), [
            'capacity_points' => 30,
            'capacity_note' => '',
        ])->assertRedirect(route('projects.sprints.show', [$this->project, $sprint]));

        $sprint->refresh();
        $this->assertSame(SprintStatus::Active, $sprint->status);
        $this->assertSame(30, $sprint->capacity_points);
    }

    /** Only one active sprint per project: starting a second is rejected. */
    public function test_only_one_active_sprint_per_project(): void
    {
        $this->actingAs($this->pm);

        $sprint1 = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');
        $this->startSprintHelper($sprint1, 30);
        $this->assertTrue($sprint1->fresh()->isActive(), 'sprint 1 should be active');

        $sprint2 = $this->createSprint('Sprint 2', '2027-02-01', '2027-02-14');

        $this->post(route('projects.sprints.start.store', [$this->project, $sprint2]), [
            'capacity_points' => 30,
            'capacity_note' => '',
        ])->assertSessionHasErrors();

        $sprint2->refresh();
        $this->assertSame(SprintStatus::Planned, $sprint2->status);
    }

    /** Over capacity requires a note. */
    public function test_over_capacity_requires_note(): void
    {
        $this->actingAs($this->pm);

        $item = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Big item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'story_points' => 50,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');
        $sprint->items()->attach($item->id, ['order' => 0]);

        $this->post(route('projects.sprints.start.store', [$this->project, $sprint]), [
            'capacity_points' => 10,
            'capacity_note' => '',
        ])->assertSessionHasErrors('capacity_note');

        $sprint->refresh();
        $this->assertSame(SprintStatus::Planned, $sprint->status);
    }

    /** Complete sprint moves unfinished items to backlog. */
    public function test_complete_moves_unfinished_items_to_backlog(): void
    {
        $this->actingAs($this->pm);

        $item = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Unfinished item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');
        $sprint->items()->attach($item->id, ['order' => 0]);

        $this->startSprintHelper($sprint, 30);

        $this->post(route('projects.sprints.complete', [$this->project, $sprint]), [
            'dispositions' => [$item->id => 'backlog'],
        ])->assertRedirect(route('projects.sprints.show', [$this->project, $sprint]));

        $sprint->refresh();
        $this->assertSame(SprintStatus::Completed, $sprint->status);

        $item->refresh();
        $this->assertFalse($sprint->fresh()->items->contains($item->id));
    }

    /** Complete sprint keeps items dispositioned to next sprint in the sprint. */
    public function test_complete_keeps_next_sprint_items_in_sprint(): void
    {
        $this->actingAs($this->pm);

        $item = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Next sprint item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');
        $sprint->items()->attach($item->id, ['order' => 0]);

        $this->startSprintHelper($sprint, 30);

        $this->post(route('projects.sprints.complete', [$this->project, $sprint]), [
            'dispositions' => [$item->id => 'next_sprint'],
        ])->assertRedirect(route('projects.sprints.show', [$this->project, $sprint]));

        $sprint->refresh();
        $this->assertSame(SprintStatus::Completed, $sprint->status);

        $this->assertTrue($sprint->fresh()->items->contains($item->id));
    }

    /** Delete planned sprint returns items to the top of the backlog, keeping relative order. */
    public function test_delete_planned_returns_items_to_top_of_backlog(): void
    {
        $this->actingAs($this->pm);

        // Pre-existing backlog items that must be shifted down to make room at the top.
        $existing1 = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Existing 1',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);
        $existing2 = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-2',
            'type' => ItemType::Task->value,
            'title' => 'Existing 2',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 1,
            'created_by' => $this->pm->id,
        ]);

        $item1 = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-3',
            'type' => ItemType::Story->value,
            'title' => 'Sprint Item 1',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 5,
            'created_by' => $this->pm->id,
        ]);
        $item2 = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-4',
            'type' => ItemType::Task->value,
            'title' => 'Sprint Item 2',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 6,
            'created_by' => $this->pm->id,
        ]);

        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');
        $sprint->items()->attach($item2->id, ['order' => 0]);
        $sprint->items()->attach($item1->id, ['order' => 1]);

        $this->delete(route('projects.sprints.destroy', [$this->project, $sprint]))
            ->assertRedirect(route('projects.sprints', $this->project));

        // Returned items land at the top, keeping their sprint relative order.
        $this->assertSame(0, $item2->fresh()->order);
        $this->assertSame(1, $item1->fresh()->order);
        // Existing items shifted down to make room.
        $this->assertSame(2, $existing1->fresh()->order);
        $this->assertSame(3, $existing2->fresh()->order);
        $this->assertFalse($this->project->fresh()->sprints()->exists());
    }

    /** Role 403 matrix: PO/Dev/QA cannot create/start/complete/delete. */
    public function test_role_403_matrix(): void
    {
        $this->actingAs($this->pm);
        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');

        foreach ([$this->po, $this->dev, $this->qa] as $user) {
            $this->actingAs($user)
                ->post(route('projects.sprints.store', $this->project), [
                    'name' => 'Sprint X',
                    'start_date' => '2027-02-01',
                    'end_date' => '2027-02-14',
                ])->assertForbidden();

            $this->actingAs($user)
                ->post(route('projects.sprints.start.store', [$this->project, $sprint]), [
                    'capacity_points' => 10,
                ])->assertForbidden();

            $this->actingAs($user)
                ->post(route('projects.sprints.complete', [$this->project, $sprint]), [])
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('projects.sprints.destroy', [$this->project, $sprint]))
                ->assertForbidden();
        }
    }

    /** Non-member PM cannot manage sprints on another project. */
    public function test_non_member_pm_cannot_manage_sprints(): void
    {
        $otherProject = Project::factory()->standard()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->pm)
            ->post(route('projects.sprints.store', $otherProject), [
                'name' => 'Sprint X',
                'start_date' => '2027-02-01',
                'end_date' => '2027-02-14',
            ])->assertForbidden();

        $this->actingAs($this->pm)
            ->get(route('projects.sprints', $otherProject))
            ->assertForbidden();
    }

    /** Non-member PM cannot start or delete sprints on another project. */
    public function test_non_member_pm_cannot_start_or_delete_sprints(): void
    {
        $otherProject = Project::factory()->standard()->create(['created_by' => $this->admin->id]);

        // Admin (creator) can create the sprint.
        $this->actingAs($this->admin);
        $this->post(route('projects.sprints.store', $otherProject), [
            'name' => 'Sprint X',
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-14',
        ])->assertRedirect();
        $sprint = $otherProject->fresh()->sprints()->latest()->first();

        // Non-member PM cannot start or delete it.
        $this->actingAs($this->pm);

        $this->post(route('projects.sprints.start.store', [$otherProject, $sprint]), [
            'capacity_points' => 10,
            'capacity_note' => '',
        ])->assertForbidden();

        $this->delete(route('projects.sprints.destroy', [$otherProject, $sprint]))
            ->assertForbidden();
    }

    /** Reject items from another project. */
    public function test_reject_items_from_another_project(): void
    {
        $this->actingAs($this->pm);

        $otherProject = Project::factory()->standard()->create(['created_by' => $this->admin->id]);
        $otherItem = BacklogItem::query()->create([
            'project_id' => $otherProject->id,
            'key' => $otherProject->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Foreign item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->admin->id,
        ]);

        $sprint = $this->createSprint('Sprint 1', '2027-01-02', '2027-01-15');

        $this->post(route('projects.sprints.items', [$this->project, $sprint]), [
            'items' => [$otherItem->id],
        ])->assertSessionHasErrors('items');
    }

    private function createSprint(string $name, string $start, string $end): Sprint
    {
        $this->post(route('projects.sprints.store', $this->project), [
            'name' => $name,
            'goal' => 'Test goal',
            'start_date' => $start,
            'end_date' => $end,
        ])->assertRedirect();

        return $this->project->fresh()->sprints()->where('name', $name)->firstOrFail();
    }

    private function startSprintHelper(Sprint $sprint, int $capacity): void
    {
        $this->post(route('projects.sprints.start.store', [$this->project, $sprint]), [
            'capacity_points' => $capacity,
            'capacity_note' => '',
        ]);
    }
}
