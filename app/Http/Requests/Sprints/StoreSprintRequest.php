<?php

namespace App\Http\Requests\Sprints;

use App\Enums\ProjectProfile;
use Illuminate\Foundation\Http\FormRequest;

class StoreSprintRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project !== null
            && $this->user()?->can('update', $project)
            && $project->profile !== ProjectProfile::Lite;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'goal' => ['nullable', 'string', 'max:1000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', 'exists:backlog_items,id'],
        ];
    }
}
