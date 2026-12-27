<?php

namespace Tests\Unit;

use App\Enums\BugSeverity;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Notifications\BugS1Notification;
use App\Notifications\BugS2Notification;
use App\Services\BugReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BugReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $pm;

    private User $po;

    private User $dev;

    private User $qa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $this->po = User::query()->where('email', 'po@sprintlab.test')->firstOrFail();
        $this->dev = User::query()->where('email', 'dev@sprintlab.test')->firstOrFail();
        $this->qa = User::query()->where('email', 'qa@sprintlab.test')->firstOrFail();

        $this->project = Project::factory()
            ->standard()
            ->withMember($this->pm)
            ->withMember($this->po)
            ->withMember($this->dev)
            ->create(['created_by' => $this->pm->id]);
    }

    /** S1 bug creates a backlog item attached to the active sprint and notifies PM, PO and developer. */
    public function test_s1_bug_goes_to_active_sprint_and_notifies(): void
    {
        Notification::fake();

        $service = new BugReportService;

        $relatedItem = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Related story',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'assignee_id' => $this->dev->id,
            'created_by' => $this->pm->id,
        ]);

        $this->project->increment('next_item_number');

        $sprint = $this->project->sprints()->create([
            'name' => 'Active Sprint',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Active,
        ]);

        $bug = $service->report($this->project, [
            'title' => 'S1 bug',
            'severity' => BugSeverity::S1,
            'where_found' => 'staging',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
            'related_item_id' => $relatedItem->id,
        ], $this->pm);

        $this->assertInstanceOf(BugReport::class, $bug);
        $this->assertSame(BugSeverity::S1, $bug->severity);

        $item = BacklogItem::query()->where('project_id', $this->project->id)->where('type', ItemType::Bug)->first();
        $this->assertNotNull($item);
        $this->assertTrue($sprint->fresh()->items->contains($item->id));

        Notification::assertSentTo($this->pm, BugS1Notification::class);
        Notification::assertSentTo($this->po, BugS1Notification::class);
        Notification::assertSentTo($this->dev, BugS1Notification::class);
    }

    /** S1 bug is rejected when there is no active sprint. */
    public function test_s1_bug_requires_active_sprint(): void
    {
        $this->expectException(ValidationException::class);

        $service = new BugReportService;

        $service->report($this->project, [
            'title' => 'S1 bug',
            'severity' => BugSeverity::S1,
            'where_found' => 'staging',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
        ], $this->pm);
    }

    /** S2 bug notifies PM and PO and creates no backlog item. */
    public function test_s2_bug_flags_pm_and_po(): void
    {
        Notification::fake();

        $service = new BugReportService;

        $bug = $service->report($this->project, [
            'title' => 'S2 bug',
            'severity' => BugSeverity::S2,
            'where_found' => 'user_testing',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
        ], $this->qa);

        $this->assertInstanceOf(BugReport::class, $bug);

        Notification::assertSentTo($this->pm, BugS2Notification::class);
        Notification::assertSentTo($this->po, BugS2Notification::class);
        Notification::assertNotSentTo($this->dev, BugS2Notification::class);

        $this->assertDatabaseMissing('backlog_items', ['project_id' => $this->project->id, 'type' => ItemType::Bug->value]);
    }

    /** S3 bug goes to the top of the backlog labeled "Needs triage". */
    public function test_s3_bug_goes_to_backlog_top(): void
    {
        Notification::fake();

        $service = new BugReportService;

        $existing = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Existing item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 5,
            'created_by' => $this->pm->id,
        ]);

        $this->project->increment('next_item_number');

        $bug = $service->report($this->project, [
            'title' => 'S3 bug',
            'severity' => BugSeverity::S3,
            'where_found' => 'production',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
        ], $this->dev);

        $item = BacklogItem::query()->where('project_id', $this->project->id)->where('type', ItemType::Bug)->first();
        $this->assertNotNull($item);
        $this->assertStringStartsWith('[Needs triage] ', $item->title);
        $this->assertLessThan($existing->order, $item->order);
        $this->assertSame('low', $item->priority->value);

        Notification::assertNothingSent();
    }

    /** S4 bug goes to the top of the backlog labeled "Needs triage". */
    public function test_s4_bug_goes_to_backlog_top(): void
    {
        Notification::fake();

        $service = new BugReportService;

        $service->report($this->project, [
            'title' => 'S4 bug',
            'severity' => BugSeverity::S4,
            'where_found' => 'production',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
        ], $this->dev);

        $item = BacklogItem::query()->where('project_id', $this->project->id)->where('type', ItemType::Bug)->first();
        $this->assertNotNull($item);
        $this->assertStringStartsWith('[Needs triage] ', $item->title);

        Notification::assertNothingSent();
    }
}
