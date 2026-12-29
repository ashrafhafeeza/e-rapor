<?php

namespace App\Http\Requests\Administration;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRombelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rombels.manage') ?? false;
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
        $rombel = $this->route('rombel');
        $waliKelasRules = $rombel instanceof Rombel
            ? ['nullable', 'integer', 'exists:users,id']
            : ['required', 'integer', 'exists:users,id'];
        $uniqueName = Rule::unique('rombel', 'nama_rombel')
            ->where('kelas_id', $this->input('kelas_id'))
            ->where('semester_id', $this->input('semester_id'));

        if ($rombel instanceof Rombel) {
            $uniqueName->ignore($rombel);
        }

        return [
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')
                    ->where('jenjang_id', $jenjangId)
                    ->where('status', 'aktif'),
            ],
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'wali_kelas_user_id' => $waliKelasRules,
            'nama_rombel' => ['required', 'string', 'max:100', $uniqueName],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny([
                    'kelas_id',
                    'tahun_ajaran_id',
                    'semester_id',
                    'wali_kelas_user_id',
                ])) {
                    return;
                }

                $user = $this->user();
                if (! $user instanceof User) {
                    return;
                }

                $jenjangId = $user->activeJenjangs()->value('jenjang.id');
                $tahunAjaran = TahunAjaran::query()
                    ->with('sekolah')
                    ->whereHas('sekolah', fn (Builder $query) => $query->where('jenjang_id', $jenjangId))
                    ->find($this->integer('tahun_ajaran_id'));
                $semester = Semester::query()
                    ->whereKey($this->integer('semester_id'))
                    ->first();
                $kelas = Kelas::query()
                    ->whereKey($this->integer('kelas_id'))
                    ->where('jenjang_id', $jenjangId)
                    ->first();

                if ($tahunAjaran === null) {
                    $validator->errors()->add('tahun_ajaran_id', 'Pilih tahun ajaran dari jenjang yang ditugaskan.');

                    return;
                }

                if ($semester !== null && $semester->tahun_ajaran_id !== $tahunAjaran->getKey()) {
                    $validator->errors()->add('semester_id', 'Semester harus berasal dari tahun ajaran yang dipilih.');
                }

                if ($kelas !== null && $kelas->jenjang_id !== $tahunAjaran->sekolah->jenjang_id) {
                    $validator->errors()->add('kelas_id', 'Kelas harus sesuai dengan jenjang sekolah.');
                }

                if ($this->filled('wali_kelas_user_id')) {
                    $teacherExists = Guru::query()
                        ->where('user_id', $this->integer('wali_kelas_user_id'))
                        ->where('sekolah_id', $tahunAjaran->sekolah_id)
                        ->whereHas('user', function (Builder $query): void {
                            $query->where('status', 'aktif')
                                ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'Wali Kelas'));
                        })
                        ->exists();

                    if (! $teacherExists) {
                        $validator->errors()->add('wali_kelas_user_id', 'Pilih wali kelas aktif yang terdaftar pada sekolah tersebut.');
                    }
                }
            },
        ];
    }
}
