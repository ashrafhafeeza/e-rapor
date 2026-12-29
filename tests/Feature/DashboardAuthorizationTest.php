<?php

namespace Tests\Feature;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_with_each_configured_role_can_view_dashboard(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();

        foreach ([
            'IT Support Yayasan',
            'Yayasan',
            'Admin Jenjang',
            'Waka Kurikulum',
            'Guru Mapel',
            'Wali Kelas',
            'Kepsek',
        ] as $roleName) {
            $user->syncRoles($roleName);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk();
        }
    }

    public function test_it_support_sees_live_statistics_and_unavailable_data_sources(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create(['nama' => 'IT Support']);
        $user->assignRole('IT Support Yayasan');
        User::factory()->count(2)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('Administration.dashboard')
            ->assertViewHas('statistics', function (array $statistics): bool {
                return $statistics['users']['value'] === 3
                    && $statistics['roles']['value'] === 7
                    && $statistics['positions']['value'] === 0
                    && $statistics['positions']['status'] === 'available'
                    && $statistics['levels']['value'] === 0
                    && $statistics['levels']['status'] === 'available'
                    && $statistics['teachers']['value'] === 0
                    && $statistics['students']['value'] === 0;
            })
            ->assertSee('Data User')
            ->assertSee('Data Role')
            ->assertSee('Data Jabatan')
            ->assertDontSee('Data Sekolah')
            ->assertSee('Data Guru')
            ->assertSee('Data Siswa')
            ->assertSee('Backup')
            ->assertSee(route('logout'))
            ->assertDontSee('Segera hadir');
    }

    public function test_admin_jenjang_sees_only_statistics_for_the_assigned_level(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create(['nama' => 'Admin Jenjang']);
        $user->assignRole('Admin Jenjang');
        $assignedJenjang = Jenjang::factory()->create([
            'nama_jenjang' => 'Jenjang yang Ditugaskan',
        ]);
        $otherJenjang = Jenjang::factory()->create([
            'nama_jenjang' => 'Jenjang di Luar Tugas',
        ]);
        $user->jenjangs()->attach($assignedJenjang->id, ['status' => 'aktif']);

        $assignedSchool = Sekolah::factory()->for($assignedJenjang)->create([
            'nama_sekolah' => 'Sekolah Assigned',
        ]);
        $otherSchool = Sekolah::factory()->for($otherJenjang)->create([
            'nama_sekolah' => 'Sekolah Other',
        ]);
        Guru::factory()->for($assignedSchool)->create();
        Guru::factory()->for($otherSchool)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('Administration.jenjang.dashboard')
            ->assertViewHas('jenjang', fn (?Jenjang $jenjang): bool => $jenjang?->is($assignedJenjang) ?? false)
            ->assertViewHas('statistics', fn (array $statistics): bool => $statistics['schools']['value'] === 1
                && $statistics['schools']['status'] === 'available'
                && $statistics['teachers']['value'] === 1
                && $statistics['students']['value'] === 0
                && $statistics['students']['status'] === 'available')
            ->assertSee('Panel Admin Jenjang')
            ->assertSee('Jenjang yang Ditugaskan')
            ->assertSee('Data Sekolah')
            ->assertSee(route('sekolah.index'))
            ->assertSee('Kelola User')
            ->assertSee('Kelola Role')
            ->assertDontSee('Data Jenjang')
            ->assertDontSee('Jenjang Saya')
            ->assertDontSee('Jenjang di Luar Tugas');
    }

    public function test_admin_jenjang_without_an_active_assignment_sees_the_empty_state(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Admin Jenjang');
        $inactiveJenjang = Jenjang::factory()->create([
            'nama_jenjang' => 'Jenjang Nonaktif',
        ]);
        $user->jenjangs()->attach($inactiveJenjang->id, ['status' => 'nonaktif']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('Administration.jenjang.dashboard')
            ->assertViewHas('jenjang', null)
            ->assertViewHas('statistics', [])
            ->assertSee('Belum ada jenjang ditugaskan')
            ->assertDontSee('Jenjang Nonaktif');
    }

    public function test_waka_kurikulum_sees_subject_management_links_on_academic_dashboard(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create(['nama' => 'Waka Sekolah']);
        $user->assignRole('Waka Kurikulum');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('Administration.waka.dashboard')
            ->assertSee('Dashboard Waka Kurikulum')
            ->assertSee('Selamat datang, Waka Sekolah')
            ->assertSee('Tahun Ajaran')
            ->assertSee(route('tahun-ajaran.index'), false)
            ->assertSee('Semester')
            ->assertSee(route('semester.index'), false)
            ->assertSee('Kelas')
            ->assertSee(route('kelas.index'), false)
            ->assertSee('Rombel')
            ->assertSee(route('rombel.index'), false)
            ->assertSee('Penugasan Guru')
            ->assertSee(route('penugasan-guru.index'), false)
            ->assertSee('Penugasan Wali Kelas')
            ->assertSee(route('penugasan-wali-kelas.index'), false)
            ->assertSee('Kategori Mapel')
            ->assertSee(route('kategori-mapel.index'), false)
            ->assertSee('Mata Pelajaran')
            ->assertSee(route('mapel.index'), false)
            ->assertSee('Pengaturan Rapor')
            ->assertSee('Kelola KKM')
            ->assertSee('Komponen Penilaian')
            ->assertSee(route('komponen-penilaian.index'), false)
            ->assertSee('Validasi Awal Rapor')
            ->assertSee(route('report-cards.initial-validation.index'), false)
            ->assertSee('aria-label="Navigasi Waka Kurikulum"', false)
            ->assertDontSee('aria-disabled="true"', false)
            ->assertDontSee('Segera')
            ->assertDontSee('Data Guru')
            ->assertDontSee('Data Siswa')
            ->assertDontSee('Total User');

        $this->actingAs($user)
            ->get(route('report-cards.initial-validation.index'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi Waka Kurikulum"', false)
            ->assertSee(route('report-cards.initial-validation.index'), false)
            ->assertSee('Validasi Awal Rapor')
            ->assertSee('aria-current="page"', false);
    }

    public function test_other_roles_keep_the_existing_dashboard_without_admin_statistics(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Yayasan');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertDontSee('Dashboard IT Support')
            ->assertDontSee('Total User');
    }

    public function test_authenticated_user_without_dashboard_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_user_with_temporary_password_cannot_access_profile(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('password.first-login.edit'));
    }
}
