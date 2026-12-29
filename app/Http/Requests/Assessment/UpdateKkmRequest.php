<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'nilai_kkm' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'status_kkm' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}
