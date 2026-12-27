<?php

namespace App\Http\Requests\Projects;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectWipLimitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project !== null && $this->user()?->can('update', $project);
    }

    public function rules(): array
    {
        return array_fill_keys(
            ['todo', 'in_progress', 'review'],
            [
                'nullable',
                'integer',
                'min:0',
                function ($attribute, $value, $fail) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    if ((int) $value < 0) {
                        $fail('The WIP limit must be zero or greater.');
                    }
                },
            ]
        );
    }

    public function validatedLimits(): array
    {
        $limits = [];

        foreach (['todo', 'in_progress', 'review'] as $column) {
            $value = $this->validated($column);

            if ($value !== null && $value !== '') {
                $limits[$column] = (int) $value;
            }
        }

        return $limits;
    }
}
