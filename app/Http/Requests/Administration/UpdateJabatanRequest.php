<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Jabatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJabatanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('positions.update') ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $jabatan = $this->route('jabatan');

        abort_unless($jabatan instanceof Jabatan, 404);
        $jenjangId = $jabatan->jenjang_id;

        return [
            'kode_jabatan' => [
                'required',
                'string',
                'max:20',
                Rule::unique('jabatan', 'kode_jabatan')
                    ->ignore($jabatan)
                    ->where(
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
