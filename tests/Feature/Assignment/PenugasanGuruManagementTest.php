<?php

namespace Tests\Feature\Assignment;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\KategoriMapel;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Assessment\Models\Nilai;
use App\Domains\Assignment\Models\MapelRombel;
use App\Domains\Assignment\Models\Mengajar;
use App\Domains\Assignment\Models\PenugasanGuru;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenugasanGuruManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_assign_a_teacher_to_a_subject_and_class_and_change_assignment_status(): void
    {
        $data = $this->assignmentData();

        $this->actingAs($data['waka'])->post(route('penugasan-guru.store'), [
            'guru_id' => $data['guru']->id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
            'rombel_id' => $data['rombel']->id,
            'mapel_id' => $data['mapel']->id,
            'status' => 'aktif',
        ])->assertRedirect(route('penugasan-guru.index', [
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
        ]));

        $penugasanGuru = PenugasanGuru::query()->firstOrFail();
        $mapelRombel = MapelRombel::query()->firstOrFail();
        $mengajar = Mengajar::query()->firstOrFail();

        $this->assertDatabaseHas('penugasan_guru', [
            'id' => $penugasanGuru->id,
            'guru_id' => $data['guru']->id,
            'sekolah_id' => $data['sekolah']->id,
            'semester_id' => $data['semester']->id,
            'status' => 'aktif',
        ]);
        $this->assertSame('2026-07-01', $penugasanGuru->tanggal_mulai->toDateString());
        $this->assertSame('2026-12-31', $penugasanGuru->tanggal_selesai->toDateString());
        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $mapelRombel->id,
            'mapel_id' => $data['mapel']->id,
            'rombel_id' => $data['rombel']->id,
            'semester_id' => $data['semester']->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('mengajar', [
            'id' => $mengajar->id,
            'penugasan_guru_id' => $penugasanGuru->id,
            'mapel_rombel_id' => $mapelRombel->id,
            'status' => 'aktif',
        ]);

        $this->actingAs($data['waka'])
            ->patch(route('mengajar.status', $mengajar), ['status' => 'nonaktif'])
            ->assertRedirect(route('penugasan-guru.index'));

        $this->assertDatabaseHas('mengajar', ['id' => $mengajar->id, 'status' => 'nonaktif']);
        $this->assertDatabaseHas('penugasan_guru', ['id' => $penugasanGuru->id, 'status' => 'nonaktif']);
        $this->assertDatabaseHas('mapel_rombel', ['id' => $mapelRombel->id, 'status' => 'nonaktif']);

        $this->actingAs($data['waka'])->put(route('rombel.update', $data['rombel']), [
            'kelas_id' => $data['rombel']->kelas_id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
            'wali_kelas_user_id' => null,
            'nama_rombel' => 'I-A Baru',
            'status' => 'aktif',
        ])->assertSessionHasErrors('nama_rombel');

        $this->actingAs($data['waka'])
            ->delete(route('rombel.destroy', $data['rombel']))
            ->assertSessionHasErrors('rombel');
        $this->assertModelExists($data['rombel']);
    }

    public function test_waka_can_read_and_edit_teacher_subject_assignment(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $newMapel = Mapel::factory()
            ->for(KategoriMapel::query()->findOrFail($data['mapel']->kategori_mapel_id))
            ->create();

        $this->actingAs($data['waka'])
            ->get(route('penugasan-guru.index'))
            ->assertOk()
            ->assertSee('Tambah Penugasan')
            ->assertSee('Ubah penugasan')
            ->assertSee('Hapus penugasan');

        $this->actingAs($data['waka'])
            ->put(route('mengajar.update', $mengajar), [
                'guru_id' => $data['guru']->id,
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
                'rombel_id' => $data['rombel']->id,
                'mapel_id' => $newMapel->id,
                'status' => 'aktif',
            ])
            ->assertRedirect(route('penugasan-guru.index', [
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
            ]));

        $newMapelRombel = MapelRombel::query()
            ->where('mapel_id', $newMapel->id)
            ->where('rombel_id', $data['rombel']->id)
            ->firstOrFail();

        $this->assertDatabaseHas('mengajar', [
            'id' => $mengajar->id,
            'mapel_rombel_id' => $newMapelRombel->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $mengajar->mapel_rombel_id,
            'status' => 'nonaktif',
        ]);
    }

    public function test_waka_can_edit_assignment_when_its_master_records_are_inactive(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $data['guru']->user->update(['status' => 'nonaktif']);
        $data['rombel']->update(['status' => 'nonaktif']);
        $data['mapel']->update(['status' => 'nonaktif']);

        $this->actingAs($data['waka'])
            ->get(route('penugasan-guru.index'))
            ->assertOk()
            ->assertSee('data-status="nonaktif"', false);

        $this->actingAs($data['waka'])
            ->put(route('mengajar.update', $mengajar), [
                'guru_id' => $data['guru']->id,
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
                'rombel_id' => $data['rombel']->id,
                'mapel_id' => $data['mapel']->id,
                'status' => 'nonaktif',
            ])
            ->assertRedirect(route('penugasan-guru.index', [
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
            ]));

        $this->assertDatabaseHas('mengajar', [
            'id' => $mengajar->id,
            'status' => 'nonaktif',
        ]);
    }

    public function test_waka_can_delete_assignment_without_academic_history(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $penugasanGuru = $mengajar->penugasanGuru;
        $mapelRombel = $mengajar->mapelRombel;

        $this->actingAs($data['waka'])
            ->delete(route('mengajar.destroy', $mengajar))
            ->assertRedirect(route('penugasan-guru.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('mengajar', ['id' => $mengajar->id]);
        $this->assertDatabaseHas('penugasan_guru', [
            'id' => $penugasanGuru->id,
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('mapel_rombel', [
            'id' => $mapelRombel->id,
            'status' => 'nonaktif',
        ]);
    }

    public function test_waka_cannot_delete_assignment_with_academic_history(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $this->createAcademicHistory('nilai', $mengajar);

        $this->actingAs($data['waka'])
            ->delete(route('mengajar.destroy', $mengajar))
            ->assertRedirect(route('penugasan-guru.index'))
            ->assertSessionHasErrors([
                'mengajar' => 'Penugasan tidak dapat dihapus karena sudah digunakan oleh data akademik.',
            ]);

        $this->assertModelExists($mengajar);
    }

    public function test_waka_cannot_change_assignment_context_with_academic_history(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $this->createAcademicHistory('nilai', $mengajar);
        $newMapel = Mapel::factory()
            ->for(KategoriMapel::query()->findOrFail($data['mapel']->kategori_mapel_id))
            ->create();

        $this->actingAs($data['waka'])
            ->put(route('mengajar.update', $mengajar), [
                'guru_id' => $data['guru']->id,
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
                'rombel_id' => $data['rombel']->id,
                'mapel_id' => $newMapel->id,
                'status' => 'aktif',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('mengajar');

        $this->assertDatabaseHas('mengajar', [
            'id' => $mengajar->id,
            'mapel_rombel_id' => $mengajar->mapel_rombel_id,
        ]);
    }

    public function test_waka_sees_add_button_when_reference_data_is_missing(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        $this->actingAs($waka)
            ->get(route('penugasan-guru.index'))
            ->assertOk()
            ->assertSee('Tambah Penugasan')
            ->assertSee('Lengkapi data guru');
    }

    public function test_waka_cannot_assign_a_teacher_to_another_school_year(): void
    {
        $data = $this->assignmentData();
        $otherSchool = Sekolah::factory()->for($data['jenjang'])->create();
        $otherYear = TahunAjaran::factory()->for($otherSchool)->create([
            'nama_tahun_ajaran' => '2027/2028',
        ]);
        $otherSemester = Semester::factory()->for($otherYear)->create([
            'nama_semester' => 'Ganjil',
            'tanggal_mulai' => '2027-07-01',
            'tanggal_selesai' => '2027-12-31',
        ]);

        $this->actingAs($data['waka'])->post(route('penugasan-guru.store'), [
            'guru_id' => $data['guru']->id,
            'tahun_ajaran_id' => $otherYear->id,
            'semester_id' => $otherSemester->id,
            'rombel_id' => $data['rombel']->id,
            'mapel_id' => $data['mapel']->id,
            'status' => 'aktif',
        ])->assertSessionHasErrors('tahun_ajaran_id');

        $this->assertDatabaseCount('penugasan_guru', 0);
        $this->assertDatabaseCount('mapel_rombel', 0);
        $this->assertDatabaseCount('mengajar', 0);
    }

    public function test_waka_cannot_assign_a_mapel_from_another_jenjang(): void
    {
        $data = $this->assignmentData();
        $otherJenjang = Jenjang::factory()->create([
            'kode_jenjang' => 'SMP',
            'nama_jenjang' => 'SMP',
        ]);
        $otherCategory = KategoriMapel::factory()->for($otherJenjang)->create();
        $foreignMapel = Mapel::factory()->for($otherCategory)->create();

        $this->actingAs($data['waka'])->post(route('penugasan-guru.store'), [
            'guru_id' => $data['guru']->id,
            'tahun_ajaran_id' => $data['tahunAjaran']->id,
            'semester_id' => $data['semester']->id,
            'rombel_id' => $data['rombel']->id,
            'mapel_id' => $foreignMapel->id,
            'status' => 'aktif',
        ])->assertNotFound();

        $this->assertDatabaseCount('penugasan_guru', 0);
        $this->assertDatabaseCount('mengajar', 0);
    }

    public function test_waka_cannot_edit_assignment_from_unassigned_jenjang(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $otherJenjang = Jenjang::factory()->create();
        $otherWaka = $this->createWakaForJenjang($otherJenjang);

        $this->actingAs($otherWaka)
            ->put(route('mengajar.update', $mengajar), [
                'guru_id' => $data['guru']->id,
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
                'rombel_id' => $data['rombel']->id,
                'mapel_id' => $data['mapel']->id,
                'status' => 'nonaktif',
            ])
            ->assertNotFound();

        $this->assertModelExists($mengajar);
    }

    public function test_waka_cannot_delete_assignment_from_unassigned_jenjang(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $otherJenjang = Jenjang::factory()->create();
        $otherWaka = $this->createWakaForJenjang($otherJenjang);

        $this->actingAs($otherWaka)
            ->delete(route('mengajar.destroy', $mengajar))
            ->assertNotFound();

        $this->assertModelExists($mengajar);
    }

    public function test_waka_cannot_update_teacher_assignment_with_missing_fields(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);

        $this->actingAs($data['waka'])
            ->put(route('mengajar.update', $mengajar), [])
            ->assertRedirect()
            ->assertSessionHasErrors(['guru_id', 'tahun_ajaran_id', 'semester_id', 'rombel_id', 'mapel_id', 'status']);

        $this->assertModelExists($mengajar);
    }

    public function test_users_without_assignment_permission_are_forbidden(): void
    {
        $data = $this->assignmentData();
        $mengajar = $this->createTeacherAssignment($data);
        $user = User::factory()->create();
        $user->assignRole('Yayasan');

        $this->actingAs($user)->get(route('penugasan-guru.index'))->assertForbidden();
        $this->actingAs($user)->post(route('penugasan-guru.store'))->assertForbidden();
        $this->actingAs($user)->put(route('mengajar.update', $mengajar), [])->assertForbidden();
        $this->actingAs($user)->delete(route('mengajar.destroy', $mengajar))->assertForbidden();
        $this->assertModelExists($mengajar);
    }

    /**
     * @return array{
     *     jenjang: Jenjang,
     *     waka: User,
     *     sekolah: Sekolah,
     *     tahunAjaran: TahunAjaran,
     *     semester: Semester,
     *     rombel: Rombel,
     *     mapel: Mapel,
     *     guru: Guru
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
        $kelas = Kelas::factory()->for($jenjang)->create(['tingkat' => 1]);
        $rombel = Rombel::factory()->for($sekolah)->for($kelas)->for($semester)->create([
            'nama_rombel' => 'I-A',
        ]);
        $kategoriMapel = KategoriMapel::factory()->for($jenjang)->create();
        $mapel = Mapel::factory()->for($kategoriMapel)->create();

        $teacherAccount = User::factory()->create(['status' => 'aktif']);
        $teacherAccount->assignRole('Guru Mapel');
        $guru = Guru::factory()->for($sekolah)->for($teacherAccount, 'user')->create();

        return compact('jenjang', 'waka', 'sekolah', 'tahunAjaran', 'semester', 'rombel', 'mapel', 'guru');
    }

    /**
     * @param  array{
     *     waka: User,
     *     tahunAjaran: TahunAjaran,
     *     semester: Semester,
     *     rombel: Rombel,
     *     mapel: Mapel,
     *     guru: Guru
     * }  $data
     */
    private function createTeacherAssignment(array $data): Mengajar
    {
        $this->actingAs($data['waka'])
            ->post(route('penugasan-guru.store'), [
                'guru_id' => $data['guru']->id,
                'tahun_ajaran_id' => $data['tahunAjaran']->id,
                'semester_id' => $data['semester']->id,
                'rombel_id' => $data['rombel']->id,
                'mapel_id' => $data['mapel']->id,
                'status' => 'aktif',
            ])
            ->assertRedirect();

        return Mengajar::query()->with(['penugasanGuru', 'mapelRombel'])->firstOrFail();
    }

    private function createAcademicHistory(string $table, Mengajar $mengajar): void
    {
        $rombel = $mengajar->mapelRombel->rombel;
        $siswa = Siswa::factory()->for($rombel->sekolah)->create();
        $anggotaRombel = AnggotaRombel::factory()
            ->for($rombel)
            ->for($siswa)
            ->create();

        Nilai::factory()->create([
            'mengajar_id' => $mengajar->getKey(),
            'anggota_rombel_id' => $anggotaRombel->getKey(),
        ]);
    }

    private function createWakaForJenjang(Jenjang $jenjang): User
    {
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $waka;
    }
}
