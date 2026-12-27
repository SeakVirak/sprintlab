<?php

namespace App\Models;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use Database\Factories\BacklogItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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
