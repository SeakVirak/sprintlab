<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project !== null && ($this->user()?->can('update', $project) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'has_external_customer' => $this->boolean('has_external_customer'),
            'has_contract' => $this->boolean('has_contract'),
            'profile' => $this->filled('profile') ? $this->input('profile') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'objective' => ['required', 'string', 'max:2000'],
            'team_size' => ['required', 'integer', 'min:1', 'max:500'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:260'],
            'has_external_customer' => ['required', 'boolean'],
            'has_contract' => ['required', 'boolean'],
            'criticality' => ['required', Rule::enum(ProjectCriticality::class)],
            'profile' => ['nullable', Rule::enum(ProjectProfile::class)],
        ];
    }
}
