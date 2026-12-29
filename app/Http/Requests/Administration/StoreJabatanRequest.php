<?php

namespace App\Http\Requests\Administration;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJabatanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('positions.create') ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $jenjangId = $user instanceof User && $user->hasRole('Admin Jenjang')
            ? $user->activeJenjangs()->value('jenjang.id')
            : null;

        return [
            'kode_jabatan' => [
                'required',
                'string',
                'max:20',
                Rule::unique('jabatan', 'kode_jabatan')->where(
                    fn ($query) => $jenjangId === null
                        ? $query->whereNull('jenjang_id')
                        : $query->where('jenjang_id', $jenjangId)
                ),
            ],
            'nama_jabatan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
