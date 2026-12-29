<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\TahunAjaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTahunAjaranRequest extends FormRequest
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
        $tahunAjaran = $this->route('tahunAjaran');
        abort_unless($tahunAjaran instanceof TahunAjaran, 404);

        return [
            'nama_tahun_ajaran' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tahun_ajaran', 'nama_tahun_ajaran')
                    ->where('sekolah_id', $tahunAjaran->sekolah_id)
                    ->ignore($tahunAjaran),
            ],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ];
    }
}
