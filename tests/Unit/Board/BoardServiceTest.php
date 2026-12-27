<?php

namespace Tests\Unit\Board;

use App\Enums\ItemStatus;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Services\BoardService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BoardServiceTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $pm;

    private BacklogItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();

        $this->project = Project::query()->firstOrFail();

        $this->item = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => 'story',
            'title' => 'Service test item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);
    }

    /** Moving todo → in_progress sets started_at and records history. */
    public function test_todo_to_in_progress_sets_started_at_and_history(): void
    {
        $service = new BoardService;

        $service->moveItem($this->item, ItemStatus::InProgress->value, $this->pm);

        $this->item->refresh();
        $this->assertSame(ItemStatus::InProgress->value, $this->item->status->value);
        $this->assertNotNull($this->item->started_at);
        $this->assertDatabaseHas('board_move_histories', [
            'backlog_item_id' => $this->item->id,
            'from_status' => ItemStatus::Todo->value,
            'to_status' => ItemStatus::InProgress->value,
        ]);
    }

    /** Moving in_progress → done sets done_at. */
    public function test_in_progress_to_done_sets_done_at(): void
    {
        $service = new BoardService;

        $service->moveItem($this->item, ItemStatus::InProgress->value, $this->pm);
        $service->moveItem($this->item, ItemStatus::Done->value, $this->pm);

        $this->item->refresh();
        $this->assertSame(ItemStatus::Done->value, $this->item->status->value);
        $this->assertNotNull($this->item->done_at);
    }

    /** Moving out of done clears done_at and increments reopened_count. */
    public function test_out_of_done_clears_done_at_and_increments_reopened_count(): void
    {
        $service = new BoardService;

        $service->moveItem($this->item, ItemStatus::InProgress->value, $this->pm);
        $service->moveItem($this->item, ItemStatus::Done->value, $this->pm);
        $service->moveItem($this->item, ItemStatus::Review->value, $this->pm);

        $this->item->refresh();
        $this->assertSame(ItemStatus::Review->value, $this->item->status->value);
        $this->assertNull($this->item->done_at);
        $this->assertSame(1, $this->item->reopened_count);
    }

    /** Same-status move does nothing and creates no history row. */
    public function test_same_status_move_is_noop(): void
    {
        $service = new BoardService;

        $service->moveItem($this->item, ItemStatus::Todo->value, $this->pm);

        $this->item->refresh();
        $this->assertSame(ItemStatus::Todo->value, $this->item->status->value);
        $this->assertDatabaseMissing('board_move_histories', [
            'backlog_item_id' => $this->item->id,
        ]);
    }

    /** Block and unblock toggles blocked fields. */
    public function test_block_and_unblock_toggle_blocked_fields(): void
    {
        $service = new BoardService;

        $service->blockItem($this->item, 'Waiting on API', $this->pm);

        $this->item->refresh();
        $this->assertTrue($this->item->isBlocked());
        $this->assertSame('Waiting on API', $this->item->blocked_reason);
        $this->assertSame($this->pm->id, $this->item->blocked_by);
        $this->assertNotNull($this->item->blocked_at);

        $service->unblockItem($this->item);

        $this->item->refresh();
        $this->assertFalse($this->item->isBlocked());
        $this->assertNull($this->item->blocked_reason);
        $this->assertNull($this->item->blocked_by);
        $this->assertNull($this->item->blocked_at);
    }

    /** WIP limit: no limit means not over limit. */
    public function test_no_wip_limit_means_not_over_limit(): void
    {
        $service = new BoardService;

        $this->assertFalse($service->isColumnOverLimit($this->project, ItemStatus::Todo->value));
    }

    /** WIP limit: column over limit returns true. */
    public function test_column_over_limit_returns_true(): void
    {
        $service = new BoardService;

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-9',
            'type' => 'story',
            'title' => 'Over limit item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 9,
            'created_by' => $this->pm->id,
        ]);

        $this->project->update(['wip_limits' => ['todo' => 0]]);

        $pf = $this->project->fresh();

        $this->assertTrue($service->isColumnOverLimit($pf, ItemStatus::Todo->value));
    }

    /** WIP limit: Done has no limit by default. */
    public function test_done_has_no_limit_by_default(): void
    {
        $service = new BoardService;

        $this->assertFalse($service->isColumnOverLimit($this->project, ItemStatus::Done->value));
    }

    /** Moving an item that belongs to a completed sprint is rejected (read-only). */
    public function test_move_rejects_items_in_completed_sprint(): void
    {
        $service = new BoardService;

        $sprint = $this->project->sprints()->create([
            'name' => 'Completed Sprint',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Completed,
        ]);
        $sprint->items()->attach($this->item->id, ['order' => 0]);

        $this->expectException(ValidationException::class);
        $service->moveItem($this->item, ItemStatus::Done->value, $this->pm);

        $this->item->refresh();
        $this->assertSame(ItemStatus::Todo->value, $this->item->status->value);
        $this->assertDatabaseMissing('board_move_histories', [
            'backlog_item_id' => $this->item->id,
        ]);
    }
}
