<?php

namespace App\Http\Requests\Authentication;

use App\Domains\Authentication\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJenjangUserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('roles.assign-users') ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('roles', 'id')
                    ->where('guard_name', 'web')
                    ->where('status', true)
                    ->whereIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES),
            ],
        ];
    }
}
