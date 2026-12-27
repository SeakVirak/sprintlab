<?php

namespace Tests\Feature\BugReports;

use App\Enums\BugSeverity;
use App\Enums\ItemPriority;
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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BugReportTest extends TestCase
{
    use RefreshDatabase;

    private User $pm;

    private User $admin;

    private User $po;

    private User $dev;

    private User $qa;

    private Project $project;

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
            ->withMember($this->po)
            ->withMember($this->dev)
            ->withMember($this->qa)
            ->create(['created_by' => $this->pm->id]);
    }

    /** Member can view the bug report form. */
    public function test_member_can_view_bug_report_form(): void
    {
        foreach ([$this->pm, $this->po, $this->dev, $this->qa] as $user) {
            $this->actingAs($user)
                ->get(route('projects.bug_reports.create', $this->project))
                ->assertOk()
                ->assertSee('Report a bug')
                ->assertSee('S1 – Critical');
        }
    }

    /** Non-member cannot file a bug report. */
    public function test_non_member_cannot_file_bug_report(): void
    {
        $other = User::factory()->developer()->create();

        $this->actingAs($other)
            ->get(route('projects.bug_reports.create', $this->project))
            ->assertForbidden();

        $this->actingAs($other)
            ->post(route('projects.bug_reports.store', $this->project), $this->validBugReport())
            ->assertForbidden();
    }

    /** Admin can file a bug report on any project (no PM/PO members to notify). */
    public function test_admin_can_file_bug_report_on_any_project(): void
    {
        Notification::fake();

        $otherProject = Project::factory()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->post(route('projects.bug_reports.store', $otherProject), $this->validBugReport('s2'))
            ->assertRedirect();

        $this->assertDatabaseHas('bug_reports', [
            'project_id' => $otherProject->id,
            'severity' => BugSeverity::S2,
            'title' => 'Login fails on staging',
        ]);

        // No crash, no notifications (admin is not a PM/PO member of that project).
        Notification::assertNothingSent();
    }

    /** S1 bug is added to the active sprint and notifies PM, PO and the related item's developer. */
    public function test_s1_bug_goes_to_active_sprint_and_notifies(): void
    {
        Notification::fake();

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

        $this->actingAs($this->pm)
            ->post(route('projects.bug_reports.store', $this->project), array_merge($this->validBugReport('s1'), [
                'related_item_id' => $relatedItem->id,
            ]))
            ->assertRedirect(route('projects.bug_reports.show', [$this->project, BugReport::first()]));

        $bug = BugReport::first();
        $this->assertSame(BugSeverity::S1, $bug->severity);
        $this->assertSame($this->project->id, $bug->project_id);
        $this->assertSame($relatedItem->id, $bug->related_item_id);

        // A backlog item was created and attached to the active sprint.
        $item = BacklogItem::query()->where('project_id', $this->project->id)->where('type', ItemType::Bug)->first();
        $this->assertNotNull($item);
        $this->assertTrue($sprint->fresh()->items->contains($item->id));

        // PM, PO and the related item's developer were notified.
        Notification::assertSentTo($this->pm, BugS1Notification::class);
        Notification::assertSentTo($this->po, BugS1Notification::class);
        Notification::assertSentTo($this->dev, BugS1Notification::class);
        Notification::assertNotSentTo($this->qa, BugS1Notification::class);
    }

    /** S1 bug is rejected when there is no active sprint. */
    public function test_s1_bug_requires_active_sprint(): void
    {
        Notification::fake();

        $this->actingAs($this->pm)
            ->post(route('projects.bug_reports.store', $this->project), $this->validBugReport('s1'))
            ->assertSessionHasErrors('severity');

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('bug_reports', ['severity' => BugSeverity::S1->value]);
    }

    /** S2 bug flags PM and PO and creates no backlog item. */
    public function test_s2_bug_flags_pm_and_po(): void
    {
        Notification::fake();

        $this->actingAs($this->qa)
            ->post(route('projects.bug_reports.store', $this->project), $this->validBugReport('s2'))
            ->assertRedirect();

        Notification::assertSentTo($this->pm, BugS2Notification::class);
        Notification::assertSentTo($this->po, BugS2Notification::class);
        Notification::assertNotSentTo($this->dev, BugS2Notification::class);
        Notification::assertNotSentTo($this->qa, BugS2Notification::class);

        // No backlog item is created for S2.
        $this->assertDatabaseMissing('backlog_items', ['project_id' => $this->project->id, 'type' => ItemType::Bug->value]);
    }

    /** S3 bug goes to the top of the backlog labeled "Needs triage". */
    public function test_s3_bug_goes_to_backlog_top_labeled_needs_triage(): void
    {
        Notification::fake();

        $existing = BacklogItem::query()->create([
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-1',
            'type' => ItemType::Story->value,
            'title' => 'Existing item',
            'description' => 'desc',
            'priority' => 'medium',
            'status' => ItemStatus::Todo->value,
            'order' => 0,
            'created_by' => $this->pm->id,
        ]);

        $this->project->increment('next_item_number');

        $this->actingAs($this->dev)
            ->post(route('projects.bug_reports.store', $this->project), $this->validBugReport('s3'))
            ->assertRedirect();

        $item = BacklogItem::query()->where('project_id', $this->project->id)->where('type', ItemType::Bug)->first();
        $this->assertNotNull($item);
        $this->assertStringStartsWith('[Needs triage] ', $item->title);
        $this->assertLessThan($existing->order, $item->order);
        $this->assertSame(ItemPriority::Low->value, $item->priority->value);

        Notification::assertNothingSent();
    }

    /** S4 bug goes to the top of the backlog labeled "Needs triage". */
    public function test_s4_bug_goes_to_backlog_top_labeled_needs_triage(): void
    {
        Notification::fake();

        $this->actingAs($this->dev)
            ->post(route('projects.bug_reports.store', $this->project), $this->validBugReport('s4'))
            ->assertRedirect();

        $item = BacklogItem::query()->where('project_id', $this->project->id)->where('type', ItemType::Bug)->first();
        $this->assertNotNull($item);
        $this->assertStringStartsWith('[Needs triage] ', $item->title);
        Notification::assertNothingSent();
    }

    /** Validation rejects invalid inputs. */
    public function test_store_validation_rejects_invalid_inputs(): void
    {
        $this->actingAs($this->pm)
            ->post(route('projects.bug_reports.store', $this->project), [
                'title' => '',
                'severity' => 'invalid',
                'where_found' => 'invalid',
                'steps' => '',
                'expected_result' => '',
                'actual_result' => '',
            ])
            ->assertSessionHasErrors(['title', 'severity', 'where_found', 'steps', 'expected_result', 'actual_result']);
    }

    /** Related item must belong to the project. */
    public function test_related_item_must_belong_to_project(): void
    {
        $otherProject = Project::factory()->create(['created_by' => $this->admin->id]);
        $otherItem = BacklogItem::factory()->forProject($otherProject, $this->admin)->create();

        $this->actingAs($this->pm)
            ->post(route('projects.bug_reports.store', $this->project), array_merge($this->validBugReport('s1'), [
                'related_item_id' => $otherItem->id,
            ]))
            ->assertSessionHasErrors('related_item_id');
    }

    private function validBugReport(string $severity = 's1'): array
    {
        return [
            'title' => 'Login fails on staging',
            'severity' => $severity,
            'where_found' => 'staging',
            'steps' => 'Go to login page, enter credentials, submit.',
            'expected_result' => 'User is signed in.',
            'actual_result' => 'Error page is shown.',
        ];
    }
}
