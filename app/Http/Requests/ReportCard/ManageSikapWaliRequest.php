<?php

namespace App\Http\Requests\ReportCard;

use App\Domains\ReportCard\PredikatSikap;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageSikapWaliRequest extends FormRequest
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
            'predikat_spiritual' => ['required', Rule::enum(PredikatSikap::class)],
            'deskripsi_spiritual' => ['required', 'string', 'max:5000'],
            'predikat_sosial' => ['required', Rule::enum(PredikatSikap::class)],
            'deskripsi_sosial' => ['required', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'predikat_spiritual.required' => 'Predikat Sikap Spiritual wajib dipilih.',
            'predikat_spiritual.enum' => 'Predikat Sikap Spiritual tidak valid.',
            'deskripsi_spiritual.required' => 'Deskripsi Sikap Spiritual wajib diisi.',
            'predikat_sosial.required' => 'Predikat Sikap Sosial wajib dipilih.',
            'predikat_sosial.enum' => 'Predikat Sikap Sosial tidak valid.',
            'deskripsi_sosial.required' => 'Deskripsi Sikap Sosial wajib diisi.',
        ];
    }
}
