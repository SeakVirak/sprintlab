<?php

namespace App\Http\Requests\BacklogItems;

use App\Models\BacklogItem;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReorderBacklogItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project !== null && Gate::allows('backlog.reorder', $project);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', Rule::exists('backlog_items', 'id'), function ($attribute, $value, $fail) use ($project) {
                $item = BacklogItem::query()->where('id', $value)->where('project_id', $project->id)->first();

                if (! $item) {
                    $fail('The item '.$value.' does not belong to this project.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.exists' => 'One or more items do not belong to this project.',
        ];
    }

    /**
     * Return the validated, project-scoped item IDs in order.
     */
    public function validatedProjectItemIds(Project $project): array
    {
        $ids = $this->validated('items');

        $validIds = BacklogItem::where('project_id', $project->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->toArray();

        return array_values(array_intersect($ids, $validIds));
    }
}
