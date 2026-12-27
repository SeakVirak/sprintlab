<?php

namespace App\Models;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SprintStatus;
use Database\Factories\BacklogItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'key',
    'type',
    'title',
    'description',
    'acceptance_criteria',
    'story_points',
    'priority',
    'status',
    'assignee_id',
    'parent_id',
    'order',
    'created_by',
    'started_at',
    'done_at',
    'reopened_count',
    'blocked_reason',
    'blocked_by',
    'blocked_at',
])]
class BacklogItem extends Model
{
    /** @use HasFactory<BacklogItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'priority' => ItemPriority::class,
            'status' => ItemStatus::class,
            'story_points' => 'integer',
            'order' => 'integer',
            'started_at' => 'datetime',
            'done_at' => 'datetime',
            'blocked_at' => 'datetime',
            'reopened_count' => 'integer',
        ];
    }

    public function moveHistory(): HasMany
    {
        return $this->hasMany(BoardMoveHistory::class)->latest('id');
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function scopeBlocked(Builder $query): Builder
    {
        return $query->whereNotNull('blocked_reason');
    }

    public function scopeInStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function isBlocked(): bool
    {
        return $this->blocked_reason !== null;
    }

    /**
     * An item that belongs to a completed sprint is read-only everywhere.
     */
    public function inCompletedSprint(): bool
    {
        return $this->sprints()
            ->where('status', SprintStatus::Completed->value)
            ->exists();
    }

    public function ageInWorkingDays(): int
    {
        $startedAt = $this->started_at ?? $this->created_at;

        if (! $startedAt) {
            return 0;
        }

        $from = $startedAt->startOfDay();
        $to = now()->startOfDay();

        $days = 0;
        $current = clone $from;

        while ($current <= $to) {
            if ($current->dayOfWeek >= 1 && $current->dayOfWeek <= 5) {
                $days++;
            }

            $current->addDay();
        }

        return max(0, $days);
    }

    public function daysBlocked(): int
    {
        if (! $this->blocked_at) {
            return 0;
        }

        return (int) $this->blocked_at->diffInDays(now(), false);
    }

    /**
     * Working days (Mon-Fri) the item has been blocked.
     */
    public function daysBlockedInWorkingDays(): int
    {
        if (! $this->blocked_at) {
            return 0;
        }

        $from = $this->blocked_at->startOfDay();
        $to = now()->startOfDay();

        $days = 0;
        $current = clone $from;

        while ($current <= $to) {
            if ($current->dayOfWeek >= 1 && $current->dayOfWeek <= 5) {
                $days++;
            }

            $current->addDay();
        }

        return max(0, $days);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function sprints(): BelongsToMany
    {
        return $this->belongsToMany(Sprint::class, 'sprint_item')
            ->withPivot('order')
            ->using(SprintItem::class)
            ->withTimestamps();
    }

    public function activeSprint(): ?Sprint
    {
        return $this->sprints()
            ->whereIn('status', [SprintStatus::Planned->value, SprintStatus::Active->value])
            ->first();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(BacklogItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(BacklogItem::class, 'parent_id')->ordered();
    }

    public function isEpic(): bool
    {
        return $this->type === ItemType::Epic;
    }

    /**
     * Scope items belonging to the given project, ordered by sort order.
     */
    public function scopeForProject(Builder $query, Project $project): Builder
    {
        return $query->where('project_id', $project->id);
    }

    /** Scope items ordered by sort order, then creation id. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order', 'asc')->orderBy('id', 'asc');
    }
}
