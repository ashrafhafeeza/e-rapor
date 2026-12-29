<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('semesters.manage') ?? false;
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
        $schoolIds = Sekolah::query()->where('jenjang_id', $jenjangId)->pluck('id')->all();

        return [
            'tahun_ajaran_id' => [
                'required',
                'integer',
                Rule::exists('tahun_ajaran', 'id')->whereIn('sekolah_id', $schoolIds),
            ],
            'nama_semester' => [
                'required',
                'string',
                'max:50',
                Rule::unique('semester', 'nama_semester')
                    ->where('tahun_ajaran_id', $this->integer('tahun_ajaran_id')),
            ],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ];
    }
}
