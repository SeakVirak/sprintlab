<?php

namespace App\Models;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Enums\SprintStatus;
use App\Enums\UserRole;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'key',
    'next_item_number',
    'name',
    'objective',
    'team_size',
    'duration_weeks',
    'has_external_customer',
    'has_contract',
    'criticality',
    'profile',
    'wip_limits',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'team_size' => 'integer',
            'duration_weeks' => 'integer',
            'has_external_customer' => 'boolean',
            'has_contract' => 'boolean',
            'criticality' => ProjectCriticality::class,
            'suggested_profile' => ProjectProfile::class,
            'profile' => ProjectProfile::class,
            'status' => ProjectStatus::class,
            'wip_limits' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class);
    }

    public function backlogItems(): HasMany
    {
        return $this->hasMany(BacklogItem::class)->ordered();
    }

    public function activeSprint(): ?Sprint
    {
        return $this->sprints()
            ->where('status', SprintStatus::Active->value)
            ->first();
    }

    public function usesSprints(): bool
    {
        return $this->profile->usesSprints();
    }

    public function isDraft(): bool
    {
        return $this->status === ProjectStatus::Draft;
    }

    public function isActive(): bool
    {
        return $this->status === ProjectStatus::Active;
    }

    public function hasOverriddenProfile(): bool
    {
        return $this->profile !== $this->suggested_profile;
    }

    public function hasMember(User $user): bool
    {
        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $user->id);
        }

        return $this->members()->whereKey($user->id)->exists();
    }

    public function defaultWipLimits(): array
    {
        return [];
    }

    public function wipLimit(string $status): ?int
    {
        $limits = $this->wip_limits ?? $this->defaultWipLimits();

        if (is_string($limits)) {
            $limits = json_decode($limits, true) ?? [];
        }

        return array_key_exists($status, $limits) ? (int) $limits[$status] : null;
    }

    /**
     * Scope projects visible to the given user, matching ProjectPolicy::view().
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole(UserRole::Admin)) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($user) {
            if ($user->hasRole(UserRole::PM)) {
                $subQuery->where('created_by', $user->id)
                    ->orWhereHas('members', fn (Builder $members) => $members->whereKey($user->id));

                return;
            }

            $subQuery->whereHas('members', fn (Builder $members) => $members->whereKey($user->id));
        });
    }
}
