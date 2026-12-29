<?php

namespace App\Http\Requests\Assessment;

use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKomponenPenilaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignments.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();
        $jenjangId = $user instanceof User
            ? $user->activeJenjangs()->value('jenjang.id')
            : null;
        $komponenPenilaian = $this->route('komponenPenilaian');
        $uniqueName = Rule::unique('komponen_penilaian', 'nama_komponen')
            ->where('jenjang_id', $jenjangId);

        if ($komponenPenilaian instanceof KomponenPenilaian) {
            $uniqueName->ignore($komponenPenilaian);
        }

        return [
            'nama_komponen' => ['required', 'string', 'max:100', $uniqueName],
            'bobot' => ['bail', 'required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_komponen.unique' => 'Nama komponen sudah digunakan pada jenjang ini.',
            'bobot.numeric' => 'Bobot harus berupa angka.',
            'bobot.between' => 'Bobot harus berada di antara 0 dan 100.',
            'bobot.decimal' => 'Bobot maksimal memiliki 2 angka di belakang koma.',
        ];
    }
}
