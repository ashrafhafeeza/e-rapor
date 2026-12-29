<?php

namespace App\Http\Requests\ReportCard;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ManageEkstrakurikulerRequest extends FormRequest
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
            'nama_ekstrakurikuler' => ['required', 'string', 'max:255'],
            'pembina' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama_ekstrakurikuler.required' => 'Nama ekstrakurikuler wajib diisi.',
            'nama_ekstrakurikuler.max' => 'Nama ekstrakurikuler maksimal 255 karakter.',
        ];
    }
}
