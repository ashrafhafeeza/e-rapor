<?php

namespace App\Http\Requests\Administration;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class SchoolScopedRequest extends FormRequest
{
    /**
     * @return array<int, mixed>
     */
    protected function schoolIdRules(): array
    {
        $user = $this->user();
        $jenjangId = $user instanceof User
            ? $user->activeJenjangs()->value('jenjang.id')
            : null;

        return [
            'required',
            'integer',
            Rule::exists('sekolah', 'id')
                ->where(fn ($query) => $query->where('jenjang_id', $jenjangId)),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected function imageRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }
}
