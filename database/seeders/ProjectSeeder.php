<?php

namespace Database\Seeders;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\ProjectCriticality;
use App\Enums\ProjectStatus;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Services\ProjectProfileSuggester;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed one Formal, one Standard, and one Lite demo project with members,
     * plus demo backlog items and a planned sprint so the demo is usable.
     */
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@sprintlab.test')->first();
        $pm = User::query()->where('email', 'pm@sprintlab.test')->first();
        $po = User::query()->where('email', 'po@sprintlab.test')->first();
        $dev = User::query()->where('email', 'dev@sprintlab.test')->first();
        $qa = User::query()->where('email', 'qa@sprintlab.test')->first();

        if (! $pm) {
            return;
        }

        $suggester = new ProjectProfileSuggester;

        $demos = [
            [
                'key' => 'TMP',
                'name' => 'Campus Portal',
                'objective' => 'Deliver a student portal for course scheduling, team tasks, and announcements.',
                'team_size' => 5,
                'duration_weeks' => 10,
                'has_external_customer' => true,
                'has_contract' => false,
                'criticality' => ProjectCriticality::High,
                'status' => ProjectStatus::Active,
                'members' => array_filter([$pm->id, $po?->id, $dev?->id, $qa->id ?? null]),
            ],
            [
                'key' => 'STD',
                'name' => 'Lab Booking App',
                'objective' => 'Build an internal scheduling app for reserving lab rooms and equipment.',
                'team_size' => 4,
                'duration_weeks' => 8,
                'has_external_customer' => false,
                'has_contract' => false,
                'criticality' => ProjectCriticality::Medium,
                'status' => ProjectStatus::Active,
                'members' => array_filter([$pm->id, $po?->id, $dev->id ?? null, $qa->id ?? null]),
            ],
            [
                'key' => 'LIT',
                'name' => 'Internal CLI Helper',
                'objective' => 'Small internal helper script to automate weekly lab report exports.',
                'team_size' => 2,
                'duration_weeks' => 4,
                'has_external_customer' => false,
                'has_contract' => false,
                'criticality' => ProjectCriticality::Low,
                'status' => ProjectStatus::Draft,
                // Intentionally excludes Dev and QA so membership-only access (403) is demoable.
                'members' => array_filter([$pm->id, $admin?->id]),
            ],
        ];

        $created = [];

        foreach ($demos as $data) {
            $suggested = $suggester->suggest(
                $data['team_size'],
                $data['duration_weeks'],
                $data['has_external_customer'],
                $data['has_contract'],
                $data['criticality'],
            );

            $project = Project::query()->firstOrNew(['key' => $data['key']]);
            $project->forceFill([
                'name' => $data['name'],
                'objective' => $data['objective'],
                'team_size' => $data['team_size'],
                'duration_weeks' => $data['duration_weeks'],
                'has_external_customer' => $data['has_external_customer'],
                'has_contract' => $data['has_contract'],
                'criticality' => $data['criticality'],
                'suggested_profile' => $suggested,
                'profile' => $project->exists ? $project->profile : $suggested,
                'status' => $project->exists ? $project->status : $data['status'],
                'created_by' => $pm->id,
            ])->save();

            $project->members()->syncWithoutDetaching($data['members']);

            $created[$data['key']] = $project;
        }

        // Demo backlog items so the boards/backlogs are not empty.
        // Skipped under phpunit: feature/unit tests seed this class in setUp and
        // expect projects to start empty (item keys are numbered from 1).
        if (app()->environment('testing')) {
            return;
        }

        if (isset($created['TMP'])) {
            $this->createItem($created['TMP'], $pm, $dev, 'TMP-1', 'Implement student login', ItemType::Story, ItemPriority::High, ItemStatus::Todo, 5, 0);
            $this->createItem($created['TMP'], $pm, $pm, 'TMP-2', 'Set up database schema', ItemType::Task, ItemPriority::Medium, ItemStatus::InProgress, 3, 1);
            $this->createItem($created['TMP'], $pm, $qa, 'TMP-3', 'Fix crash on form submit', ItemType::Bug, ItemPriority::High, ItemStatus::Todo, 2, 2);
        }

        if (isset($created['STD'])) {
            $this->createItem($created['STD'], $pm, $dev, 'STD-1', 'Build lab booking form', ItemType::Story, ItemPriority::Medium, ItemStatus::Todo, 8, 0);
            $this->createItem($created['STD'], $pm, $qa, 'STD-2', 'Add email notifications', ItemType::Task, ItemPriority::Medium, ItemStatus::Review, 5, 1);
            $this->createItem($created['STD'], $pm, $dev, 'STD-3', 'Write admin dashboard', ItemType::Story, ItemPriority::Low, ItemStatus::Todo, 5, 2);
        }

        // A planned sprint for the Standard project so the sprint flow is demoable.
        if (isset($created['STD']) && isset($dev)) {
            $sprint = Sprint::query()->firstOrNew([
                'project_id' => $created['STD']->id,
                'name' => 'Sprint 1',
            ]);
            $sprint->fill([
                'goal' => 'Ship the core lab booking flow.',
                'start_date' => '2027-01-05',
                'end_date' => '2027-01-19',
                'status' => SprintStatus::Planned,
            ])->save();

            $stdItem1 = BacklogItem::query()->where('project_id', $created['STD']->id)
                ->where('key', 'STD-1')->first();
            $stdItem2 = BacklogItem::query()->where('project_id', $created['STD']->id)
                ->where('key', 'STD-2')->first();

            if ($stdItem1) {
                $sprint->items()->syncWithoutDetaching([$stdItem1->id => ['order' => 0]]);
            }
            if ($stdItem2) {
                $sprint->items()->syncWithoutDetaching([$stdItem2->id => ['order' => 1]]);
            }
        }
    }

    private function createItem(
        Project $project,
        ?User $creator,
        ?User $assignee,
        string $key,
        string $title,
        ItemType $type,
        ItemPriority $priority,
        ItemStatus $status,
        ?int $points,
        int $order,
    ): void {
        BacklogItem::query()->updateOrCreate(
            ['project_id' => $project->id, 'key' => $key],
            [
                'type' => $type->value,
                'title' => $title,
                'description' => 'Demo backlog item.',
                'acceptance_criteria' => null,
                'story_points' => $points,
                'priority' => $priority->value,
                'status' => $status->value,
                'assignee_id' => $assignee?->id,
                'order' => $order,
                'created_by' => $creator?->id,
            ],
        );
    }
}
