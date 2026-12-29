<?php

namespace Tests\Feature\Administration;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use App\Domains\Administration\Models\TahunAjaran;
use App\Domains\Assignment\Models\PenugasanGuru;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_guru_in_assigned_jenjang_and_crud_popouts(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.create', 'teachers.update', 'teachers.delete');
        $school = Sekolah::factory()->for($jenjang)->create();
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create();
        Guru::factory()->for($school)->create(['nama' => 'Guru Terjangkau']);
        Guru::factory()->for($otherSchool)->create(['nama' => 'Guru Rahasia']);

        $this->actingAs($user)->get(route('guru.index'))
            ->assertOk()
            ->assertSee('Guru Terjangkau')
            ->assertDontSee('Guru Rahasia')
            ->assertSee('id="teacherFormModal"', false)
            ->assertSee('id="deleteTeacherModal"', false);
    }

    public function test_user_with_view_permission_can_open_teacher_details_popout(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view');
        $school = Sekolah::factory()->for($jenjang)->create();
        $account = User::factory()->create([
            'username' => 'guru.detail',
            'email' => 'akun.guru@example.test',
        ]);
        $guru = Guru::factory()->for($school)->for($account)->create([
            'nama' => 'Guru Detail',
            'nip' => '19870002',
            'email' => 'guru.detail@example.test',
            'pendidikan_terakhir' => 'S1 Pendidikan',
        ]);

        $this->actingAs($user)
            ->get(route('guru.index'))
            ->assertOk()
            ->assertSee('Detail Guru')
            ->assertSee('Lihat detail Guru Detail')
            ->assertSee('19870002')
            ->assertSee('guru.detail@example.test')
            ->assertSee('S1 Pendidikan')
            ->assertDontSee('data-bs-target="#teacherFormModal" data-mode="edit"', false);
    }

    public function test_teacher_details_popout_escapes_untrusted_profile_text(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view');
        $school = Sekolah::factory()->for($jenjang)->create();
        Guru::factory()->for($school)->create([
            'nama' => "<script>alert('x')</script>",
        ]);

        $this->actingAs($user)
            ->get(route('guru.index'))
            ->assertOk()
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertSee('\u003Cscript\u003E', false);
    }

    public function test_admin_can_create_and_update_guru_profile_with_eligible_account(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.create', 'teachers.update');
        $school = Sekolah::factory()->for($jenjang)->create();
        $account = User::factory()->create();
        $account->assignRole('Guru Mapel');

        $this->actingAs($user)->post(route('guru.store'), [
            'user_id' => $account->id,
            'sekolah_id' => $school->id,
            'nama' => 'Nama Guru',
            'jenis_kelamin' => 'P',
            'nip' => '19870001',
        ])->assertRedirect(route('guru.index'));

        $guru = Guru::query()->where('user_id', $account->id)->firstOrFail();
        $this->assertDatabaseHas('guru', [
            'id' => $guru->id,
            'sekolah_id' => $school->id,
            'nama' => 'Nama Guru',
        ]);

        $this->actingAs($user)->put(route('guru.update', $guru), [
            'user_id' => $account->id,
            'sekolah_id' => $school->id,
            'nama' => 'Nama Guru Diperbarui',
            'jenis_kelamin' => 'P',
            'nip' => '19870001',
        ])->assertRedirect(route('guru.index'));

        $this->assertDatabaseHas('guru', [
            'id' => $guru->id,
            'nama' => 'Nama Guru Diperbarui',
        ]);
    }

    public function test_admin_can_create_teacher_profiles_for_wakur_and_kepsek_accounts(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.create');
        $school = Sekolah::factory()->for($jenjang)->create();
        $wakur = User::factory()->create(['username' => 'wakur.profile']);
        $wakur->assignRole('Waka Kurikulum');
        $kepsek = User::factory()->create(['username' => 'kepsek.profile']);
        $kepsek->assignRole('Kepsek');

        $this->actingAs($user)
            ->get(route('guru.index'))
            ->assertOk()
            ->assertSee('wakur.profile')
            ->assertSee('kepsek.profile')
            ->assertSee('Waka Kurikulum, atau Kepsek');

        foreach ([
            [$wakur, 'Profil Wakur', '198001012026011001'],
            [$kepsek, 'Profil Kepsek', '197001012026011002'],
        ] as [$account, $name, $nip]) {
            $this->actingAs($user)->post(route('guru.store'), [
                'user_id' => $account->getKey(),
                'sekolah_id' => $school->getKey(),
                'nama' => $name,
                'jenis_kelamin' => 'L',
                'nip' => $nip,
                'tempat_lahir' => 'Bandung',
                'agama' => 'Islam',
            ])->assertRedirect(route('guru.index'));

            $this->assertDatabaseHas('guru', [
                'user_id' => $account->getKey(),
                'sekolah_id' => $school->getKey(),
                'nama' => $name,
                'nip' => $nip,
                'tempat_lahir' => 'Bandung',
                'agama' => 'Islam',
            ]);
        }
    }

    public function test_admin_cannot_mutate_guru_profile_from_another_jenjang(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.update', 'teachers.delete');
        $ownSchool = Sekolah::factory()->for($jenjang)->create();
        $school = Sekolah::factory()->for($otherJenjang)->create();
        $guru = Guru::factory()->for($school)->create(['nama' => 'Guru Jenjang Lain']);

        $this->actingAs($user)->put(route('guru.update', $guru), [
            'user_id' => $guru->user_id,
            'sekolah_id' => $ownSchool->id,
            'nama' => 'Tidak Boleh Diubah',
            'jenis_kelamin' => $guru->jenis_kelamin,
        ])->assertNotFound();

        $this->actingAs($user)->delete(route('guru.destroy', $guru))->assertNotFound();
        $this->assertDatabaseHas('guru', ['id' => $guru->id, 'nama' => 'Guru Jenjang Lain']);
    }

    public function test_teacher_profile_rejects_an_account_without_a_teacher_role(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.create');
        $school = Sekolah::factory()->for($jenjang)->create();
        $account = User::factory()->create();

        $this->actingAs($user)->from(route('guru.index'))->post(route('guru.store'), [
            'user_id' => $account->id,
            'sekolah_id' => $school->id,
            'nama' => 'Tidak Memenuhi Role',
            'jenis_kelamin' => 'L',
        ])->assertSessionHasErrors([
            'user_id' => 'Pilih akun aktif dengan role guru, Waka Kurikulum, atau Kepsek yang belum memiliki profil guru.',
        ]);

        $this->assertDatabaseCount('guru', 0);
    }

    public function test_teacher_school_cannot_change_after_an_assignment_exists(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.update');
        $school = Sekolah::factory()->for($jenjang)->create();
        $otherSchool = Sekolah::factory()->for($jenjang)->create();
        $guru = Guru::factory()->for($school)->create();
        $tahunAjaran = TahunAjaran::factory()->for($school)->create();
        $semester = Semester::factory()->for($tahunAjaran)->create();
        PenugasanGuru::factory()->for($guru)->for($school)->for($semester)->create();

        $this->actingAs($user)->put(route('guru.update', $guru), [
            'user_id' => $guru->user_id,
            'sekolah_id' => $otherSchool->id,
            'nama' => $guru->nama,
            'jenis_kelamin' => $guru->jenis_kelamin,
        ])->assertSessionHasErrors('sekolah_id');

        $this->assertDatabaseHas('guru', ['id' => $guru->id, 'sekolah_id' => $school->id]);
    }

    public function test_teacher_profile_cannot_be_deleted_after_an_assignment_exists(): void
    {
        $jenjang = Jenjang::factory()->create();
        $user = $this->adminFor($jenjang, 'teachers.view', 'teachers.delete');
        $school = Sekolah::factory()->for($jenjang)->create();
        $guru = Guru::factory()->for($school)->create();
        $tahunAjaran = TahunAjaran::factory()->for($school)->create();
        $semester = Semester::factory()->for($tahunAjaran)->create();
        PenugasanGuru::factory()->for($guru)->for($school)->for($semester)->create();

        $this->actingAs($user)->delete(route('guru.destroy', $guru))
            ->assertRedirect(route('guru.index'))
            ->assertSessionHasErrors('guru');

        $this->assertModelExists($guru);
    }

    public function test_guest_is_redirected_to_login_for_teacher_management(): void
    {
        $this->get(route('guru.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_teacher_view_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get(route('guru.index'))->assertForbidden();
    }

    private function adminFor(Jenjang $jenjang, string ...$permissions): User
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('Admin Jenjang');
        $user->givePermissionTo($permissions);
        $user->activeJenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $user;
    }
}
