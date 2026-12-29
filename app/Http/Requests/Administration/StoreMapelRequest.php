<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Mapel;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subjects.manage') ?? false;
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
        $mapel = $this->route('mapel');
        $uniqueCode = Rule::unique('mapel', 'kode_mapel')->where('jenjang_id', $jenjangId);
        $uniqueName = Rule::unique('mapel', 'nama_mapel')->where('jenjang_id', $jenjangId);

        if ($mapel instanceof Mapel) {
            $uniqueCode->ignore($mapel);
            $uniqueName->ignore($mapel);
        }

        return [
            'kategori_mapel_id' => [
                'required',
                'integer',
                Rule::exists('kategori_mapel', 'id')->where('jenjang_id', $jenjangId),
            ],
            'kode_mapel' => ['required', 'string', 'max:20', $uniqueCode],
            'nama_mapel' => ['required', 'string', 'max:100', $uniqueName],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}
