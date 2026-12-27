<?php

namespace App\Http\Requests\BacklogItems;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\BacklogItem;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBacklogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('backlog_item');

        return $item !== null && ($this->user()?->can('update', $item) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->route('backlog_item');
        $project = $item?->project;

        return [
            'type' => ['sometimes', 'required', Rule::enum(ItemType::class)],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'required', 'string'],
            'acceptance_criteria' => ['nullable', 'string'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'priority' => ['sometimes', 'required', Rule::enum(ItemPriority::class)],
            'status' => ['sometimes', 'required', Rule::enum(ItemStatus::class)],
            'assignee_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) use ($project) {
                    if ($value === null || ! $project) {
                        return;
                    }

                    $assignee = User::query()->where('id', $value)->first();

                    if (! $assignee || ! $project->hasMember($assignee)) {
                        $fail('The assignee must be a member of this project.');
                    }
                },
            ],
            'parent_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) use ($item, $project) {
                    if ($value === null || ! $project) {
                        return;
                    }

                    // Cannot reparent to self or to a descendant.
                    if ((int) $value === (int) $item->id) {
                        $fail('An item cannot be its own parent.');

                        return;
                    }

                    $parent = BacklogItem::query()->where('id', $value)
                        ->where('project_id', $project->id)
                        ->where('type', ItemType::Epic->value)
                        ->first();

                    if (! $parent) {
                        $fail('The parent must be an epic belonging to this project.');
                    }
                },
            ],
        ];
    }
}
