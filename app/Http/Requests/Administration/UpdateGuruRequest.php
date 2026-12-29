<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Guru;
use Illuminate\Validation\Rule;

class UpdateGuruRequest extends StoreGuruRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('teachers.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $guru = $this->route('guru');
        $userId = $guru instanceof Guru ? $guru->user_id : null;

        $rules['user_id'] = [
            'required',
            'integer',
            Rule::exists('users', 'id'),
            Rule::unique('guru', 'user_id')->ignore($userId, 'user_id'),
        ];

        return $rules;
    }
}
