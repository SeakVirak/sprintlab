<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_project_routes(): void
    {
        $project = Project::factory()->create();

        $this->get(route('projects.index'))->assertRedirect(route('login'));
        $this->get(route('projects.create'))->assertRedirect(route('login'));
        $this->get(route('projects.show', $project))->assertRedirect(route('login'));
        $this->get(route('projects.sprints', $project))->assertRedirect(route('login'));
    }

    public function test_pm_can_create_project_with_server_suggested_profile_and_draft_status(): void
    {
        $pm = User::factory()->pm()->create();

        $response = $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'tmp',
            'name' => 'Student Portal',
            'objective' => 'Track team deliverables.',
            'team_size' => 2,
            'duration_weeks' => 4,
            'has_external_customer' => '0',
            'has_contract' => '0',
            'criticality' => ProjectCriticality::Low->value,
            // Tampered fields that must be ignored server-side:
            'suggested_profile' => ProjectProfile::Formal->value,
            'status' => ProjectStatus::Active->value,
        ]);

        $project = Project::query()->where('key', 'TMP')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame(ProjectProfile::Lite, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Lite, $project->profile);
        $this->assertSame(ProjectStatus::Draft, $project->status);
        $this->assertSame($pm->id, $project->created_by);
        $this->assertTrue($project->hasMember($pm));
    }

    public function test_admin_can_create_project(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'key' => 'ADM',
            'name' => 'Admin Governance',
            'objective' => 'Manage external client work.',
            'team_size' => 3,
            'duration_weeks' => 4,
            'has_external_customer' => '1',
            'has_contract' => '0',
            'criticality' => ProjectCriticality::Low->value,
        ]);

        $project = Project::query()->where('key', 'ADM')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame(ProjectProfile::Formal, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Formal, $project->profile);
        $this->assertSame(ProjectStatus::Draft, $project->status);
    }

    public function test_non_pm_non_admin_roles_cannot_create_projects(): void
    {
        $users = [
            User::factory()->productOwner()->create(),
            User::factory()->developer()->create(),
            User::factory()->qa()->create(),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->get(route('projects.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('projects.store'), [
                    'key' => 'NOPE',
                    'name' => 'Unauthorized',
                    'objective' => 'Should fail.',
                    'team_size' => 2,
                    'duration_weeks' => 3,
                    'has_external_customer' => '0',
                    'has_contract' => '0',
                    'criticality' => ProjectCriticality::Low->value,
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_pm_can_override_profile_at_creation_and_afterward(): void
    {
        $pm = User::factory()->pm()->create();

        $this->actingAs($pm)->post(route('projects.store'), [
            'key' => 'OVR',
            'name' => 'Override Demo',
            'objective' => 'Start Lite but override to Standard.',
            'team_size' => 2,
            'duration_weeks' => 4,
            'has_external_customer' => '0',
            'has_contract' => '0',
            'criticality' => ProjectCriticality::Low->value,
            'profile' => ProjectProfile::Standard->value,
        ]);

        $project = Project::query()->where('key', 'OVR')->firstOrFail();
        $this->assertSame(ProjectProfile::Lite, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Standard, $project->profile);
        $this->assertTrue($project->hasOverriddenProfile());

        $this->actingAs($pm)
            ->patch(route('projects.profile.update', $project), [
                'profile' => ProjectProfile::Formal->value,
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectProfile::Lite, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Formal, $project->profile);
    }

    public function test_pm_can_activate_draft_project_while_developer_and_qa_cannot(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $qa = User::factory()->qa()->create();

        $project = Project::factory()
            ->draft()
            ->withMember($pm)
            ->withMember($dev)
            ->withMember($qa)
            ->create(['created_by' => $pm->id]);

        $this->actingAs($dev)->post(route('projects.activate', $project))->assertForbidden();
        $this->actingAs($qa)->post(route('projects.activate', $project))->assertForbidden();
        $this->assertTrue($project->fresh()->isDraft());

        $this->actingAs($pm)
            ->post(route('projects.activate', $project))
            ->assertRedirect(route('projects.show', $project));

        $this->assertTrue($project->fresh()->isActive());
    }

    public function test_developer_and_qa_only_see_projects_they_belong_to(): void
    {
        $dev = User::factory()->developer()->create();
        $qa = User::factory()->qa()->create();

        $memberProject = Project::factory()
            ->withMember($dev)
            ->withMember($qa)
            ->create(['key' => 'MEM', 'name' => 'Assigned Project']);

        $otherProject = Project::factory()->create(['key' => 'HID', 'name' => 'Hidden Project']);

        foreach ([$dev, $qa] as $user) {
            $this->actingAs($user)
                ->get(route('projects.index'))
                ->assertOk()
                ->assertSee('Assigned Project')
                ->assertDontSee('Hidden Project');

            $this->actingAs($user)
                ->get(route('projects.show', $memberProject))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('projects.show', $otherProject))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('projects.edit', $otherProject))
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('projects.update', $otherProject), [
                    'name' => 'Tampered',
                    'objective' => 'Should be forbidden.',
                    'team_size' => 2,
                    'duration_weeks' => 4,
                    'has_external_customer' => '0',
                    'has_contract' => '0',
                    'criticality' => ProjectCriticality::Low->value,
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('projects.profile.update', $otherProject), [
                    'profile' => ProjectProfile::Lite->value,
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('projects.activate', $otherProject))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('projects.sprints', $otherProject))
                ->assertForbidden();
        }
    }

    public function test_new_project_button_is_visible_only_for_pm_and_admin(): void
    {
        foreach ([User::factory()->pm()->create(), User::factory()->admin()->create()] as $manager) {
            $this->actingAs($manager)
                ->get(route('projects.index'))
                ->assertOk()
                ->assertSee(route('projects.create'))
                ->assertSee('New project');
        }

        foreach ([
            User::factory()->productOwner()->create(),
            User::factory()->developer()->create(),
            User::factory()->qa()->create(),
        ] as $member) {
            $this->actingAs($member)
                ->get(route('projects.index'))
                ->assertOk()
                ->assertDontSee(route('projects.create'))
                ->assertDontSee('New project');
        }
    }

    public function test_top_navigation_shows_dashboard_and_projects_links(): void
    {
        $user = User::factory()->developer()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dashboard'))
            ->assertSee('Dashboard')
            ->assertSee(route('projects.index'))
            ->assertSee('Projects');
    }

    public function test_admin_sees_all_projects(): void
    {
        $admin = User::factory()->admin()->create();
        Project::factory()->create(['name' => 'Alpha Project']);
        Project::factory()->create(['name' => 'Beta Project']);

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Alpha Project')
            ->assertSee('Beta Project');
    }

    public function test_pm_sees_projects_they_created_or_belong_to_only(): void
    {
        $pm = User::factory()->pm()->create();
        $otherPm = User::factory()->pm()->create();

        Project::factory()->create(['created_by' => $pm->id, 'name' => 'Owned Project']);
        Project::factory()->withMember($pm)->create(['created_by' => $otherPm->id, 'name' => 'Joined Project']);
        $unrelated = Project::factory()->create(['created_by' => $otherPm->id, 'name' => 'Unrelated Project']);

        $this->actingAs($pm)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Owned Project')
            ->assertSee('Joined Project')
            ->assertDontSee('Unrelated Project');

        $this->actingAs($pm)
            ->get(route('projects.show', $unrelated))
            ->assertForbidden();
    }

    public function test_lite_project_hides_sprints_tab_and_forbids_sprints_route(): void
    {
        $pm = User::factory()->pm()->create();
        $liteProject = Project::factory()
            ->lite()
            ->withMember($pm)
            ->create(['created_by' => $pm->id]);

        $this->actingAs($pm)
            ->get(route('projects.show', $liteProject))
            ->assertOk()
            ->assertDontSee(route('projects.sprints', $liteProject));

        $this->actingAs($pm)
            ->get(route('projects.sprints', $liteProject))
            ->assertForbidden();
    }

    public function test_standard_and_formal_projects_show_sprints_tab_and_allow_sprints_route(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();

        foreach ([Project::factory()->standard(), Project::factory()->formal()] as $factory) {
            $project = $factory
                ->withMember($pm)
                ->withMember($dev)
                ->create(['created_by' => $pm->id]);

            $this->actingAs($dev)
                ->get(route('projects.show', $project))
                ->assertOk()
                ->assertSee(route('projects.sprints', $project));

            $this->actingAs($dev)
                ->get(route('projects.sprints', $project))
                ->assertOk();
        }
    }

    public function test_editing_project_recomputes_suggested_profile_and_preserves_chosen_profile(): void
    {
        $pm = User::factory()->pm()->create();
        $project = Project::factory()
            ->lite()
            ->withMember($pm)
            ->create(['created_by' => $pm->id]);

        $this->actingAs($pm)
            ->put(route('projects.update', $project), [
                'name' => 'Expanded Project',
                'objective' => $project->objective,
                'team_size' => 5,
                'duration_weeks' => 10,
                'has_external_customer' => '1',
                'has_contract' => '0',
                'criticality' => ProjectCriticality::High->value,
                'profile' => '',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame('Expanded Project', $project->name);
        $this->assertSame(ProjectProfile::Formal, $project->suggested_profile);
        $this->assertSame(ProjectProfile::Lite, $project->profile);
        $this->assertTrue($project->hasOverriddenProfile());
    }

    public function test_store_validation_rejects_invalid_inputs(): void
    {
        $pm = User::factory()->pm()->create();
        Project::factory()->create(['key' => 'DUP']);

        $this->actingAs($pm)
            ->post(route('projects.store'), [
                'key' => 'dup',
                'name' => '',
                'objective' => '',
                'team_size' => 0,
                'duration_weeks' => 0,
                'has_external_customer' => '0',
                'has_contract' => '0',
                'criticality' => 'extreme',
                'profile' => 'invalid',
            ])
            ->assertSessionHasErrors([
                'key',
                'name',
                'objective',
                'team_size',
                'duration_weeks',
                'criticality',
                'profile',
            ]);
    }

    public function test_pm_can_add_and_remove_members_but_cannot_remove_creator(): void
    {
        $pm = User::factory()->pm()->create();
        $dev = User::factory()->developer()->create();
        $otherDev = User::factory()->developer()->create();

        $project = Project::factory()
            ->withMember($pm)
            ->create(['created_by' => $pm->id]);

        $this->actingAs($pm)
            ->post(route('projects.members.store', $project), ['user_id' => $dev->id])
            ->assertRedirect(route('projects.show', $project));

        $this->assertTrue($project->fresh()->hasMember($dev));

        // Non-managers cannot add/remove members
        $this->actingAs($dev)
            ->post(route('projects.members.store', $project), ['user_id' => $otherDev->id])
            ->assertForbidden();

        $this->actingAs($dev)
            ->delete(route('projects.members.destroy', [$project, $dev]))
            ->assertForbidden();

        // Creator cannot be removed
        $this->actingAs($pm)
            ->delete(route('projects.members.destroy', [$project, $pm]))
            ->assertSessionHasErrors('member');

        $this->assertTrue($project->fresh()->hasMember($pm));

        // Removing non-creator succeeds
        $this->actingAs($pm)
            ->delete(route('projects.members.destroy', [$project, $dev]))
            ->assertRedirect(route('projects.show', $project));

        $this->assertFalse($project->fresh()->hasMember($dev));
    }

    public function test_project_seeder_is_idempotent_and_seeds_formal_standard_and_lite_demos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('projects', 3);

        $tmp = Project::query()->where('key', 'TMP')->firstOrFail();
        $std = Project::query()->where('key', 'STD')->firstOrFail();
        $lit = Project::query()->where('key', 'LIT')->firstOrFail();

        $this->assertSame(ProjectProfile::Formal, $tmp->profile);
        $this->assertSame(ProjectStatus::Active, $tmp->status);

        $this->assertSame(ProjectProfile::Standard, $std->profile);
        $this->assertSame(ProjectStatus::Active, $std->status);

        $this->assertSame(ProjectProfile::Lite, $lit->profile);
        $this->assertSame(ProjectStatus::Draft, $lit->status);

        $pm = User::query()->where('email', 'pm@sprintlab.test')->firstOrFail();
        $dev = User::query()->where('email', 'dev@sprintlab.test')->firstOrFail();
        $qa = User::query()->where('email', 'qa@sprintlab.test')->firstOrFail();

        $this->assertTrue($tmp->hasMember($pm));
        $this->assertTrue($tmp->hasMember($dev));
        $this->assertTrue($tmp->hasMember($qa));

        $this->assertTrue($std->hasMember($pm));
        $this->assertTrue($std->hasMember($dev));
        $this->assertTrue($std->hasMember($qa));

        $this->assertTrue($lit->hasMember($pm));
        $this->assertFalse($lit->hasMember($dev));
        $this->assertFalse($lit->hasMember($qa));
    }

    public function test_projects_index_avoids_n_plus_one_queries(): void
    {
        $admin = User::factory()->admin()->create();
        Project::factory()->count(6)->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Expect: 1 projects query (withCount) + 1 eager-loaded creators query (<= 4 total with auth/session).
        $this->assertLessThanOrEqual(4, $queryCount, "Expected constant query count on projects.index, got {$queryCount}.");
    }
}
