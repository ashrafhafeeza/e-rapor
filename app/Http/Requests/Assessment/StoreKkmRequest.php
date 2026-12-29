<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'mapel_id' => ['required', 'integer', 'exists:mapel,id'],
            'rombel_id' => ['required', 'integer', 'exists:rombel,id'],
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'nilai_kkm' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'status_kkm' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}
