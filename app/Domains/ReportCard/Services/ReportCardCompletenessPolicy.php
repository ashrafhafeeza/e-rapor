<?php

namespace App\Domains\ReportCard\Services;

use App\Domains\ReportCard\PredikatSikap;

class ReportCardCompletenessPolicy
{
    private const SUPPORTED_LEVELS = [
        'SD' => 'SD',
        'SMP' => 'SMP',
        'SMA' => 'SMA',
        'SMK' => 'SMK',
    ];

    /**
     * @param  array{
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
     *     wali_report?: ?array{
     *         predikat_spiritual: ?string, deskripsi_spiritual: ?string,
     *         predikat_sosial: ?string, deskripsi_sosial: ?string, catatan_wali: ?string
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
     * }  $snapshot
     * @return list<string>
     */
    public function missingRequirements(array $snapshot): array
    {
        $jenjangCode = $snapshot['jenjang']['kode'];

        if (! array_key_exists($jenjangCode, self::SUPPORTED_LEVELS)) {
            return ['Jenjang '.$snapshot['jenjang']['nama'].' belum didukung untuk Validasi Awal.'];
        }

        $issues = [];

        if (
            trim($snapshot['student']['nama']) === ''
            || (
                blank($snapshot['student']['nis'])
                && blank($snapshot['student']['nisn'])
            )
            || trim($snapshot['student']['jenis_kelamin']) === ''
        ) {
            $issues[] = 'Identitas siswa (nama, NIS atau NISN, dan jenis kelamin) belum lengkap.';
        }

        if (
            $snapshot['member_status'] !== 'aktif'
            || $snapshot['student']['status'] !== 'aktif'
            || $snapshot['rombel']['status'] !== 'aktif'
        ) {
            $issues[] = 'Siswa dan rombel harus berstatus aktif untuk Validasi Awal.';
        }

        if (
            $snapshot['student']['sekolah_id'] !== $snapshot['school']['id']
            || $snapshot['school']['jenjang_id'] !== $snapshot['jenjang']['id']
        ) {
            $issues[] = 'Identitas siswa, rombel, dan sekolah tidak berada pada konteks yang sama.';
        }

        if (
            $snapshot['settings'] === null
            || blank($snapshot['settings']['nama_kepala_sekolah'])
            || blank($snapshot['settings']['tempat_terbit'])
            || blank($snapshot['settings']['tanggal_terbit'])
        ) {
            $issues[] = 'Pengaturan rapor sekolah belum tersedia.';
        }

        if ($snapshot['attendance'] === null) {
            $issues[] = 'Rekap absensi siswa untuk semester ini belum tersedia.';
        }

        $waliReport = $snapshot['wali_report'] ?? null;

        if (
            $waliReport === null
            || PredikatSikap::tryFrom((string) ($waliReport['predikat_spiritual'] ?? '')) === null
            || blank($waliReport['deskripsi_spiritual'] ?? null)
        ) {
            $issues[] = 'Predikat dan deskripsi Sikap Spiritual belum lengkap.';
        }

        if (
            $waliReport === null
            || PredikatSikap::tryFrom((string) ($waliReport['predikat_sosial'] ?? '')) === null
            || blank($waliReport['deskripsi_sosial'] ?? null)
        ) {
            $issues[] = 'Predikat dan deskripsi Sikap Sosial belum lengkap.';
        }

        if (blank($waliReport['catatan_wali'] ?? null)) {
            $issues[] = 'Catatan Wali Kelas belum diisi.';
        }

        if ($snapshot['subjects'] === []) {
            $issues[] = 'Belum ada mata pelajaran aktif untuk rombel dan semester ini.';
        }

        foreach ($snapshot['subjects'] as $subject) {
            $subjectLabel = $subject['nama'];

            if ($subject['status'] !== 'aktif') {
                $issues[] = 'Mata pelajaran '.$subjectLabel.' tidak aktif.';
            }

            if ($subject['mapel_jenjang_id'] !== $snapshot['jenjang']['id']) {
                $issues[] = 'Mata pelajaran '.$subjectLabel.' tidak sesuai dengan jenjang rombel.';
            }

            if ($subject['components'] === []) {
                $issues[] = 'Komponen penilaian '.$subjectLabel.' belum dikonfigurasi.';
            } else {
                $weightTotal = array_sum(array_map(
                    fn (array $component): int => (int) round((float) $component['bobot'] * 100),
                    $subject['components']
                ));

                if ($weightTotal !== 10000) {
                    $issues[] = 'Total bobot komponen '.$subjectLabel.' harus tepat 100%.';
                }
            }

            if ($subject['status_kkm'] !== 'aktif' || $subject['nilai_kkm'] === null) {
                $issues[] = 'KKM '.$subjectLabel.' belum aktif atau belum diatur.';
            }

            if ($subject['assignments'] === []) {
                $issues[] = 'Guru untuk mata pelajaran '.$subjectLabel.' belum ditugaskan secara aktif.';

                continue;
            }

            $componentIds = array_column($subject['components'], 'id');

            foreach ($subject['assignments'] as $assignment) {
                $gradeIds = array_column($assignment['grades'], 'component_id');
                $hasEveryComponent = $componentIds !== []
                    && array_diff($componentIds, $gradeIds) === []
                    && array_diff($gradeIds, $componentIds) === [];

                if (! $hasEveryComponent) {
                    $issues[] = 'Nilai '.$subjectLabel.' belum lengkap untuk seluruh komponen penilaian.';
                }

                foreach ($assignment['grades'] as $grade) {
                    if (
                        ! is_numeric($grade['value'])
                        || (float) $grade['value'] < 0
                        || (float) $grade['value'] > 100
                    ) {
                        $issues[] = 'Nilai '.$subjectLabel.' harus berada pada rentang 0 sampai 100.';
                    }
                }
            }
        }

        return array_values(array_unique($issues));
    }
}
