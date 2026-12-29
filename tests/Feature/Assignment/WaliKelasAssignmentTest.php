<?php

namespace Tests\Feature\Assignment;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jabatan;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Administration\Models\UserJabatan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaliKelasAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_assign_a_wali_kelas_and_view_previous_period_history(): void
    {
        $data = $this->assignmentData();

        $this->actingAs($data['waka'])->get(route('penugasan-wali-kelas.index', [
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
        ]))->assertOk()
            ->assertSee('Riwayat penugasan (1)')
            ->assertSee('Guru Sebelumnya');

        $this->actingAs($data['waka'])->post(
            route('penugasan-wali-kelas.store', $data['rombel']),
            ['wali_kelas_user_id' => $data['guru']->user_id]
        )->assertRedirect(route('penugasan-wali-kelas.index', [
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
        ]));

        $currentAssignment = UserJabatan::query()
            ->where('user_id', $data['guru']->user_id)
            ->where('semester_id', $data['semester']->id)
            ->firstOrFail();

        $this->assertDatabaseHas('rombel', [
            'id' => $data['rombel']->id,
            'user_jabatan_id' => $currentAssignment->id,
        ]);
        $this->assertDatabaseHas('user_jabatan', [
            'id' => $currentAssignment->id,
            'jabatan_id' => $data['jabatan']->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($data['waka'])->get(route('penugasan-wali-kelas.index', [
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
        ]))->assertOk()
            ->assertSee('Guru Wali Kelas')
            ->assertSee('Riwayat penugasan (1)');
    }

    public function test_a_teacher_cannot_be_assigned_to_two_active_rombels_in_the_same_semester(): void
    {
        $data = $this->assignmentData();
        $otherRombel = Rombel::factory()->for($data['sekolah'])->for($data['kelas'])->for($data['semester'])->create([
            'nama_rombel' => 'I-B',
        ]);

        $this->actingAs($data['waka'])->post(
            route('penugasan-wali-kelas.store', $data['rombel']),
            ['wali_kelas_user_id' => $data['guru']->user_id]
        )->assertRedirect();

        $this->actingAs($data['waka'])->post(
            route('penugasan-wali-kelas.store', $otherRombel),
            ['wali_kelas_user_id' => $data['guru']->user_id]
        )->assertSessionHasErrors('wali_kelas_user_id');

        $this->assertDatabaseHas('rombel', [
            'id' => $otherRombel->id,
            'user_jabatan_id' => null,
        ]);
    }

    public function test_waka_cannot_assign_a_wali_kelas_from_another_jenjang(): void
    {
        $data = $this->assignmentData();
        $otherJenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'SMP',
        ]);
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create();
        $otherSemester = Semester::factory()->for($otherYear)->create();
        $otherClass = Kelas::factory()->for($otherJenjang)->create();
        $foreignRombel = Rombel::factory()->for($otherSchool)->for($otherClass)->for($otherSemester)->create();

        $this->actingAs($data['waka'])->post(
            route('penugasan-wali-kelas.store', $foreignRombel),
            ['wali_kelas_user_id' => $data['guru']->user_id]
        )->assertNotFound();
    }

    public function test_users_without_assignment_permission_are_forbidden(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $user = User::factory()->create();
        $user->assignRole('Yayasan');

        $this->actingAs($user)->get(route('penugasan-wali-kelas.index'))->assertForbidden();
    }

    /**
     * @return array{
     *     jenjang: Jenjang,
     *     waka: User,
     *     sekolah: Sekolah,
     *     kelas: Kelas,
     *     tahunAjaran: TahunAjaran,
     *     semester: Semester,
     *     rombel: Rombel,
     *     guru: Guru,
     *     jabatan: Jabatan
     * }
     */
    private function assignmentData(): array
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SD',
            'nama_jenjang' => 'SD',
        ]);
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
        $sekolah = Sekolah::factory()->for($jenjang)->create();
        $kelas = Kelas::factory()->for($jenjang)->create(['tingkat' => 1]);
        $previousYear = TahunAjaran::factory()->for($sekolah)->create([
            'nama_tahun_ajaran' => '2025/2026',
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2026-06-30',
        ]);
        $previousSemester = Semester::factory()->for($previousYear)->create([
            'nama_semester' => 'Ganjil',
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2025-12-31',
        ]);
        $tahunAjaran = TahunAjaran::factory()->for($sekolah)->create([
            'nama_tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-06-30',
            'status' => 'aktif',
        ]);
        $semester = Semester::factory()->for($tahunAjaran)->create([
            'nama_semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'aktif',
        ]);
        $jabatan = Jabatan::factory()->for($jenjang)->create(['nama_jabatan' => 'Wali Kelas']);

        $previousTeacher = User::factory()->create(['nama' => 'Guru Sebelumnya']);
        $previousJabatan = UserJabatan::factory()->for($previousTeacher, 'user')
            ->for($jabatan, 'jabatan')
            ->for($sekolah)
            ->for($previousSemester)
            ->create();
        Rombel::factory()->for($sekolah)->for($kelas)->for($previousSemester)->create([
            'nama_rombel' => 'I-A',
            'user_jabatan_id' => $previousJabatan->id,
        ]);

        $rombel = Rombel::factory()->for($sekolah)->for($kelas)->for($semester)->create([
            'nama_rombel' => 'I-A',
        ]);
        $teacherAccount = User::factory()->create([
            'nama' => 'Guru Wali Kelas',
            'status' => 'aktif',
        ]);
        $teacherAccount->assignRole('Wali Kelas');
        $guru = Guru::factory()->for($sekolah)->for($teacherAccount, 'user')->create([
            'nama' => 'Guru Wali Kelas',
        ]);

        return compact('jenjang', 'waka', 'sekolah', 'kelas', 'tahunAjaran', 'semester', 'rombel', 'guru', 'jabatan');
    }
}
