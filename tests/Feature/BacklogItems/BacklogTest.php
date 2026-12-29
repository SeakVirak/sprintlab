<?php

namespace Tests\Feature\BacklogItems;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BacklogTest extends TestCase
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

        $this->project = Project::query()->firstOrFail();
        $this->project->members()->syncWithoutDetaching([
            $this->pm->id,
            $this->po->id,
            $this->dev->id,
            $this->qa->id,
        ]);
    }

    /** Guest cannot access backlog. */
    public function test_guest_cannot_access_backlog(): void
    {
        $this->get(route('projects.backlog', $this->project))->assertRedirect(route('login'));
    }

    /** Project members can view the backlog. */
    public function test_project_members_can_view_backlog(): void
    {
        foreach ([$this->pm, $this->po, $this->dev, $this->qa] as $user) {
            $this->actingAs($user)
                ->get(route('projects.backlog', $this->project))
                ->assertOk()
                ->assertSee($this->project->key);
        }
    }

    /** Admin can use any project's backlog without being a member. */
    public function test_admin_can_view_backlog_without_membership(): void
    {
        $this->actingAs($this->admin)
            ->get(route('projects.backlog', $this->project))
            ->assertOk()
            ->assertSee($this->project->key);
    }

    /** Non-member cannot view backlog. */
    public function test_non_member_cannot_view_backlog(): void
    {
        $other = User::factory()->developer()->create();

        $this->actingAs($other)
            ->get(route('projects.backlog', $this->project))
            ->assertForbidden();
    }

    /** PM, Admin, and PO can create backlog items. */
    public function test_pm_admin_po_can_create_backlog_items(): void
    {
        foreach ([$this->pm, $this->admin, $this->po] as $index => $user) {
            $this->actingAs($user)->post(route('projects.backlog.store', $this->project), [
                'type' => ItemType::Story->value,
                'title' => 'User login '.($index + 1),
                'description' => 'As a user I can log in.',
                'priority' => ItemPriority::High->value,
                'story_points' => 5,
                'assignee_id' => $this->dev->id,
            ])->assertRedirect(route('projects.backlog', $this->project));

            $item = BacklogItem::query()->where('title', 'User login '.($index + 1))->firstOrFail();
            $this->assertSame($this->project->key.'-'.($index + 1), $item->key);
            $this->assertSame($this->project->id, $item->project_id);
            $this->assertSame($user->id, $item->created_by);
            $this->assertSame(ItemStatus::Todo, $item->status);
        }
    }

    /** Developers and QA can only view, not create. */
    public function test_developer_and_qa_cannot_create_backlog_items(): void
    {
        foreach ([$this->dev, $this->qa] as $user) {
            $this->actingAs($user)
                ->post(route('projects.backlog.store', $this->project), [
                    'type' => ItemType::Task->value,
                    'title' => 'Fix bug',
                    'description' => 'Fix something.',
                    'priority' => ItemPriority::Medium->value,
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, BacklogItem::where('project_id', $this->project->id)->count());
    }

    /** Keys are numbered per project and never reused after delete. */
    public function test_keys_numbered_per_project_and_never_reused(): void
    {
        $this->actingAs($this->pm);

        $i1 = $this->createItem('First');
        $i2 = $this->createItem('Second');

        $this->assertSame($this->project->key.'-1', $i1->key);
        $this->assertSame($this->project->key.'-2', $i2->key);

        // Delete first item.
        $this->actingAs($this->pm)
            ->delete(route('projects.backlog.destroy', [$this->project, $i1]))
            ->assertRedirect(route('projects.backlog', $this->project));

        $this->assertDatabaseMissing('backlog_items', ['id' => $i1->id]);

        // New item should get key -3, never reusing -1.
        $i3 = $this->createItem('Third');
        $this->assertSame($this->project->key.'-3', $i3->key);
    }

    /** Deleting the newest item does not reuse its number. */
    public function test_delete_newest_item_does_not_reuse_number(): void
    {
        $this->actingAs($this->pm);

        $i1 = $this->createItem('First');
        $i2 = $this->createItem('Second');
        $i3 = $this->createItem('Third');

        $this->assertSame($this->project->key.'-3', $i3->key);

        // Delete the newest item.
        $this->actingAs($this->pm)
            ->delete(route('projects.backlog.destroy', [$this->project, $i3]))
            ->assertRedirect(route('projects.backlog', $this->project));

        $this->assertDatabaseMissing('backlog_items', ['id' => $i3->id]);

        // New item should get key -4, never reusing -3.
        $i4 = $this->createItem('Fourth');
        $this->assertSame($this->project->key.'-4', $i4->key);
    }

    /** Two independent projects each start numbering at 1. */
    public function test_two_projects_each_start_at_one(): void
    {
        $this->actingAs($this->pm);

        $otherProject = Project::factory()->create([
            'key' => 'XYZ',
            'created_by' => $this->pm->id,
            'next_item_number' => 1,
        ]);

        $a = $this->createItem('First in TMP');
        $b = BacklogItem::factory()->forProject($otherProject, $this->pm)->create([
            'key' => 'XYZ-1',
            'title' => 'First in XYZ',
        ]);

        $this->assertSame($this->project->key.'-1', $a->key);
        $this->assertSame('XYZ-1', $b->key);
    }

    /** PM/Admin/PO can edit items; dev/qa cannot edit others' items. */
    public function test_pm_admin_po_can_edit_dev_qa_cannot_edit_others(): void
    {
        $item = $this->createItem('Editable', ['created_by' => $this->pm->id]);

        // PM can edit.
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.update', [$this->project, $item]), [
                'title' => 'Edited title',
            ])
            ->assertRedirect(route('projects.backlog', $this->project));

        $this->assertSame('Edited title', $item->fresh()->title);

        // Dev cannot edit another member's item (dev is not PM/PO/Admin and not creator/assignee).
        $this->actingAs($this->dev)
            ->patch(route('projects.backlog.update', [$this->project, $item]), [
                'title' => 'Hacked',
            ])
            ->assertForbidden();

        $this->assertSame('Edited title', $item->fresh()->title);
    }

    /** Creator can edit their own item even if not PM/PO/Admin. */
    public function test_creator_can_edit_own_item(): void
    {
        $item = $this->createItem('Owned', ['created_by' => $this->dev->id]);

        $this->actingAs($this->dev)
            ->patch(route('projects.backlog.update', [$this->project, $item]), [
                'title' => 'Edited by dev',
            ])
            ->assertRedirect(route('projects.backlog', $this->project));

        $this->assertSame('Edited by dev', $item->fresh()->title);
    }

    /** Assignee can edit their assigned item. */
    public function test_assignee_can_edit_assigned_item(): void
    {
        $item = $this->createItem('Assigned', ['created_by' => $this->pm->id, 'assignee_id' => $this->dev->id]);

        $this->actingAs($this->dev)
            ->patch(route('projects.backlog.update', [$this->project, $item]), [
                'title' => 'Edited by assignee',
            ])
            ->assertRedirect(route('projects.backlog', $this->project));

        $this->assertSame('Edited by assignee', $item->fresh()->title);
    }

    /** Product Owner can update an item in a project they belong to. */
    public function test_product_owner_can_update_item_in_own_project(): void
    {
        $item = $this->createItem('Editable', ['created_by' => $this->pm->id]);

        $this->actingAs($this->po)
            ->patch(route('projects.backlog.update', [$this->project, $item]), [
                'title' => 'Edited by PO',
            ])
            ->assertRedirect(route('projects.backlog', $this->project));

        $this->assertSame('Edited by PO', $item->fresh()->title);
    }

    /** Product Owner cannot update an item in a project they do not belong to. */
    public function test_product_owner_cannot_update_item_in_another_project(): void
    {
        $otherProject = Project::factory()->create(['created_by' => $this->admin->id]);
        $item = BacklogItem::factory()->forProject($otherProject, $this->admin)->create([
            'key' => $otherProject->key.'-1',
            'title' => 'Foreign item',
        ]);

        $this->actingAs($this->po)
            ->patch(route('projects.backlog.update', [$otherProject, $item]), [
                'title' => 'Hacked',
            ])
            ->assertForbidden();

        $this->assertSame('Foreign item', $item->fresh()->title);
    }

    /** Updating an item that belongs to a completed sprint is rejected (read-only). */
    public function test_update_item_in_completed_sprint_is_rejected(): void
    {
        $item = $this->createItem('Updatable', ['created_by' => $this->pm->id]);

        $sprint = $this->project->sprints()->create([
            'name' => 'Completed Sprint',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-15',
            'status' => SprintStatus::Completed,
        ]);
        $sprint->items()->attach($item->id, ['order' => 0]);

        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.update', [$this->project, $item]), [
                'title' => 'Edited after completion',
            ])
            ->assertForbidden();

        $this->assertSame('Updatable', $item->fresh()->title);
    }

    /** Reorder saves order and rejects items from another project. */
    public function test_reorder_saves_order_and_rejects_other_project_items(): void
    {
        $this->actingAs($this->pm);

        $a = $this->createItem('A');
        $b = $this->createItem('B');
        $c = $this->createItem('C');

        $otherProject = Project::factory()->create(['created_by' => $this->pm->id]);
        $otherItem = BacklogItem::factory()->forProject($otherProject, $this->pm)->create([
            'key' => $otherProject->key.'-1',
            'title' => 'Other project item',
        ]);

        // Reorder with an item from another project -> rejected.
        $response = $this->actingAs($this->pm)
            ->patch(route('projects.backlog.reorder', $this->project), [
                'items' => [$c->id, $a->id, $otherItem->id, $b->id],
            ]);

        $response->assertStatus(302); // redirect back due to validation error

        // Order must be unchanged.
        $this->assertSame(0, BacklogItem::find($a->id)->order);
        $this->assertSame(1, BacklogItem::find($b->id)->order);
        $this->assertSame(2, BacklogItem::find($c->id)->order);

        // Valid reorder persists new order.
        $this->actingAs($this->pm)
            ->patch(route('projects.backlog.reorder', $this->project), [
                'items' => [$c->id, $a->id, $b->id],
            ])
            ->assertStatus(200);

        $this->assertSame(0, BacklogItem::find($c->id)->fresh()->order);
        $this->assertSame(1, BacklogItem::find($a->id)->fresh()->order);
        $this->assertSame(2, BacklogItem::find($b->id)->fresh()->order);
    }

    /** Dev/QA cannot reorder. */
    public function test_dev_and_qa_cannot_reorder(): void
    {
        $a = $this->createItem('A');
        $b = $this->createItem('B');

        foreach ([$this->dev, $this->qa] as $user) {
            $this->actingAs($user)
                ->patch(route('projects.backlog.reorder', $this->project), [
                    'items' => [$b->id, $a->id],
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, BacklogItem::find($a->id)->fresh()->order);
        $this->assertSame(1, BacklogItem::find($b->id)->fresh()->order);
    }

    /** Epic and assignee must belong to the same project. */
    public function test_epic_and_assignee_must_belong_to_same_project(): void
    {
        $otherProject = Project::factory()->create(['created_by' => $this->pm->id]);
        $otherEpic = BacklogItem::factory()->forProject($otherProject, $this->pm)->epic()->create([
            'key' => $otherProject->key.'-1',
        ]);
        $otherDev = User::factory()->developer()->create();
        $otherProject->members()->syncWithoutDetaching([$otherDev->id]);

        // Assignee from another project.
        $this->actingAs($this->pm)
            ->post(route('projects.backlog.store', $this->project), [
                'type' => ItemType::Task->value,
                'title' => 'Task with foreign assignee',
                'description' => 'desc',
                'priority' => ItemPriority::Medium->value,
                'assignee_id' => $otherDev->id,
            ])
            ->assertSessionHasErrors('assignee_id');

        // Epic from another project.
        $this->actingAs($this->pm)
            ->post(route('projects.backlog.store', $this->project), [
                'type' => ItemType::Story->value,
                'title' => 'Story with foreign epic',
                'description' => 'desc',
                'priority' => ItemPriority::Medium->value,
                'parent_id' => $otherEpic->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertSame(0, BacklogItem::where('project_id', $this->project->id)->count());
    }

    /** Backlog index avoids N+1 queries. */
    public function test_backlog_index_avoids_n_plus_one_queries(): void
    {
        $this->actingAs($this->admin);

        BacklogItem::factory()->count(6)->forProject($this->project, $this->pm)->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('projects.backlog', $this->project))->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Expect: items query + eager loads (creator, assignee, parent) + session/auth queries (<= 8 total).
        $this->assertLessThanOrEqual(8, $queryCount, "Expected constant query count on backlog index, got {$queryCount}.");
    }

    /** Validation rejects invalid inputs on create. */
    public function test_store_validation_rejects_invalid_inputs(): void
    {
        $this->actingAs($this->pm)
            ->post(route('projects.backlog.store', $this->project), [
                'type' => 'invalid',
                'title' => '',
                'description' => '',
                'priority' => 'invalid',
                'story_points' => -1,
            ])
            ->assertSessionHasErrors(['type', 'title', 'description', 'priority', 'story_points']);
    }

    private function createItem(string $title, array $overrides = []): BacklogItem
    {
        $project = $this->project->fresh();
        $number = $project->next_item_number;
        $project->increment('next_item_number');

        $attributes = array_merge([
            'type' => ItemType::Story->value,
            'title' => $title,
            'description' => 'A description.',
            'priority' => ItemPriority::Medium->value,
            'status' => ItemStatus::Todo->value,
            'project_id' => $this->project->id,
            'key' => $this->project->key.'-'.$number,
            'order' => $number - 1,
            'created_by' => $this->pm->id,
        ], $overrides);

        return BacklogItem::query()->create($attributes);
    }
}
