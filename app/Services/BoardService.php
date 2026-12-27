<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Models\BacklogItem;
use App\Models\BoardMoveHistory;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BoardService
{
    public function moveItem(BacklogItem $item, string $newStatus, User $user): void
    {
        if ($item->inCompletedSprint()) {
            throw ValidationException::withMessages([
                'status' => 'Items in a completed sprint are read-only.',
            ]);
        }

        if ($item->status->value === $newStatus) {
            return;
        }

        $previousStatus = $item->status->value;

        DB::transaction(function () use ($item, $newStatus, $previousStatus, $user) {
            $item->status = $newStatus;

            if ($newStatus === ItemStatus::InProgress->value && $item->started_at === null) {
                $item->started_at = now();
            }

            if ($newStatus === ItemStatus::Done->value) {
                $item->done_at = now();
            }

            if ($previousStatus === ItemStatus::Done->value) {
                $item->done_at = null;
                $item->reopened_count = ($item->reopened_count ?? 0) + 1;
            }

            $item->save();

            BoardMoveHistory::query()->create([
                'backlog_item_id' => $item->id,
                'user_id' => $user->id,
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'started_at' => $item->started_at,
                'done_at' => $item->done_at,
                'reopened_count' => (int) ($item->reopened_count ?? 0),
            ]);
        });
    }

    public function blockItem(BacklogItem $item, string $reason, User $owner): void
    {
        $item->update([
            'blocked_reason' => $reason,
            'blocked_by' => $owner->id,
            'blocked_at' => now(),
        ]);
    }

    public function unblockItem(BacklogItem $item): void
    {
        $item->update([
            'blocked_reason' => null,
            'blocked_by' => null,
            'blocked_at' => null,
        ]);
    }

    public function wipLimits(Project $project): array
    {
        return array_merge(
            $project->defaultWipLimits(),
            $project->wip_limits ?? []
        );
    }

    public function isColumnOverLimit(Project $project, string $status): bool
    {
        $limit = $project->wipLimit($status);

        if ($limit === null) {
            return false;
        }

        return BacklogItem::query()
            ->forProject($project)
            ->inStatus($status)
            ->count() > $limit;
    }
}
