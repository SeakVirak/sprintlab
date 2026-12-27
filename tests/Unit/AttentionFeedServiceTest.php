<?php

namespace Tests\Unit;

use App\Enums\BugSeverity;
use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\BacklogItem;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use App\Services\AttentionFeedService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttentionFeedServiceTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $pm;

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $this->dev = User::query()->where('email', 'dev@sprintlab.test')->firstOrFail();

        $this->project = Project::factory()
            ->standard()
            ->withMember($this->pm)
            ->withMember($this->dev)
            ->create(['created_by' => $this->pm->id]);
    }

    /** Feed is empty when there are no warnings. */
    public function test_feed_is_empty_when_no_warnings(): void
    {
        $service = new AttentionFeedService;

        $this->assertCount(0, $service->feedForProject($this->project));
    }

    /** Blocked card over 3 working days produces a blocked warning. */
    public function test_blocked_card_over_three_working_days_produces_warning(): void
    {
        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Blocked story',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::InProgress->value,
            'assignee_id' => $this->dev->id,
            'order' => 0,
            'created_by' => $this->pm->id,
            'blocked_reason' => 'Waiting on API',
            'blocked_by' => $this->dev->id,
            'blocked_at' => now()->subDays(10), // always more than 3 working days
        ]);

        $service = new AttentionFeedService;

        $warnings = $service->feedForProject($this->project);

        $this->assertCount(1, $warnings);
        $this->assertSame('blocked', $warnings->first()['type']);
        $this->assertSame('high', $warnings->first()['severity']);
    }

    /** Blocked card within 3 working days produces no warning. */
    public function test_blocked_card_within_three_working_days_produces_no_warning(): void
    {
        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-2',
            'type' => ItemType::Story->value,
            'title' => 'Recently blocked story',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 1,
            'created_by' => $this->pm->id,
            'blocked_reason' => 'Quick block',
            'blocked_by' => $this->pm->id,
            'blocked_at' => now()->subDay(), // at most 1 working day
        ]);

        $service = new AttentionFeedService;

        $this->assertCount(0, $service->feedForProject($this->project));
    }

    /** Column over its WIP limit produces a wip_exceeded warning. */
    public function test_wip_limit_exceeded_produces_warning(): void
    {
        $this->project->update(['wip_limits' => ['todo' => 1]]);

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'To do item one',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-2',
            'type' => ItemType::Task->value,
            'title' => 'To do item two',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 1,
            'created_by' => $this->pm->id,
        ]);

        $service = new AttentionFeedService;

        $warnings = $service->feedForProject($this->project);

        $this->assertCount(1, $warnings);
        $this->assertSame('wip_exceeded', $warnings->first()['type']);
        $this->assertSame('medium', $warnings->first()['severity']);
    }

    /** Open S1 bug produces an open_s1_bug warning. */
    public function test_open_s1_bug_produces_warning(): void
    {
        BugReport::query()->create([
            'project_id' => $this->project->id,
            'title' => 'Login crashes on production',
            'severity' => BugSeverity::S1,
            'where_found' => 'production',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
            'reporter_id' => $this->pm->id,
        ]);

        $service = new AttentionFeedService;

        $warnings = $service->feedForProject($this->project);

        $this->assertCount(1, $warnings);
        $this->assertSame('open_s1_bug', $warnings->first()['type']);
        $this->assertSame('critical', $warnings->first()['severity']);
    }

    /** All three warning types can appear together. */
    public function test_feed_combines_all_warning_types(): void
    {
        $this->project->update(['wip_limits' => ['todo' => 1]]);

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Blocked story',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
            'blocked_reason' => 'Blocked',
            'blocked_by' => $this->pm->id,
            'blocked_at' => now()->subDays(10),
        ]);

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-2',
            'type' => ItemType::Task->value,
            'title' => 'To do item two',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 1,
            'created_by' => $this->pm->id,
        ]);

        BugReport::query()->create([
            'project_id' => $this->project->id,
            'title' => 'S1 bug',
            'severity' => BugSeverity::S1,
            'where_found' => 'production',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
            'reporter_id' => $this->pm->id,
        ]);

        $service = new AttentionFeedService;

        $warnings = $service->feedForProject($this->project);

        $this->assertCount(3, $warnings);
        $this->assertSame('blocked', $warnings->get(0)['type']);
        $this->assertSame('wip_exceeded', $warnings->get(1)['type']);
        $this->assertSame('open_s1_bug', $warnings->get(2)['type']);
    }
}
