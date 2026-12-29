<?php

namespace Tests\Feature\Assignment;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_only_the_users_active_rombel_and_students(): void
    {
        $data = $this->dashboardData();
        $student = Siswa::factory()->for($data['sekolah'])->create();
        $inactiveStudent = Siswa::factory()->for($data['sekolah'])->create();
        AnggotaRombel::factory()->for($data['rombel'])->for($student)->create();
        AnggotaRombel::factory()->for($data['rombel'])->for($inactiveStudent)->create([
            'status' => 'nonaktif',
        ]);

        $otherWali = User::factory()->create();
        $otherWali->assignRole('Wali Kelas');
        $otherAssignment = UserJabatan::factory()
            ->for($otherWali, 'user')
            ->for($data['jabatan'], 'jabatan')
            ->for($data['sekolah'])
            ->for($data['semester'])
            ->create();
        $otherRombel = Rombel::factory()
            ->for($data['sekolah'])
            ->for($data['kelas'])
            ->for($data['semester'])
            ->create([
                'nama_rombel' => '1-B',
                'user_jabatan_id' => $otherAssignment->id,
            ]);
        $otherStudent = Siswa::factory()->for($data['sekolah'])->create();
        AnggotaRombel::factory()->for($otherRombel)->for($otherStudent)->create();

        $oldYear = TahunAjaran::factory()->for($data['sekolah'])->create([
            'nama_tahun_ajaran' => '2025/2026',
            'status' => 'nonaktif',
        ]);
        $oldSemester = Semester::factory()->for($oldYear)->create([
            'nama_semester' => 'Genap',
            'status' => 'nonaktif',
        ]);
        $oldAssignment = UserJabatan::factory()
            ->for($data['wali'], 'user')
            ->for($data['jabatan'], 'jabatan')
            ->for($data['sekolah'])
            ->for($oldSemester)
            ->create();
        Rombel::factory()
            ->for($data['sekolah'])
            ->for($data['kelas'])
            ->for($oldSemester)
            ->create([
                'nama_rombel' => '1-C',
                'user_jabatan_id' => $oldAssignment->id,
            ]);

        $response = $this->actingAs($data['wali'])->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('Assignment.wali-kelas.dashboard')
            ->assertViewHas('totalRombels', 1)
            ->assertViewHas('totalStudents', 1)
            ->assertSee('Dashboard Wali Kelas')
            ->assertSee('Selamat datang di ruang kerja Wali Kelas')
            ->assertSee('1 rombel')
            ->assertSee('1 siswa aktif')
            ->assertSee('Menu Wali Kelas');
    }

    public function test_dashboard_reads_academic_period_from_the_wali_class_assignment(): void
    {
        $data = $this->dashboardData();
        $otherSchool = Sekolah::factory()->for($data['sekolah']->jenjang)->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create([
            'nama_tahun_ajaran' => '2027/2028',
            'status' => 'aktif',
        ]);
        $otherSemester = Semester::factory()->for($otherYear)->create([
            'nama_semester' => 'Genap',
            'status' => 'aktif',
        ]);
        $otherWali = User::factory()->create();
        $otherWali->assignRole('Wali Kelas');
        UserJabatan::factory()
            ->for($otherWali, 'user')
            ->for($data['jabatan'], 'jabatan')
            ->for($otherSchool)
            ->for($otherSemester)
            ->create();

        $this->actingAs($data['wali'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2026/2027')
            ->assertSee('Ganjil')
            ->assertDontSee('2027/2028')
            ->assertDontSee('Genap');
    }

    public function test_available_dashboard_actions_are_links_and_e_report_generation_is_active(): void
    {
        $data = $this->dashboardData();
        $data['rombel']->update(['status' => 'nonaktif']);

        $response = $this->actingAs($data['wali'])->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Belum ada rombel aktif yang ditugaskan')
            ->assertSee('Verifikasi Kelengkapan Nilai')
            ->assertSee(route('wali-kelas.data-nilai.index'))
            ->assertSee(route('wali-kelas.verifikasi-nilai.index'))
            ->assertSee(route('wali-kelas.absensi.index'))
            ->assertSee(route('wali-kelas.nilai-ekstrakurikuler.index'))
            ->assertSee(route('wali-kelas.prestasi.index'))
            ->assertSee('Input Absensi')
            ->assertSee('Nilai Ekstrakurikuler')
            ->assertSee('Data Prestasi Siswa')
            ->assertSee('Nilai Ekstrakurikuler')
            ->assertSee('Data Prestasi Siswa')
            ->assertSee('Input Sikap')
            ->assertSee('Catatan Wali Kelas')
            ->assertSee('Manual Rapor')
            ->assertSee('Generate e-Rapor')
            ->assertSee('href="'.route('wali-kelas.rapor-e.index').'"', false)
            ->assertDontSee('aria-disabled="true"', false)
            ->assertDontSee(route('siswa.index'), false);
    }

    /**
     * @return array{
     *     wali: User,
     *     sekolah: Sekolah,
     *     kelas: Kelas,
     *     semester: Semester,
     *     rombel: Rombel,
     *     jabatan: Jabatan
     * }
     */
    private function dashboardData(): array
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $jenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SD',
            'nama_jenjang' => 'SD',
        ]);
        $sekolah = Sekolah::factory()->for($jenjang)->create();
        $tahunAjaran = TahunAjaran::factory()->for($sekolah)->create([
            'nama_tahun_ajaran' => '2026/2027',
            'status' => 'aktif',
        ]);
        $semester = Semester::factory()->for($tahunAjaran)->create([
            'nama_semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $kelas = Kelas::factory()->for($jenjang)->create([
            'nama_kelas' => 'Kelas 1',
            'tingkat' => 1,
        ]);
        $wali = User::factory()->create([
            'nama' => 'Wali Dashboard',
        ]);
        $wali->assignRole('Wali Kelas');
        $jabatan = Jabatan::factory()->for($jenjang)->create([
            'nama_jabatan' => 'Wali Kelas',
        ]);
        $assignment = UserJabatan::factory()
            ->for($wali, 'user')
            ->for($jabatan, 'jabatan')
            ->for($sekolah)
            ->for($semester)
            ->create();
        $rombel = Rombel::factory()
            ->for($sekolah)
            ->for($kelas)
            ->for($semester)
            ->create([
                'nama_rombel' => '1-A',
                'user_jabatan_id' => $assignment->id,
            ]);

        return compact('wali', 'sekolah', 'kelas', 'semester', 'rombel', 'jabatan');
    }
}
