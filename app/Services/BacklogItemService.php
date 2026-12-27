<?php

namespace App\Services;

use App\Models\BacklogItem;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class BacklogItemService
{
    /**
     * Return the next available key for a project (e.g. TMP-1).
     * Keys are never reused, even after a delete.
     */
    public function suggestKey(Project $project): array
    {
        $locked = Project::where('id', $project->id)
            ->lockForUpdate()
            ->first();

        $number = $locked->next_item_number;

        $locked->increment('next_item_number');

        return [
            'key' => $project->key.'-'.$number,
            'order' => $number - 1,
        ];
    }

    /**
     * Persist a new drag-and-drop order for the given project's items.
     * Rejects any item that does not belong to the project.
     */
    public function reorder(Project $project, array $orderedItemIds): void
    {
        $validIds = BacklogItem::where('project_id', $project->id)
            ->whereIn('id', $orderedItemIds)
            ->pluck('id');

        if ($validIds->count() !== count(array_unique($orderedItemIds))) {
            return;
        }

        DB::transaction(function () use ($project, $orderedItemIds) {
            foreach ($orderedItemIds as $position => $itemId) {
                BacklogItem::where('project_id', $project->id)
                    ->where('id', $itemId)
                    ->update(['order' => $position]);
            }
        });
    }
}
