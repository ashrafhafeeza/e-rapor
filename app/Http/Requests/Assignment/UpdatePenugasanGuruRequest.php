<?php

namespace App\Http\Requests\Assignment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePenugasanGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignments.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'guru_id' => ['required', 'integer', 'exists:guru,id'],
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'rombel_id' => ['required', 'integer', 'exists:rombel,id'],
            'mapel_id' => ['required', 'integer', 'exists:mapel,id'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ];
    }
}
