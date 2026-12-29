<?php

namespace Tests\Unit\Sprints;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Services\SprintService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SprintServiceTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $pm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $this->project = Project::factory()->standard()->create(['created_by' => $this->pm->id]);
    }

    /** Detects overlapping sprint dates. */
    public function test_detects_overlapping_dates(): void
    {
        $service = new SprintService;

        $sprint1 = $this->project->sprints()->create([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Planned,
        ]);

        $overlapping = $this->project->sprints()->create([
            'name' => 'Sprint 2',
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-20',
            'status' => SprintStatus::Planned,
        ]);

        $this->assertTrue($sprint1->hasOverlappingDates());
        $this->assertTrue($overlapping->hasOverlappingDates());
    }

    /** Non-overlapping dates are allowed. */
    public function test_non_overlapping_dates_allowed(): void
    {
        $service = new SprintService;

        $sprint1 = $this->project->sprints()->create([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Planned,
        ]);

        $nonOverlapping = $this->project->sprints()->create([
            'name' => 'Sprint 2',
            'start_date' => '2027-01-16',
            'end_date' => '2027-01-29',
            'status' => SprintStatus::Planned,
        ]);

        $this->assertFalse($sprint1->hasOverlappingDates($nonOverlapping));
        $this->assertFalse($nonOverlapping->hasOverlappingDates($sprint1));
    }

    /** Contains enclosing dates. */
    public function test_enclosing_dates_overlap(): void
    {
        $service = new SprintService;

        $sprint1 = $this->project->sprints()->create([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-20',
            'status' => SprintStatus::Planned,
        ]);

        $enclosed = $this->project->sprints()->create([
            'name' => 'Sprint 2',
            'start_date' => '2027-01-05',
            'end_date' => '2027-01-10',
            'status' => SprintStatus::Planned,
        ]);

        $this->assertTrue($sprint1->hasOverlappingDates());
        $this->assertTrue($enclosed->hasOverlappingDates());
    }

    /** Pure overlaps() detects partial overlap. */
    public function test_overlaps_detects_partial_overlap(): void
    {
        $sprint1 = new Sprint([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
        ]);
        $sprint2 = new Sprint([
            'name' => 'Sprint 2',
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-20',
        ]);

        $this->assertTrue($sprint1->overlaps($sprint2));
        $this->assertTrue($sprint2->overlaps($sprint1));
    }

    /** Pure overlaps() accepts touching boundaries. */
    public function test_overlaps_accepts_touching_boundaries(): void
    {
        $sprint1 = new Sprint([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
        ]);
        $sprint2 = new Sprint([
            'name' => 'Sprint 2',
            'start_date' => '2027-01-16',
            'end_date' => '2027-01-29',
        ]);

        $this->assertFalse($sprint1->overlaps($sprint2));
    }

    /** Completed sprint is read-only. */
    public function test_completed_sprint_is_read_only(): void
    {
        $service = new SprintService;

        $sprint = $this->project->sprints()->create([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Planned,
        ]);

        $this->assertFalse($service->isReadOnly($sprint));

        $sprint->status = SprintStatus::Completed;
        $sprint->save();

        $this->assertTrue($service->isReadOnly($sprint));
    }

    /** Items keep relative order when returned to backlog. */
    public function test_items_keep_relative_order_on_delete(): void
    {
        $service = new SprintService;

        $sprint = $this->project->sprints()->create([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Planned,
        ]);

        $item1 = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Item 1',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);
        $item2 = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-2',
            'type' => ItemType::Task->value,
            'title' => 'Item 2',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 1,
            'created_by' => $this->pm->id,
        ]);

        $sprint->items()->attach($item1->id, ['order' => 0]);
        $sprint->items()->attach($item2->id, ['order' => 1]);

        $service->deletePlannedSprint($sprint);

        // Items return to the TOP of the backlog (orders 0, 1), keeping their
        // sprint relative order, instead of being appended at the bottom.
        $this->assertSame(0, $item1->fresh()->order);
        $this->assertSame(1, $item2->fresh()->order);
        $this->assertDatabaseMissing('sprints', ['id' => $sprint->id]);
    }

    /** Only one active sprint per project: starting a second is rejected at the service level. */
    public function test_only_one_active_sprint_at_service_level(): void
    {
        $service = new SprintService;

        $sprint1 = $this->project->sprints()->create([
            'name' => 'Sprint 1',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Planned,
        ]);
        $service->startSprint($sprint1, 30, null);

        $this->assertTrue($sprint1->fresh()->isActive());

        $sprint2 = $this->project->sprints()->create([
            'name' => 'Sprint 2',
            'start_date' => '2027-02-01',
            'end_date' => '2027-02-14',
            'status' => SprintStatus::Planned,
        ]);

        $this->expectException(ValidationException::class);
        $service->startSprint($sprint2, 30, null);
    }
}
