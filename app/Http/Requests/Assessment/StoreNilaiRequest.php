<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

class StoreNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('grades.create') ?? false)
            && ($this->user()?->can('grades.update') ?? false);
    }

    public function rules(): array
    {
        return [
            'penugasan' => ['required', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'nilai' => ['required', 'array'],
            'nilai.*' => ['required', 'array'],
            'nilai.*.*' => ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'],
        ];
    }
}
