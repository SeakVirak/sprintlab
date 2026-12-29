<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\ProjectProfile;
use App\Enums\SprintStatus;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SprintService
{
    public function createSprint(Project $project, array $data, User $user): Sprint
    {
        if ($project->profile === ProjectProfile::Lite) {
            throw ValidationException::withMessages([
                'sprint' => 'Lite projects do not use sprints.',
            ]);
        }

        $validated = [
            'name' => $data['name'],
            'goal' => $data['goal'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
        ];

        $sprint = new Sprint($validated);
        $sprint->project()->associate($project);

        DB::transaction(function () use ($sprint, $project, $data) {
            // Lock the project row so concurrent create/start operations on the
            // same project are serialized (date-overlap and one-active-sprint).
            Project::whereKey($project->id)->lockForUpdate()->firstOrFail();

            if ($sprint->hasOverlappingDates()) {
                throw ValidationException::withMessages([
                    'start_date' => 'Sprint dates overlap with an existing planned or active sprint.',
                ]);
            }

            $sprint->save();

            if (! empty($data['item_ids'])) {
                $this->addItems($sprint, $data['item_ids'], $data['user'] ?? null);
            }
        });

        return $sprint->fresh();
    }

    public function startSprint(Sprint $sprint, int $capacityPoints, ?string $capacityNote): void
    {
        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'status' => 'Only a planned sprint can be started.',
            ]);
        }

        DB::transaction(function () use ($sprint, $capacityPoints, $capacityNote) {
            // Lock the project row so concurrent start requests are serialized and
            // only one active sprint per project can exist.
            $project = Project::whereKey($sprint->project_id)->lockForUpdate()->firstOrFail();

            if ($project->activeSprint()) {
                throw ValidationException::withMessages([
                    'status' => 'This project already has an active sprint.',
                ]);
            }

            $itemPoints = $sprint->items->sum(fn ($item) => $item->story_points ?? 0);
            $overCapacity = $itemPoints > $capacityPoints;

            if ($overCapacity && empty($capacityNote)) {
                throw ValidationException::withMessages([
                    'capacity_note' => 'A note is required when points exceed capacity.',
                ]);
            }

            $sprint->status = SprintStatus::Active;
            $sprint->capacity_points = $capacityPoints;
            $sprint->capacity_note = $capacityNote;
            $sprint->save();
        });
    }

    public function completeSprint(Sprint $sprint, array $dispositions): void
    {
        if (! $sprint->isActive()) {
            throw ValidationException::withMessages([
                'status' => 'Only an active sprint can be completed.',
            ]);
        }

        $unfinished = $sprint->items->whereNotIn('status', [ItemStatus::Done->value]);

        DB::transaction(function () use ($sprint, $unfinished, $dispositions) {
            foreach ($unfinished as $item) {
                $disposition = $dispositions[$item->id] ?? 'backlog';

                if ($disposition === 'next_sprint') {
                    continue;
                }

                $sprint->items()->detach($item->id);
            }

            $sprint->status = SprintStatus::Completed;
            $sprint->save();
        });
    }

    public function deletePlannedSprint(Sprint $sprint): void
    {
        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'status' => 'Only a planned sprint can be deleted.',
            ]);
        }

        // Order by the pivot position within the sprint, not the item's backlog
        // `order` column, so relative order inside the sprint is preserved.
        $items = $sprint->items->sortBy(fn ($item) => (int) ($item->pivot->order ?? 0));
        $count = $items->count();

        DB::transaction(function () use ($sprint, $items, $count) {
            // Shift existing backlog items down to make room at the top.
            BacklogItem::query()
                ->forProject($sprint->project)
                ->whereNotIn('id', $items->modelKeys())
                ->increment('order', $count);

            // Return the sprint's items to the top, keeping their relative order.
            // Use a separate counter: sortBy() preserves the items' original
            // array keys, so foreach position would not start at 0.
            $position = 0;

            foreach ($items as $item) {
                $sprint->items()->detach($item->id);

                $item->update([
                    'order' => $position++,
                ]);
            }

            $sprint->delete();
        });
    }

    public function addItems(Sprint $sprint, array $itemIds, ?User $user): void
    {
        if (! $sprint->isPlanned()) {
            throw ValidationException::withMessages([
                'items' => 'Items can only be added to a planned sprint.',
            ]);
        }

        $items = BacklogItem::query()
            ->whereIn('id', $itemIds)
            ->get();

        if ($items->count() !== count(array_unique($itemIds))) {
            throw ValidationException::withMessages([
                'items' => 'One or more items are invalid.',
            ]);
        }

        foreach ($items as $item) {
            if ($item->project_id !== $sprint->project_id) {
                throw ValidationException::withMessages([
                    'items' => 'Item '.$item->key.' does not belong to this project.',
                ]);
            }

            $existing = $item->activeSprint();

            if ($existing && $existing->id !== $sprint->id) {
                throw ValidationException::withMessages([
                    'items' => 'Item '.$item->key.' is already in sprint '.$existing->name.'.',
                ]);
            }
        }

        $maxOrder = -1;

        foreach ($sprint->items as $item) {
            $attr = 'order';

            $maxOrder = max($maxOrder, (int) $item->pivot->getAttribute($attr));
        }

        foreach ($itemIds as $position => $itemId) {
            DB::table('sprint_item')->insert([
                'sprint_id' => $sprint->id,
                'backlog_item_id' => $itemId,
                $attr => $maxOrder + $position + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function isReadOnly(Sprint $sprint): bool
    {
        return $sprint->isCompleted();
    }
}
