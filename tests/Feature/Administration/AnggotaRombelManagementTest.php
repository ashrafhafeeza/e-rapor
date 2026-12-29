<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\Siswa;
use App\Domains\Administration\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaRombelManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_manage_roster_and_removed_students_keep_membership_history(): void
    {
        $data = $this->rosterData();

        $this->actingAs($data['waka'])
            ->get(route('rombel.anggota.index', $data['rombel']))
            ->assertOk()
            ->assertSee('Siswa Satu')
            ->assertSee('Siswa Dua');

        $this->actingAs($data['waka'])
            ->put(route('rombel.anggota.update', $data['rombel']), [
                'siswa_ids' => [$data['students'][0]->id, $data['students'][1]->id],
            ])
            ->assertRedirect(route('rombel.anggota.index', $data['rombel']));

        $this->assertDatabaseCount('anggota_rombel', 2);
        $membership = AnggotaRombel::query()
            ->where('rombel_id', $data['rombel']->id)
            ->where('siswa_id', $data['students'][0]->id)
            ->firstOrFail();

        $this->actingAs($data['waka'])
            ->put(route('rombel.anggota.update', $data['rombel']), ['siswa_ids' => []])
            ->assertRedirect(route('rombel.anggota.index', $data['rombel']));

        $this->assertDatabaseHas('anggota_rombel', [
            'id' => $membership->id,
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseCount('anggota_rombel', 2);

        $this->actingAs($data['waka'])
            ->put(route('rombel.update', $data['rombel']), [
                'kelas_id' => $data['class']->id,
                'tahun_ajaran_id' => $data['semester']->tahun_ajaran_id,
                'semester_id' => $data['semester']->id,
                'wali_kelas_user_id' => null,
                'nama_rombel' => 'VII-A Baru',
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors('nama_rombel');

        $this->assertDatabaseHas('rombel', [
            'id' => $data['rombel']->id,
            'nama_rombel' => 'VII-A',
        ]);
    }

    public function test_waka_cannot_assign_foreign_school_or_already_enrolled_students(): void
    {
        $data = $this->rosterData();
        $otherRombel = Rombel::factory()
            ->for($data['school'])
            ->for($data['class'])
            ->for($data['semester'])
            ->create(['nama_rombel' => 'VII-B']);
        $foreignSchool = Sekolah::factory()->for($data['jenjang'])->create();
        $foreignStudent = Siswa::factory()->for($foreignSchool)->create();

        $this->actingAs($data['waka'])
            ->put(route('rombel.anggota.update', $data['rombel']), [
                'siswa_ids' => [$foreignStudent->id],
            ])
            ->assertSessionHasErrors('siswa_ids');

        $this->actingAs($data['waka'])
            ->put(route('rombel.anggota.update', $data['rombel']), [
                'siswa_ids' => [$data['students'][0]->id],
            ])
            ->assertRedirect();

        $this->actingAs($data['waka'])
            ->put(route('rombel.anggota.update', $otherRombel), [
                'siswa_ids' => [$data['students'][0]->id],
            ])
            ->assertSessionHasErrors('siswa_ids');

        $this->assertDatabaseHas('anggota_rombel', [
            'rombel_id' => $data['rombel']->id,
            'siswa_id' => $data['students'][0]->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseMissing('anggota_rombel', [
            'rombel_id' => $otherRombel->id,
            'siswa_id' => $data['students'][0]->id,
        ]);
    }

    public function test_users_without_roster_permission_cannot_view_members(): void
    {
        $data = $this->rosterData();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('rombel.anggota.index', $data['rombel']))
            ->assertForbidden();
    }

    /**
     * @return array{
     *     jenjang: Jenjang,
     *     waka: User,
     *     school: Sekolah,
     *     semester: Semester,
     *     class: Kelas,
     *     rombel: Rombel,
     *     students: Collection<int, Siswa>
     * }
     */
    private function rosterData(): array
    {
        $this->seed([PermissionSeeder::class, RoleSeeder::class, RolePermissionSeeder::class]);
        $jenjang = Jenjang::factory()->create();
        $waka = User::factory()->create();
        $waka->assignRole('Waka Kurikulum');
        $waka->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
        $school = Sekolah::factory()->for($jenjang)->create();
        $tahunAjaran = TahunAjaran::factory()->for($school)->create();
        $semester = Semester::factory()->for($tahunAjaran)->create(['status' => 'aktif']);
        $class = Kelas::factory()->for($jenjang)->create();
        $rombel = Rombel::factory()
            ->for($school)
            ->for($class)
            ->for($semester)
            ->create(['nama_rombel' => 'VII-A']);
        $students = Siswa::factory()
            ->count(2)
            ->for($school)
            ->sequence(
                ['nama' => 'Siswa Satu'],
                ['nama' => 'Siswa Dua'],
            )
            ->create();

        return compact('jenjang', 'waka', 'school', 'semester', 'class', 'rombel', 'students');
    }
}
