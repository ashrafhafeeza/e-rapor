<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\UserJabatan;
use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Attendance\Models\Absensi;
use App\Domains\ReportCard\Models\PengaturanRapor;
use App\Domains\ReportCard\Models\Rapor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCardSnapshotBuilder
{
    /**
     * @var array<int, list<array{id: int, nama: string, bobot: string}>>
     */
    private array $componentsByJenjang = [];

    /**
     * @var array<string, list<array{
     *     mapel_id: int,
     *     mapel_jenjang_id: int,
     *     nama: string,
     *     status: string,
     *     nilai_kkm: ?string,
     *     status_kkm: string,
     *     assignments: list<array{id: int}>
     * }>>
     */
    private array $subjectContexts = [];

    /**
     * @var array<int, ?array{
     *     nama_kepala_sekolah: string,
     *     nip_kepala_sekolah: ?string,
     *     tempat_terbit: string,
     *     tanggal_terbit: string,
     *     logo_rapor: ?string
     * }>
     */
    private array $settingsBySchool = [];

    /**
     * @return array{
     *     jenjang: array{id: int, kode: string, nama: string},
     *     member_status: string,
     *     student: array{
     *         id: int, sekolah_id: int, nama: string, nis: ?string, nisn: ?string,
     *         jenis_kelamin: string, tempat_lahir: ?string, tanggal_lahir: ?string,
     *         agama: ?string, status: string
     *     },
     *     rombel: array{id: int, nama: string, kelas_id: int, nama_kelas: string, tingkat: int, status: string},
     *     school: array{id: int, jenjang_id: int, nama: string},
     *     semester: array{id: int, nama: string, tahun_ajaran: string, tanggal_mulai: string, tanggal_selesai: string},
     *     settings: ?array{
     *         nama_kepala_sekolah: string, nip_kepala_sekolah: ?string,
     *         tempat_terbit: string, tanggal_terbit: string, logo_rapor: ?string
     *     },
     *     attendance: ?array{sakit: int, izin: int, alpa: int, total_hadir: int},
     *     wali_report?: array{
     *         predikat_spiritual: ?string, deskripsi_spiritual: ?string,
     *         predikat_sosial: ?string, deskripsi_sosial: ?string, catatan_wali: ?string,
     *         status_kenaikan: ?string, kelas_tujuan: ?string
     *     },
     *     subjects: list<array{
     *         mapel_id: int,
     *         mapel_jenjang_id: int,
     *         nama: string,
     *         status: string,
     *         nilai_kkm: ?string,
     *         status_kkm: string,
     *         components: list<array{id: int, nama: string, bobot: string}>,
     *         assignments: list<array{id: int, grades: list<array{component_id: int, value: string}>}>
     *     }>
     * }
     */
    public function build(AnggotaRombel $member, ?Rapor $rapor = null): array
    {
        $member->loadMissing([
            'siswa',
            'rombel.kelas.jenjang',
            'rombel.sekolah',
            'rombel.semester.tahunAjaran',
        ]);

        $rombel = $member->rombel;
        $jenjang = $rombel->kelas->jenjang;
        $semester = $rombel->semester;
        $school = $rombel->sekolah;
        $components = $this->componentsFor((int) $jenjang->getKey());
        $subjectContexts = $this->subjectContextsFor($rombel, $semester);
        $assignmentIds = collect($subjectContexts)
            ->flatMap(fn (array $subject): array => array_column($subject['assignments'], 'id'))
            ->unique()
            ->values();
        $gradesByAssignment = $assignmentIds->isEmpty()
            ? collect()
            : Nilai::query()
                ->with([
                    'detailNilai' => fn (HasMany $query) => $query
                        ->orderBy('komponen_penilaian_id'),
                ])
                ->where('anggota_rombel_id', $member->getKey())
                ->whereIn('mengajar_id', $assignmentIds)
                ->get()
                ->keyBy('mengajar_id');
        $subjects = collect($subjectContexts)
            ->map(function (array $subject) use ($components, $gradesByAssignment): array {
                $assignments = array_map(function (array $assignment) use ($gradesByAssignment): array {
                    $grade = $gradesByAssignment->get($assignment['id']);

                    return [
                        'id' => $assignment['id'],
                        'grades' => $grade?->detailNilai
                            ->map(fn ($detail): array => [
                                'component_id' => (int) $detail->komponen_penilaian_id,
                                'value' => (string) $detail->nilai,
                            ])
                            ->all() ?? [],
                    ];
                }, $subject['assignments']);

                return [
                    'mapel_id' => $subject['mapel_id'],
                    'mapel_jenjang_id' => $subject['mapel_jenjang_id'],
                    'nama' => $subject['nama'],
                    'status' => $subject['status'],
                    'nilai_kkm' => $subject['nilai_kkm'],
                    'status_kkm' => $subject['status_kkm'],
                    'components' => $components,
                    'assignments' => $assignments,
                ];
            })
            ->all();
        $settings = $this->settingsForSchool((int) $school->getKey());
        $attendance = Absensi::query()
            ->where('anggota_rombel_id', $member->getKey())
            ->where('semester_id', $semester->getKey())
            ->first();

        $snapshot = [
            'jenjang' => [
                'id' => (int) $jenjang->getKey(),
                'kode' => strtoupper(trim($jenjang->kode_jenjang)),
                'nama' => $jenjang->nama_jenjang,
            ],
            'member_status' => $member->status,
            'student' => [
                'id' => (int) $member->siswa->getKey(),
                'sekolah_id' => (int) $member->siswa->sekolah_id,
                'nama' => $member->siswa->nama,
                'nis' => $member->siswa->nis,
                'nisn' => $member->siswa->nisn,
                'jenis_kelamin' => $member->siswa->jenis_kelamin,
                'tempat_lahir' => $member->siswa->tempat_lahir,
                'tanggal_lahir' => $member->siswa->tanggal_lahir?->toDateString(),
                'agama' => $member->siswa->agama,
                'status' => $member->siswa->status,
            ],
            'rombel' => [
                'id' => (int) $rombel->getKey(),
                'nama' => $rombel->nama_rombel,
                'kelas_id' => (int) $rombel->kelas->getKey(),
                'nama_kelas' => $rombel->kelas->nama_kelas,
                'tingkat' => (int) $rombel->kelas->tingkat,
                'status' => $rombel->status,
            ],
            'school' => [
                'id' => (int) $school->getKey(),
                'jenjang_id' => (int) $school->jenjang_id,
                'nama' => $school->nama_sekolah,
            ],
            'semester' => [
                'id' => (int) $semester->getKey(),
                'nama' => $semester->nama_semester,
                'tahun_ajaran' => $semester->tahunAjaran->nama_tahun_ajaran,
                'tanggal_mulai' => $semester->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $semester->tanggal_selesai->toDateString(),
            ],
            'settings' => $settings,
            'attendance' => $attendance === null ? null : [
                'sakit' => (int) $attendance->sakit,
                'izin' => (int) $attendance->izin,
                'alpa' => (int) $attendance->alpa,
                'total_hadir' => (int) $attendance->total_hadir,
            ],
            'subjects' => $subjects,
        ];

        if (
            $rapor !== null
            && (
                $rapor->predikat_spiritual !== null
                || $rapor->deskripsi_spiritual !== null
                || $rapor->predikat_sosial !== null
                || $rapor->deskripsi_sosial !== null
                || $rapor->catatan_wali !== null
                || $rapor->status_kenaikan !== null
                || $rapor->kelas_tujuan !== null
            )
        ) {
            $snapshot['wali_report'] = [
                'predikat_spiritual' => $rapor->predikat_spiritual,
                'deskripsi_spiritual' => $rapor->deskripsi_spiritual,
                'predikat_sosial' => $rapor->predikat_sosial,
                'deskripsi_sosial' => $rapor->deskripsi_sosial,
                'catatan_wali' => $rapor->catatan_wali,
                'status_kenaikan' => $rapor->status_kenaikan,
                'kelas_tujuan' => $rapor->kelas_tujuan,
            ];
        }

        return $snapshot;
    }

    /**
     * @return list<array{id: int, nama: string, bobot: string}>
     */
    private function componentsFor(int $jenjangId): array
    {
        if (! array_key_exists($jenjangId, $this->componentsByJenjang)) {
            $this->componentsByJenjang[$jenjangId] = KomponenPenilaian::query()
                ->where('jenjang_id', $jenjangId)
                ->orderBy('id')
                ->get()
                ->map(fn (KomponenPenilaian $component): array => [
                    'id' => (int) $component->getKey(),
                    'nama' => $component->nama_komponen,
                    'bobot' => (string) $component->bobot,
                ])
                ->all();
        }

        return $this->componentsByJenjang[$jenjangId];
    }

    /**
     * @return list<array{
     *     mapel_id: int,
     *     mapel_jenjang_id: int,
     *     nama: string,
     *     status: string,
     *     nilai_kkm: ?string,
     *     status_kkm: string,
     *     assignments: list<array{id: int}>
     * }>
     */
    private function subjectContextsFor(
        Rombel $rombel,
        Semester $semester
    ): array {
        $cacheKey = $rombel->getKey().':'.$semester->getKey();

        if (array_key_exists($cacheKey, $this->subjectContexts)) {
            return $this->subjectContexts[$cacheKey];
        }

        $mapelRombels = MapelRombel::query()
            ->with('mapel')
            ->where('rombel_id', $rombel->getKey())
            ->where('semester_id', $semester->getKey())
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();
        $assignmentsBySubject = $mapelRombels->isEmpty()
            ? collect()
            : Mengajar::query()
                ->with('penugasanGuru')
                ->whereIn('mapel_rombel_id', $mapelRombels->modelKeys())
                ->where('status', 'aktif')
                ->whereHas('penugasanGuru', fn (Builder $query) => $query
                    ->where('status', 'aktif')
                    ->where('sekolah_id', $rombel->sekolah_id)
                    ->where('semester_id', $semester->getKey()))
                ->orderBy('id')
                ->get()
                ->groupBy('mapel_rombel_id');

        $this->subjectContexts[$cacheKey] = $mapelRombels
            ->map(function (MapelRombel $mapelRombel) use ($assignmentsBySubject): array {
                return [
                    'mapel_id' => (int) $mapelRombel->mapel_id,
                    'mapel_jenjang_id' => (int) $mapelRombel->mapel->jenjang_id,
                    'nama' => $mapelRombel->mapel->nama_mapel,
                    'status' => $mapelRombel->mapel->status,
                    'nilai_kkm' => $mapelRombel->nilai_kkm === null
                        ? null
                        : (string) $mapelRombel->nilai_kkm,
                    'status_kkm' => $mapelRombel->status_kkm,
                    'assignments' => $assignmentsBySubject
                        ->get($mapelRombel->getKey(), collect())
                        ->map(fn (Mengajar $assignment): array => [
                            'id' => (int) $assignment->getKey(),
                        ])
                        ->all(),
                ];
            })
            ->all();

        return $this->subjectContexts[$cacheKey];
    }

    /**
     * @return ?array{
     *     nama_kepala_sekolah: string,
     *     nip_kepala_sekolah: ?string,
     *     tempat_terbit: string,
     *     tanggal_terbit: string,
     *     logo_rapor: ?string
     * }
     */
    private function settingsForSchool(int $schoolId): ?array
    {
        if (! array_key_exists($schoolId, $this->settingsBySchool)) {
            $settings = PengaturanRapor::query()
                ->where('sekolah_id', $schoolId)
                ->first();

            $principalAssignment = UserJabatan::query()
                ->with(['user.guru', 'jabatan'])
                ->where('sekolah_id', $schoolId)
                ->where('status', 'aktif')
                ->whereHas('jabatan', fn (Builder $position) => $position
                    ->where('nama_jabatan', 'Kepala Sekolah'))
                ->whereHas('user.roles', fn (Builder $roles) => $roles
                    ->where('name', 'Kepsek'))
                ->latest('id')
                ->first();
            $principalGuru = $principalAssignment?->user?->guru;
            $principalName = $principalGuru === null
                ? null
                : implode(' ', array_filter([
                    $principalGuru->gelar_depan,
                    $principalGuru->nama,
                    $principalGuru->gelar_belakang,
                ], fn (?string $value): bool => filled($value)));

            $this->settingsBySchool[$schoolId] = $settings === null ? null : [
                'nama_kepala_sekolah' => $principalName ?? $settings->nama_kepala_sekolah,
                'nip_kepala_sekolah' => $principalGuru?->nip ?? $settings->nip_kepala_sekolah,
                'tempat_terbit' => $settings->tempat_terbit,
                'tanggal_terbit' => $settings->tanggal_terbit->toDateString(),
                'logo_rapor' => $settings->logo_rapor,
            ];
        }

        return $this->settingsBySchool[$schoolId];
    }
}
