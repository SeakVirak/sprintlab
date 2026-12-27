<?php

namespace App\Http\Requests\Board;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BlockBacklogItemRequest extends FormRequest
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
        $item = $this->route('backlog_item');
        $project = $item ? $item->project : null;

        return [
            'reason' => ['required', 'string', 'max:500'],
            'owner_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                function ($attribute, $value, $fail) use ($project) {
                    if ($project === null) {
                        return;
                    }

                    $owner = User::query()->find($value);

                    if (! $owner || ! $project->hasMember($owner)) {
                        $fail('The block owner must be a member of this project.');
                    }
                },
            ],
        ];
    }
}
