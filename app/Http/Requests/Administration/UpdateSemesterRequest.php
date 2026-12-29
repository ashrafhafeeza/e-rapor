<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSemesterRequest extends FormRequest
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
        $semester = $this->route('semester');
        abort_unless($semester instanceof Semester, 404);

        return [
            'nama_semester' => [
                'required',
                'string',
                'max:50',
                Rule::unique('semester', 'nama_semester')
                    ->where('tahun_ajaran_id', $semester->tahun_ajaran_id)
                    ->ignore($semester),
            ],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ];
    }
}
