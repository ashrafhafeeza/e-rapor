<?php

namespace App\Http\Requests\Administration;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academic-years.manage') ?? false;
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

        return [
            'sekolah_id' => [
                'required',
                'integer',
                Rule::exists('sekolah', 'id')->where('jenjang_id', $jenjangId),
            ],
            'nama_tahun_ajaran' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tahun_ajaran', 'nama_tahun_ajaran')
                    ->where('sekolah_id', $this->integer('sekolah_id')),
            ],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ];
    }
}
