<?php

namespace App\Http\Requests\Assignment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreKepalaSekolahRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('assignments.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sekolah_id' => ['required', 'integer', 'exists:sekolah,id'],
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'kepala_sekolah_user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sekolah_id.required' => 'Pilih sekolah.',
            'semester_id.required' => 'Pilih semester.',
            'kepala_sekolah_user_id.required' => 'Pilih akun Kepala Sekolah.',
        ];
    }
}
