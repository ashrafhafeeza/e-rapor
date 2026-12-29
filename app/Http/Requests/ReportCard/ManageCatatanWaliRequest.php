<?php

namespace App\Http\Requests\ReportCard;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ManageCatatanWaliRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('Wali Kelas');
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'catatan_wali' => ['required', 'string', 'max:5000'],
            'status_kenaikan' => ['nullable', 'in:naik,tinggal'],
            'kelas_tujuan' => ['nullable', 'string', 'max:50'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'catatan_wali.required' => 'Catatan Wali Kelas wajib diisi.',
        ];
    }
}
