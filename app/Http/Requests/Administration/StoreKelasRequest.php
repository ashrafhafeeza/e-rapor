<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('classes.manage') ?? false;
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
        $levels = match (Jenjang::query()->whereKey($jenjangId)->value('kode_jenjang')) {
            'SD' => range(1, 6),
            'SMP' => range(7, 9),
            'SMA', 'SMK' => range(10, 12),
            default => [],
        };
        $kelas = $this->route('kelas');
        $uniqueLevel = Rule::unique('kelas', 'tingkat')->where('jenjang_id', $jenjangId);
        $uniqueName = Rule::unique('kelas', 'nama_kelas')->where('jenjang_id', $jenjangId);

        if ($kelas instanceof Kelas) {
            $uniqueLevel->ignore($kelas);
            $uniqueName->ignore($kelas);
        }

        return [
            'nama_kelas' => ['required', 'string', 'max:100', $uniqueName],
            'jenjang_id' => ['required', 'integer', Rule::in(array_filter([$jenjangId]))],
            'tingkat' => ['required', 'integer', Rule::in($levels), $uniqueLevel],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}
