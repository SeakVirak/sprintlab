<?php

namespace App\Http\Requests\Sprints;

use App\Enums\ProjectProfile;
use Illuminate\Foundation\Http\FormRequest;

class StartSprintRequest extends FormRequest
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

        return [
            'capacity_points' => ['required', 'integer', 'min:0'],
            'capacity_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
