<?php

namespace Database\Seeders;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectProfileSuggester;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed one Formal, one Standard, and one Lite demo project with members.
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
                'members' => array_filter([$pm->id, $po?->id, $dev?->id, $qa?->id]),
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
                'members' => array_filter([$pm->id, $po?->id, $dev?->id, $qa?->id]),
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
        }
    }
}
