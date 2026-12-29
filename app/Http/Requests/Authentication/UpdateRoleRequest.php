<?php

namespace App\Http\Requests\Authentication;

use App\Domains\Authentication\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('roles.update') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $rules = [
            'nama_role' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ];

        if ($role instanceof Role && $role->isSystemRole()) {
            $rules['nama_role'][] = Rule::in([$role->name]);
        }

        if ($this->user()?->can('roles.assign-permissions')) {
            $rules['permissions'] = ['sometimes', 'array'];
            $rules['permissions.*'] = [
                'required',
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where('guard_name', 'web'),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_role.in' => 'Nama role sistem tidak dapat diubah.',
        ];
    }
}
