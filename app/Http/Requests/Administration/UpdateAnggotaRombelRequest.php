<?php

namespace App\Http\Requests\Administration;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnggotaRombelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rombels.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->exists('siswa_ids')) {
            $this->merge(['siswa_ids' => []]);
        }
    }

    public function rules(): array
    {
        return [
            'siswa_ids' => ['present', 'array'],
            'siswa_ids.*' => ['required', 'integer', 'distinct', 'exists:siswa,id'],
        ];
    }
}
