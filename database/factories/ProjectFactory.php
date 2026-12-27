<?php

namespace Database\Factories;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectProfileSuggester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state (Standard, Draft).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $teamSize = 4;
        $durationWeeks = 8;
        $hasExternalCustomer = false;
        $hasContract = false;
        $criticality = ProjectCriticality::Medium;

        $suggested = (new ProjectProfileSuggester)->suggest(
            $teamSize,
            $durationWeeks,
            $hasExternalCustomer,
            $hasContract,
            $criticality,
        );

        return [
            'key' => $this->uniqueKey(),
            'next_item_number' => 1,
            'name' => fake()->words(3, true),
            'objective' => fake()->sentence(12),
            'team_size' => $teamSize,
            'duration_weeks' => $durationWeeks,
            'has_external_customer' => $hasExternalCustomer,
            'has_contract' => $hasContract,
            'criticality' => $criticality,
            'suggested_profile' => $suggested,
            'profile' => $suggested,
            'status' => ProjectStatus::Draft,
            'created_by' => User::factory()->pm(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ProjectStatus::Draft]);
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => ProjectStatus::Active]);
    }

    public function lite(): static
    {
        return $this->withProfileInputs(
            teamSize: 2,
            durationWeeks: 4,
            hasExternalCustomer: false,
            hasContract: false,
            criticality: ProjectCriticality::Low,
        );
    }

    public function standard(): static
    {
        return $this->withProfileInputs(
            teamSize: 4,
            durationWeeks: 8,
            hasExternalCustomer: false,
            hasContract: false,
            criticality: ProjectCriticality::Medium,
        );
    }

    public function formal(): static
    {
        return $this->withProfileInputs(
            teamSize: 5,
            durationWeeks: 10,
            hasExternalCustomer: true,
            hasContract: false,
            criticality: ProjectCriticality::High,
        );
    }

    public function withMember(User $user): static
    {
        return $this->afterCreating(function (Project $project) use ($user) {
            $project->members()->syncWithoutDetaching([$user->id]);
        });
    }

    protected function withProfileInputs(
        int $teamSize,
        int $durationWeeks,
        bool $hasExternalCustomer,
        bool $hasContract,
        ProjectCriticality $criticality,
    ): static {
        $suggested = (new ProjectProfileSuggester)->suggest(
            $teamSize,
            $durationWeeks,
            $hasExternalCustomer,
            $hasContract,
            $criticality,
        );

        return $this->state(fn () => [
            'team_size' => $teamSize,
            'duration_weeks' => $durationWeeks,
            'has_external_customer' => $hasExternalCustomer,
            'has_contract' => $hasContract,
            'criticality' => $criticality,
            'suggested_profile' => $suggested,
            'profile' => $suggested,
        ]);
    }

    protected function uniqueKey(): string
    {
        $prefix = strtoupper(fake()->unique()->lexify('???'));

        return $prefix;
    }
}
