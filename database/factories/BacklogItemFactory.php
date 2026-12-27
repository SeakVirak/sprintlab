<?php

namespace Database\Factories;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\Sequence;

/**
 * @extends Factory<BacklogItem>
 */
class BacklogItemFactory extends Factory
{
    /** @var class-string<BacklogItem> */
    protected $model = BacklogItem::class;

    public function definition(): array
    {
        return [
            'type' => ItemType::Story,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'acceptance_criteria' => fake()->optional()->paragraph(),
            'story_points' => fake()->optional()->numberBetween(1, 13),
            'priority' => ItemPriority::Medium,
            'status' => ItemStatus::Todo,
            'assignee_id' => null,
            'parent_id' => null,
            'order' => 0,
            'project_id' => null,
            'key' => fake()->unique()->bothify('TMP-#'),
            'created_by' => 1,
        ];
    }

    public function epic(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ItemType::Epic,
            'parent_id' => null,
        ]);
    }

    public function story(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ItemType::Story,
        ]);
    }

    public function task(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ItemType::Task,
        ]);
    }

    public function bug(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ItemType::Bug,
        ]);
    }

    public function forProject(Project $project, User $creator): static
    {
        return $this->state(function (array $attributes, ?Sequence $sequence) use ($project, $creator) {
            $attrs = [
                'project_id' => $project->id,
                'created_by' => $creator->id,
            ];

            if ($sequence !== null) {
                $attrs['key'] = $project->key.'-'.($sequence->index + 1);
                $attrs['order'] = $sequence->index;
            }

            return $attrs;
        });
    }
}
