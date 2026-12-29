<?php

namespace App\Http\Requests\ReportCard;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ManagePrestasiRequest extends FormRequest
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
            'nama_prestasi' => ['required', 'string', 'max:255'],
            'tingkat' => ['required', 'string', 'max:100'],
            'penyelenggara' => ['nullable', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'between:1901,2155'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'siswa_id.required' => 'Pilih siswa pemilik prestasi.',
            'siswa_id.exists' => 'Siswa yang dipilih tidak tersedia.',
            'nama_prestasi.required' => 'Nama prestasi wajib diisi.',
            'tingkat.required' => 'Tingkat prestasi wajib diisi.',
            'tahun.required' => 'Tahun prestasi wajib diisi.',
            'tahun.between' => 'Tahun prestasi harus berada pada rentang 1901 sampai 2155.',
        ];
    }
}
