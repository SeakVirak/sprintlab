<?php

namespace Tests\Feature\AttentionFeed;

use App\Enums\BugSeverity;
use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\BacklogItem;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttentionFeedTest extends TestCase
{
    use RefreshDatabase;

    private User $pm;

    private User $admin;

    private User $dev;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $this->admin = User::query()->where('email', 'admin@sprintlab.test')->firstOrFail();
        $this->dev = User::query()->where('email', 'dev@sprintlab.test')->firstOrFail();

        $this->project = Project::factory()
            ->standard()
            ->withMember($this->pm)
            ->withMember($this->dev)
            ->create(['created_by' => $this->pm->id]);
    }

    /** PM can view the attention feed. */
    public function test_pm_can_view_attention_feed(): void
    {
        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertSee('Attention feed');
    }

    /** Admin can view the attention feed without membership. */
    public function test_admin_can_view_attention_feed_without_membership(): void
    {
        $this->actingAs($this->admin)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk();
    }

    /** Non-member cannot view the attention feed. */
    public function test_non_member_cannot_view_attention_feed(): void
    {
        $other = User::factory()->developer()->create();

        $this->actingAs($other)
            ->get(route('projects.attention_feed', $this->project))
            ->assertForbidden();
    }

    /** Blocked card over 3 working days appears in the feed. */
    public function test_blocked_card_over_three_working_days_appears(): void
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

        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertSee('Card blocked for over 3 working days')
            ->assertSee('Blocked story');
    }

    /** Blocked card within 3 working days does not appear. */
    public function test_blocked_card_within_three_working_days_does_not_appear(): void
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

        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertDontSee('Card blocked for over 3 working days');
    }

    /** Column over its WIP limit appears in the feed. */
    public function test_wip_limit_exceeded_appears(): void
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

        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertSee('WIP limit exceeded: To do');
    }

    /** Column within its WIP limit does not appear. */
    public function test_wip_limit_within_limit_does_not_appear(): void
    {
        $this->project->update(['wip_limits' => ['todo' => 5]]);

        BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'To do item',
            'description' => 'desc',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertDontSee('WIP limit exceeded');
    }

    /** Open S1 bug appears in the feed. */
    public function test_open_s1_bug_appears(): void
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

        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertSee('Open S1 bug')
            ->assertSee('Login crashes on production');
    }

    /** S2/S3/S4 bugs do not appear in the feed. */
    public function test_non_s1_bugs_do_not_appear(): void
    {
        BugReport::query()->create([
            'project_id' => $this->project->id,
            'title' => 'Minor typo',
            'severity' => BugSeverity::S3,
            'where_found' => 'staging',
            'steps' => 'steps',
            'expected_result' => 'expected',
            'actual_result' => 'actual',
            'reporter_id' => $this->pm->id,
        ]);

        $this->actingAs($this->pm)
            ->get(route('projects.attention_feed', $this->project))
            ->assertOk()
            ->assertDontSee('Open S1 bug');
    }
}
