<?php

namespace App\Models;

use App\Enums\SprintStatus;
use Database\Factories\SprintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'project_id',
    'name',
    'goal',
    'start_date',
    'end_date',
    'status',
    'capacity_points',
    'capacity_note',
])]
class Sprint extends Model
{
    /** @use HasFactory<SprintFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => SprintStatus::class,
            'capacity_points' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(BacklogItem::class, 'sprint_item')
            ->withPivot('order')
            ->using(SprintItem::class)
            ->withTimestamps();
    }

    public function isPlanned(): bool
    {
        return $this->status === SprintStatus::Planned;
    }

    public function isActive(): bool
    {
        return $this->status === SprintStatus::Active;
    }

    public function isCompleted(): bool
    {
        return $this->status === SprintStatus::Completed;
    }

    public function activeOrPlannedItems(): BelongsToMany
    {
        return $this->items();
    }

    public function hasOverlappingDates(): bool
    {
        return Sprint::query()
            ->where('project_id', $this->project_id)
            ->where('id', '!=', $this->id)
            ->whereIn('status', [SprintStatus::Planned->value, SprintStatus::Active->value])
            ->get()
            ->contains(fn (Sprint $other) => $this->overlaps($other));
    }

    /**
     * Pure date-range overlap check against another sprint (unsaved instances OK).
     */
    public function overlaps(Sprint $other): bool
    {
        return $this->start_date <= $other->end_date && $this->end_date >= $other->start_date;
    }
}
