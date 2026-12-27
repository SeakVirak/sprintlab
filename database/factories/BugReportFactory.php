<?php

namespace Database\Factories;

use App\Enums\BugSeverity;
use App\Enums\BugWhereFound;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BugReport>
 */
class BugReportFactory extends Factory
{
    /** @var class-string<BugReport> */
    protected $model = BugReport::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => fake()->sentence(6),
            'severity' => BugSeverity::S3,
            'where_found' => BugWhereFound::Staging,
            'steps' => fake()->paragraph(),
            'expected_result' => fake()->sentence(),
            'actual_result' => fake()->sentence(),
            'related_item_id' => null,
            'reporter_id' => User::factory(),
        ];
    }

    public function s1(): static
    {
        return $this->state(fn (array $attributes) => [
            'severity' => BugSeverity::S1,
        ]);
    }

    public function s2(): static
    {
        return $this->state(fn (array $attributes) => [
            'severity' => BugSeverity::S2,
        ]);
    }

    public function s3(): static
    {
        return $this->state(fn (array $attributes) => [
            'severity' => BugSeverity::S3,
        ]);
    }

    public function s4(): static
    {
        return $this->state(fn (array $attributes) => [
            'severity' => BugSeverity::S4,
        ]);
    }

    public function forProject(Project $project, User $reporter): static
    {
        return $this->state(fn (array $attributes) => [
            'project_id' => $project->id,
            'reporter_id' => $reporter->id,
        ]);
    }
}
