<?php

namespace App\Http\Requests\Administration;

use Illuminate\Validation\Rule;

class StoreSekolahRequest extends SchoolScopedRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('schools.create') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:5000'],
            'kelurahan' => ['nullable', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
            'kabupaten' => ['nullable', 'string', 'max:255'],
            'kota' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:255'],
            'kode_pos' => ['nullable', 'string', 'max:20'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'logo' => $this->imageRules(),
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}
