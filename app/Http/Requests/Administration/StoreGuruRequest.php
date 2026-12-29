<?php

namespace App\Http\Requests\Administration;

use Illuminate\Validation\Rule;

class StoreGuruRequest extends SchoolScopedRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('teachers.create') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('guru', 'user_id'),
            ],
            'sekolah_id' => $this->schoolIdRules(),
            'nip' => ['nullable', 'string', 'max:255'],
            'nuptk' => ['nullable', 'string', 'max:255'],
            'nama' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:100'],
            'gelar_belakang' => ['nullable', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'agama' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:5000'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'foto' => $this->imageRules(),
            'pendidikan_terakhir' => ['nullable', 'string', 'max:255'],
            'status_kepegawaian' => ['nullable', 'string', 'max:100'],
        ];
    }
}
