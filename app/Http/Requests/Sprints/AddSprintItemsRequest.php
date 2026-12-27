<?php

namespace App\Http\Requests\Sprints;

use App\Enums\ProjectProfile;
use Illuminate\Foundation\Http\FormRequest;

class AddSprintItemsRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'exists:backlog_items,id'],
        ];
    }
}
