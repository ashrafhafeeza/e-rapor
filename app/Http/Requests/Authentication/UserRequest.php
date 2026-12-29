<?php

namespace App\Http\Requests\Authentication;

use App\Domains\Authentication\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class UserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if (! $user?->hasRole('Admin Jenjang')) {
            return;
        }

        $jenjangId = $user->activeJenjangs()->value('jenjang.id');

        if ($jenjangId !== null) {
            $this->merge(['jenjang_id' => (int) $jenjangId]);
        }
    }

    protected function assignableRoleRule(): Exists
    {
        $rule = Rule::exists('roles', 'id')
            ->where('guard_name', 'web')
            ->where('status', true);

        if ($this->user()?->hasRole('Admin Jenjang')) {
            $rule->whereIn('name', Role::JENJANG_ASSIGNABLE_ROLE_NAMES);
        }

        return $rule;
    }

    protected function hasAdminJenjangRole(): bool
    {
        $roleIds = $this->input('roles', []);

        if (! is_array($roleIds)) {
            return false;
        }

        $roleIds = array_values(array_filter(
            $roleIds,
            static fn (mixed $roleId): bool => is_int($roleId)
                || (is_string($roleId) && ctype_digit($roleId))
        ));

        if ($roleIds === []) {
            return false;
        }

        return Role::query()
            ->where('name', 'Admin Jenjang')
            ->where('guard_name', 'web')
            ->whereIn('id', $roleIds)
            ->exists();
    }
}
