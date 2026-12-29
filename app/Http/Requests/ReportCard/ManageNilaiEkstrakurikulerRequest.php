<?php

namespace App\Http\Requests\ReportCard;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ManageNilaiEkstrakurikulerRequest extends FormRequest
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
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'ekstrakurikuler_id' => ['required', 'integer', 'exists:ekstrakurikuler,id'],
            'predikat' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'siswa_id.required' => 'Pilih siswa yang akan diberi nilai.',
            'siswa_id.exists' => 'Siswa yang dipilih tidak tersedia.',
            'ekstrakurikuler_id.required' => 'Pilih kegiatan ekstrakurikuler.',
            'ekstrakurikuler_id.exists' => 'Kegiatan ekstrakurikuler yang dipilih tidak tersedia.',
            'predikat.required' => 'Predikat nilai ekstrakurikuler wajib diisi.',
        ];
    }
}
