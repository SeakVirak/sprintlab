<?php

namespace App\Http\Requests\Board;

use App\Enums\ItemStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MoveBacklogItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('backlog_item');
        $project = $item ? $item->project : null;

        if (! Gate::allows('board.update', $item)) {
            return false;
        }

        $user = $this->user();

        if ($user !== null && $user->hasRole(UserRole::ProductOwner) && $project !== null) {
            return $project->hasMember($user);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ItemStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'A target status is required.',
            'status.in' => 'The selected status is invalid.',
        ];
    }

    public function validatedStatus(): string
    {
        return (string) $this->validated('status');
    }
}
