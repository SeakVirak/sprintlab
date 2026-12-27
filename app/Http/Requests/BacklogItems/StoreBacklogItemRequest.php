<?php

namespace App\Http\Requests\BacklogItems;

use App\Enums\ItemPriority;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\BacklogItem;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreBacklogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project !== null && Gate::allows('backlog.create', $project);
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'status' => ItemStatus::Todo->value,
            'order' => null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'type' => ['required', Rule::enum(ItemType::class)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'acceptance_criteria' => ['nullable', 'string'],
            'story_points' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'priority' => ['required', Rule::enum(ItemPriority::class)],
            'assignee_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) use ($project) {
                    if ($value === null) {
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
                function ($attribute, $value, $fail) use ($project) {
                    if ($value === null) {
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
