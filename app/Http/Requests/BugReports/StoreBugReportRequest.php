<?php

namespace App\Http\Requests\BugReports;

use App\Enums\BugSeverity;
use App\Enums\BugWhereFound;
use App\Models\BugReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project !== null
            && $this->user()?->can('create', [BugReport::class, $project]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'severity' => ['required', Rule::in(BugSeverity::values())],
            'where_found' => ['required', Rule::in(BugWhereFound::values())],
            'steps' => ['required', 'string'],
            'expected_result' => ['required', 'string'],
            'actual_result' => ['required', 'string'],
            'related_item_id' => [
                'nullable',
                'integer',
                Rule::exists('backlog_items', 'id')->where('project_id', $this->route('project')->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'related_item_id.exists' => 'The related item does not belong to this project.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('severity')) {
            $this->merge(['severity' => strtolower((string) $this->severity)]);
        }

        if ($this->has('where_found')) {
            $this->merge(['where_found' => str_replace(' ', '_', strtolower((string) $this->where_found))]);
        }
    }
}
