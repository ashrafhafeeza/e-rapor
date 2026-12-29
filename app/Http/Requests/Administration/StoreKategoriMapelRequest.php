<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\KategoriMapel;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKategoriMapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subject-categories.manage') ?? false;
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
        $kategoriMapel = $this->route('kategoriMapel');
        $uniqueCode = Rule::unique('kategori_mapel', 'kode_kategori')
            ->where('jenjang_id', $jenjangId);
        $uniqueName = Rule::unique('kategori_mapel', 'nama_kategori')
            ->where('jenjang_id', $jenjangId);

        if ($kategoriMapel instanceof KategoriMapel) {
            $uniqueCode->ignore($kategoriMapel);
            $uniqueName->ignore($kategoriMapel);
        }

        return [
            'kode_kategori' => ['required', 'string', 'max:20', $uniqueCode],
            'nama_kategori' => ['required', 'string', 'max:100', $uniqueName],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}
