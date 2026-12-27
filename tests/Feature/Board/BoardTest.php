<?php

namespace Tests\Feature\Board;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\BoardMoveHistory;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    private User $pm;

    private User $admin;

    private User $po;

    private User $dev;

    private User $qa;

    private Project $project;

    private BacklogItem $todoItem;

    private BacklogItem $inProgressItem;

    private BacklogItem $reviewItem;

    private BacklogItem $doneItem;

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

        $this->todoItem = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Todo item',
            'description' => 'A todo item.',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'assignee_id' => $this->dev->id,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        $this->inProgressItem = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-2',
            'type' => ItemType::Task->value,
            'title' => 'In progress item',
            'description' => 'An in progress item.',
            'priority' => ItemPriority::High->value,
            'status' => ItemStatus::InProgress->value,
            'assignee_id' => $this->dev->id,
            'started_at' => now(),
            'order' => 1,
            'created_by' => $this->pm->id,
        ]);

        $this->reviewItem = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-3',
            'type' => ItemType::Task->value,
            'title' => 'Review item',
            'description' => 'A review item.',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Review->value,
            'assignee_id' => $this->qa->id,
            'started_at' => now()->subDays(2),
            'order' => 2,
            'created_by' => $this->pm->id,
        ]);

        $this->doneItem = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-4',
            'type' => ItemType::Bug->value,
            'title' => 'Done item',
            'description' => 'A done item.',
            'priority' => ItemPriority::Critical->value,
            'status' => ItemStatus::Done->value,
            'assignee_id' => $this->dev->id,
            'started_at' => now()->subDays(3),
            'done_at' => now()->subDay(),
            'reopened_count' => 0,
            'order' => 3,
            'created_by' => $this->pm->id,
        ]);
    }

    /** PM can view the board. */
    public function test_pm_can_view_board(): void
    {
        $this->actingAs($this->pm)
            ->get(route('projects.board', $this->project))
            ->assertOk()
            ->assertSee($this->project->key)
            ->assertSee('To do')
            ->assertSee('In progress')
            ->assertSee('Review')
            ->assertSee('Done');
    }

    /** Developer member can view board of own project. */
    public function test_developer_can_view_board_own_project(): void
    {
        $this->actingAs($this->dev)
            ->get(route('projects.board', $this->project))
            ->assertOk()
            ->assertSee($this->project->key);
    }

    /** QA member can view board of own project. */
    public function test_qa_can_view_board_own_project(): void
    {
        $this->actingAs($this->qa)
            ->get(route('projects.board', $this->project))
            ->assertOk()
            ->assertSee($this->project->key);
    }

    /** Admin can view board without membership. */
    public function test_admin_can_view_board_without_membership(): void
    {
        $this->actingAs($this->admin)
            ->get(route('projects.board', $this->project))
            ->assertOk()
            ->assertSee($this->project->key);
    }

    /** Non-member cannot view board. */
    public function test_non_member_cannot_view_board(): void
    {
        $other = User::factory()->developer()->create();

        $this->actingAs($other)
            ->get(route('projects.board', $this->project))
            ->assertForbidden();
    }

    /** Non-member PO cannot move a card (403). */
    public function test_non_member_po_cannot_move_card(): void
    {
        $otherProject = Project::factory()->create(['created_by' => $this->pm->id]);

        $item = BacklogItem::query()->create([
            'project_id' => $otherProject->id,
            'key' => $otherProject->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Other project item',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->po->id,
        ]);

        // PO is creator so backlog.update passes, but not a member of otherProject -> 403.
        $this->actingAs($this->po)
            ->patch(route('projects.backlog.move', [$otherProject, $item]), [
                'status' => ItemStatus::InProgress->value,
            ])
            ->assertForbidden();

        $this->assertSame(ItemStatus::Todo->value, $item->fresh()->status->value);
        $this->assertDatabaseMissing('board_move_histories', ['backlog_item_id' => $item->id]);
    }

    /** Non-member PO cannot block a card (403). */
    public function test_non_member_po_cannot_block_card(): void
    {
        $otherProject = Project::factory()->create(['created_by' => $this->pm->id]);

        $item = BacklogItem::query()->create([
            'project_id' => $otherProject->id,
            'key' => $otherProject->key.'-2',
            'type' => ItemType::Story->value,
            'title' => 'Other project item 2',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->po->id,
        ]);

        $this->actingAs($this->po)
            ->patch(route('projects.backlog.block', [$otherProject, $item]), [
                'reason' => 'Needs clarification',
                'owner_id' => $this->pm->id,
            ])
            ->assertForbidden();

        $this->assertFalse($item->fresh()->isBlocked());
    }

    /** PM can move todo → in progress and started_at is set. */
    public function test_pm_can_move_todo_to_in_progress_sets_started_at(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.move', [$this->project, $this->todoItem]), [
                'status' => ItemStatus::InProgress->value,
            ])
            ->assertStatus(200);

        $this->todoItem->refresh();
        $this->assertSame(ItemStatus::InProgress->value, $this->todoItem->status->value);
        $this->assertNotNull($this->todoItem->started_at);
        $this->assertDatabaseHas('board_move_histories', [
            'backlog_item_id' => $this->todoItem->id,
            'from_status' => ItemStatus::Todo->value,
            'to_status' => ItemStatus::InProgress->value,
        ]);
    }

    /** Moving in_progress → done sets done_at. */
    public function test_move_in_progress_to_done_sets_done_at(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.move', [$this->project, $this->inProgressItem]), [
                'status' => ItemStatus::Done->value,
            ])
            ->assertStatus(200);

        $this->inProgressItem->refresh();
        $this->assertSame(ItemStatus::Done->value, $this->inProgressItem->status->value);
        $this->assertNotNull($this->inProgressItem->done_at);
    }

    /** Moving done → review clears done_at and increments reopened_count. */
    public function test_move_done_to_review_clears_done_at_and_increments_reopened_count(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.move', [$this->project, $this->doneItem]), [
                'status' => ItemStatus::Review->value,
            ])
            ->assertStatus(200);

        $this->doneItem->refresh();
        $this->assertSame(ItemStatus::Review->value, $this->doneItem->status->value);
        $this->assertNull($this->doneItem->done_at);
        $this->assertSame(1, $this->doneItem->reopened_count);
        $this->assertDatabaseHas('board_move_histories', [
            'backlog_item_id' => $this->doneItem->id,
            'from_status' => ItemStatus::Done->value,
            'to_status' => ItemStatus::Review->value,
        ]);
    }

    /** Moving an item that belongs to a completed sprint is rejected (read-only). */
    public function test_move_item_in_completed_sprint_is_rejected(): void
    {
        $sprint = $this->project->sprints()->create([
            'name' => 'Completed Sprint',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Completed,
        ]);
        $sprint->items()->attach($this->todoItem->id, ['order' => 0]);

        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.move', [$this->project, $this->todoItem]), [
                'status' => ItemStatus::Todo->value,
            ])
            ->assertStatus(302); // validation error redirect

        $this->assertSame(ItemStatus::Todo->value, $this->todoItem->fresh()->status->value);
        $this->assertDatabaseMissing('board_move_histories', [
            'backlog_item_id' => $this->todoItem->id,
        ]);
    }

    /** Any-to-any move between different statuses is allowed. */
    public function test_any_to_any_move_between_different_statuses_is_allowed(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.move', [$this->project, $this->doneItem]), [
                'status' => ItemStatus::Todo->value,
            ])
            ->assertStatus(200);

        $this->doneItem->refresh();
        $this->assertSame(ItemStatus::Todo->value, $this->doneItem->status->value);
        $this->assertNull($this->doneItem->done_at);
        $this->assertSame(1, $this->doneItem->reopened_count);
    }

    /** Same-status move does nothing and creates no history row. */
    public function test_same_status_move_does_nothing(): void
    {
        $beforeCount = BoardMoveHistory::query()->where('backlog_item_id', $this->todoItem->id)->count();

        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.move', [$this->project, $this->todoItem]), [
                'status' => ItemStatus::Todo->value,
            ])
            ->assertStatus(200);

        $this->assertSame($beforeCount, BoardMoveHistory::query()->where('backlog_item_id', $this->todoItem->id)->count());
        $this->assertSame(ItemStatus::Todo->value, $this->todoItem->fresh()->status->value);
    }

    /** Developer can move their assigned item. */
    public function test_developer_can_move_assigned_item(): void
    {
        $this->actingAs($this->dev)
            ->patch(route('projects.backlog.move', [$this->project, $this->todoItem]), [
                'status' => ItemStatus::InProgress->value,
            ])
            ->assertStatus(200);

        $this->assertSame(ItemStatus::InProgress->value, $this->todoItem->fresh()->status->value);
    }

    /** Developer cannot move an item they neither created nor are assigned to. */
    public function test_developer_cannot_move_unassigned_item(): void
    {
        $notAssigned = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-9',
            'type' => ItemType::Task->value,
            'title' => 'Not assigned to dev',
            'description' => 'desc',
            'priority' => ItemPriority::Low->value,
            'status' => ItemStatus::Todo->value,
            'assignee_id' => $this->qa->id,
            'order' => 9,
            'created_by' => $this->pm->id,
        ]);

        $this->actingAs($this->dev)
            ->patch(route('projects.backlog.move', [$this->project, $notAssigned]), [
                'status' => ItemStatus::InProgress->value,
            ])
            ->assertForbidden();

        $this->assertSame(ItemStatus::Todo->value, $notAssigned->fresh()->status->value);
    }

    /** QA cannot move an item they neither created nor are assigned to. */
    public function test_qa_cannot_move_unassigned_item(): void
    {
        $this->actingAs($this->qa)
            ->patch(route('projects.backlog.move', [$this->project, $this->todoItem]), [
                'status' => ItemStatus::InProgress->value,
            ])
            ->assertForbidden();

        $this->assertSame(ItemStatus::Todo->value, $this->todoItem->fresh()->status->value);
    }

    /** Blocking a card sets reason and owner. */
    public function test_block_item_sets_reason_and_owner(): void
    {
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.block', [$this->project, $this->todoItem]), [
                'reason' => 'Waiting on design',
                'owner_id' => $this->dev->id,
            ])
            ->assertRedirect(route('projects.board', $this->project));

        $this->assertTrue($this->todoItem->fresh()->isBlocked());
        $this->assertSame('Waiting on design', $this->todoItem->fresh()->blocked_reason);
        $this->assertSame($this->dev->id, $this->todoItem->fresh()->blocked_by);
        $this->assertNotNull($this->todoItem->fresh()->blocked_at);
    }

    /** Unblocking clears blocked fields. */
    public function test_unblock_clears_blocked_fields(): void
    {
        $this->todoItem->update([
            'blocked_reason' => 'Blocked',
            'blocked_by' => $this->dev->id,
            'blocked_at' => now(),
        ]);

        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.unblock', [$this->project, $this->todoItem]))
            ->assertRedirect(route('projects.board', $this->project));

        $this->assertFalse($this->todoItem->fresh()->isBlocked());
        $this->assertNull($this->todoItem->fresh()->blocked_reason);
        $this->assertNull($this->todoItem->fresh()->blocked_by);
        $this->assertNull($this->todoItem->fresh()->blocked_at);
    }

    /** Non-member cannot block a card. */
    public function test_non_member_cannot_block_card(): void
    {
        $other = User::factory()->developer()->create();

        $this->actingAs($other)
            ->patch(route('projects.backlog.block', [$this->project, $this->todoItem]), [
                'reason' => 'Blocked',
                'owner_id' => $this->pm->id,
            ])
            ->assertForbidden();

        $this->assertFalse($this->todoItem->fresh()->isBlocked());
    }

    /** Non-member PO cannot unblock a card (403). */
    public function test_non_member_po_cannot_unblock_card(): void
    {
        $otherProject = Project::factory()->create(['created_by' => $this->pm->id]);

        $item = BacklogItem::query()->create([
            'project_id' => $otherProject->id,
            'key' => $otherProject->key.'-9',
            'type' => ItemType::Story->value,
            'title' => 'Blocked item',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'blocked_reason' => 'Waiting',
            'blocked_by' => $this->po->id,
            'blocked_at' => now(),
            'order' => 9,
            'created_by' => $this->po->id,
        ]);

        // PO is creator so board.update passes, but not a member of otherProject -> 403.
        $this->actingAs($this->po)
            ->patch(route('projects.backlog.unblock', [$otherProject, $item]))
            ->assertForbidden();

        $this->assertTrue($item->fresh()->isBlocked());
    }

    /** Card age is computed in working days (Mon-Fri). */
    public function test_card_age_is_computed_in_working_days(): void
    {
        $item = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-7',
            'type' => ItemType::Task->value,
            'title' => 'Age item',
            'description' => 'desc',
            'priority' => ItemPriority::Low->value,
            'status' => ItemStatus::InProgress->value,
            'assignee_id' => $this->dev->id,
            'started_at' => now()->subWeek(),
            'order' => 7,
            'created_by' => $this->pm->id,
        ]);

        $age = $item->ageInWorkingDays();

        $this->assertGreaterThanOrEqual(4, $age);
        $this->assertLessThanOrEqual(5, $age);
    }

    /** Board index avoids N+1 queries. */
    public function test_board_index_avoids_n_plus_one_queries(): void
    {
        $this->actingAs($this->admin);

        $otherProject = Project::factory()->create([
            'key' => 'XYZ',
            'created_by' => $this->pm->id,
            'next_item_number' => 1,
        ]);

        BacklogItem::factory()->count(6)->forProject($otherProject, $this->pm)->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('projects.board', $otherProject))->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queryCount, "Expected constant query count on board index, got {$queryCount}.");
    }
}
