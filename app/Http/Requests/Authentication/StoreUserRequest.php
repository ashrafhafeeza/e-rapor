<?php

namespace App\Http\Requests\Authentication;

use Illuminate\Validation\Rule;

class StoreUserRequest extends UserRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'integer', 'distinct', $this->assignableRoleRule()],
            'jenjang_id' => $this->hasAdminJenjangRole()
                ? ['required', 'integer', Rule::exists('jenjang', 'id')]
                : ['nullable', 'integer', Rule::exists('jenjang', 'id')],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
