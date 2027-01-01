<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardService
{
    /**
     * @return array{
     *     jenjang: Jenjang|null,
     *     statistics: array<string, array{label: string, value: int|null, status: 'available'|'unavailable', description: string}>
     * }
     */
    public function jenjangOverview(User $user): array
    {
        $jenjang = $user->activeJenjangs()->first();

        if (! $jenjang instanceof Jenjang) {
            return [
                'jenjang' => null,
                'statistics' => [],
            ];
        }

        $hasSchoolSource = Schema::hasTable('sekolah')
            && Schema::hasColumn('sekolah', 'jenjang_id');
        $schoolCount = $hasSchoolSource
            ? DB::table('sekolah')->where('jenjang_id', $jenjang->getKey())->count()
            : null;

        $hasStudentSource = $hasSchoolSource
            && Schema::hasTable('siswa')
            && Schema::hasColumn('siswa', 'sekolah_id');
        $studentCount = $hasStudentSource
            ? DB::table('siswa')
                ->join('sekolah', 'sekolah.id', '=', 'siswa.sekolah_id')
                ->where('sekolah.jenjang_id', $jenjang->getKey())
                ->count('siswa.id')
            : null;

        $hasTeacherSource = $hasSchoolSource
            && Schema::hasTable('guru')
            && Schema::hasColumn('guru', 'sekolah_id');
        $teacherCount = $hasTeacherSource
            ? DB::table('guru')
                ->join('sekolah', 'sekolah.id', '=', 'guru.sekolah_id')
                ->where('sekolah.jenjang_id', $jenjang->getKey())
                ->count('guru.id')
            : null;

        return [
            'jenjang' => $jenjang,
            'statistics' => [
                'schools' => $this->jenjangMetric(
                    'Sekolah',
                    $schoolCount,
                    'Sekolah pada jenjang yang ditugaskan.'
                ),
                'teachers' => $this->jenjangMetric(
                    'Guru',
                    $teacherCount,
                    'Guru pada sekolah di jenjang Anda.'
                ),
                'students' => $this->jenjangMetric(
                    'Siswa',
                    $studentCount,
                    'Siswa pada sekolah di jenjang yang ditugaskan.'
                ),
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, value: int|null, status: 'available'|'unavailable'|'restricted', description: string}>
     */
    public function statistics(User $user): array
    {
        return [
            'users' => $this->metric($user, 'users.view', 'Total User', 'users'),
            'roles' => $this->metric($user, 'roles.view', 'Total Role', 'roles'),
            'positions' => $this->metric($user, 'positions.view', 'Jabatan', 'jabatan'),
            'levels' => $this->metric($user, 'levels.view', 'Jenjang', 'jenjang'),
            'teachers' => $this->metric($user, 'teachers.view', 'Guru', 'guru'),
            'students' => $this->metric($user, 'students.view', 'Siswa', 'siswa'),
        ];
    }

    /**
     * @return array<string, array{label: string, value: int|null, status: 'available'|'unavailable'|'restricted', description: string}>
     */
    public function yayasanStatistics(User $user): array
    {
        return [
            'schools' => $this->metric($user, 'schools.view', 'Sekolah', 'sekolah'),
            'teachers' => $this->metric($user, 'teachers.view', 'Guru', 'guru'),
            'students' => $this->metric($user, 'students.view', 'Siswa', 'siswa'),
            'grades' => $this->metric($user, 'grades.view', 'Nilai tersimpan', 'nilai'),
            'report_cards' => $this->metric($user, 'report-cards.view', 'Rapor', 'rapor'),
            'published_erapor' => $this->publishedEraporMetric($user),
        ];
    }

    /**
     * @return array{label: string, value: int|null, status: 'available'|'unavailable'|'restricted', description: string}
     */
    private function metric(User $user, string $permission, string $label, string $table): array
    {
        if (! $user->can($permission)) {
            return [
                'label' => $label,
                'value' => null,
                'status' => 'restricted',
                'description' => 'Akses untuk melihat data ini tidak tersedia.',
            ];
        }

        if (! Schema::hasTable($table)) {
            return [
                'label' => $label,
                'value' => null,
                'status' => 'unavailable',
                'description' => 'Belum tersedia pada database aktif.',
            ];
        }

        $value = match ($table) {
            'users' => User::query()->count(),
            'roles' => Role::query()->count(),
            default => DB::table($table)->count(),
        };

        return [
            'label' => $label,
            'value' => $value,
            'status' => 'available',
            'description' => 'Dihitung dari database aktif.',
        ];
    }

    /**
     * @return array{label: string, value: int|null, status: 'available'|'unavailable'|'restricted', description: string}
     */
    private function publishedEraporMetric(User $user): array
    {
        $label = 'e-Rapor terbit';

        if (! $user->can('report-cards.view')) {
            return [
                'label' => $label,
                'value' => null,
                'status' => 'restricted',
                'description' => 'Akses untuk melihat data ini tidak tersedia.',
            ];
        }

        $tables = [
            'rapor',
            'rapor_signature_awal',
            'rapor_persetujuan_kepsek',
            'rapor_penerbitan_erapor',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                return [
                    'label' => $label,
                    'value' => null,
                    'status' => 'unavailable',
                    'description' => 'Belum tersedia pada database aktif.',
                ];
            }
        }

        $value = DB::table('rapor')
            ->join('rapor_persetujuan_kepsek as approvals', function (JoinClause $join): void {
                $join->on('approvals.rapor_id', '=', 'rapor.id')
                    ->on('approvals.content_hash', '=', 'rapor.content_hash')
                    ->whereNull('approvals.revoked_at');
            })
            ->join(
                'rapor_penerbitan_erapor as publications',
                'publications.persetujuan_kepsek_id',
                '=',
                'approvals.id'
            )
            ->where('rapor.status', 'verified_by_wakakur')
            ->whereNotNull('rapor.content_hash')
            ->whereExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('rapor_signature_awal')
                    ->whereColumn('rapor_signature_awal.rapor_id', 'rapor.id')
                    ->whereNull('rapor_signature_awal.revoked_at');
            })
            ->distinct()
            ->count('rapor.id');

        return [
            'label' => $label,
            'value' => $value,
            'status' => 'available',
            'description' => 'Rapor dengan validasi dan penerbitan yang masih berlaku.',
        ];
    }

    /**
     * @return array{label: string, value: int|null, status: 'available'|'unavailable', description: string}
     */
    private function jenjangMetric(string $label, ?int $value, string $availableDescription): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'status' => $value === null ? 'unavailable' : 'available',
            'description' => $value === null
                ? 'Sumber data belum tersedia pada database aktif.'
                : $availableDescription,
        ];
    }
}
