<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'key' => is_string($this->input('key')) ? strtoupper(trim($this->input('key'))) : $this->input('key'),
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
            'key' => ['required', 'string', 'min:2', 'max:10', 'regex:/^[A-Z][A-Z0-9]*$/', Rule::unique('projects', 'key')],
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'key.regex' => 'The project key must start with a letter and contain only uppercase letters and digits (e.g. TMP).',
        ];
    }
}
