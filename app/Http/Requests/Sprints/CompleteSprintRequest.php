<?php

namespace App\Http\Requests\Sprints;

use App\Enums\ProjectProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteSprintRequest extends FormRequest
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
        $sprint = $this->route('sprint');

        $rules = [];

        foreach ($sprint->items as $item) {
            $rules['dispositions.'.$item->id] = [
                'required',
                Rule::in(['next_sprint', 'backlog']),
            ];
        }

        return $rules;
    }
}
