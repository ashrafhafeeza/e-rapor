<?php

namespace Tests\Feature\Authentication;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_jenjang_only_sees_accounts_assigned_to_its_level(): void
    {
        $jenjang = Jenjang::factory()->create();
        $otherJenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $assignedUser = $this->userAssignedTo($jenjang, 'akun.dalam.jenjang');
        $otherLevelUser = $this->userAssignedTo($otherJenjang, 'akun.luar.jenjang');
        $globalRoleUser = $this->userAssignedTo($jenjang, 'akun.role.global', 'IT Support Yayasan');

        $this->actingAs($admin)
            ->get(route('jenjang.users.index'))
            ->assertOk()
            ->assertViewIs('Administration.jenjang.users.index')
            ->assertSee('akun.dalam.jenjang')
            ->assertDontSee('akun.luar.jenjang')
            ->assertDontSee('akun.role.global');
    }

    public function test_admin_jenjang_can_create_an_account_attached_to_its_level(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $teacherRole = Role::findByName('Guru Mapel', 'web');

        $response = $this->actingAs($admin)->post(route('jenjang.users.store'), [
            'nama' => 'Guru Baru',
            'username' => 'guru.baru',
            'email' => 'guru.baru@example.test',
            'password' => 'SafePassword!123',
            'password_confirmation' => 'SafePassword!123',
            'status' => 'aktif',
            'roles' => [$teacherRole->getKey()],
        ]);

        $response->assertRedirect(route('jenjang.users.index'))
            ->assertSessionHas('status', 'Pengguna berhasil ditambahkan ke jenjang Anda.');

        $createdUser = User::query()->where('username', 'guru.baru')->firstOrFail();
        $this->assertModelExists($createdUser);
        $this->assertTrue($createdUser->hasRole('Guru Mapel'));
        $this->assertDatabaseHas('user_jenjang', [
            'user_id' => $createdUser->getKey(),
            'jenjang_id' => $jenjang->getKey(),
            'status' => 'aktif',
        ]);
    }

    public function test_admin_jenjang_can_assign_waka_kurikulum_role(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $wakaRole = Role::findByName('Waka Kurikulum', 'web');

        $response = $this->actingAs($admin)->post(route('jenjang.users.store'), [
            'nama' => 'Waka Baru',
            'username' => 'waka.baru',
            'email' => 'waka.baru@example.test',
            'password' => 'SafePassword!123',
            'password_confirmation' => 'SafePassword!123',
            'status' => 'aktif',
            'roles' => [$wakaRole->getKey()],
        ]);

        $response->assertRedirect(route('jenjang.users.index'))
            ->assertSessionHas('status', 'Pengguna berhasil ditambahkan ke jenjang Anda.');

        $createdUser = User::query()->where('username', 'waka.baru')->firstOrFail();
        $this->assertTrue($createdUser->hasRole('Waka Kurikulum'));
        $this->assertDatabaseHas('user_jenjang', [
            'user_id' => $createdUser->getKey(),
            'jenjang_id' => $jenjang->getKey(),
            'status' => 'aktif',
        ]);
    }

    public function test_admin_jenjang_only_sees_the_four_school_roles_as_assignable(): void
    {
        $admin = $this->adminFor(Jenjang::factory()->create());

        $this->actingAs($admin)
            ->get(route('jenjang.users.index'))
            ->assertOk()
            ->assertViewHas('roles', function ($roles): bool {
                return $roles->pluck('name')->sort()->values()->all() === [
                    'Guru Mapel',
                    'Kepsek',
                    'Waka Kurikulum',
                    'Wali Kelas',
                ];
            });
    }

    public function test_admin_jenjang_cannot_assign_admin_jenjang_role(): void
    {
        $admin = $this->adminFor(Jenjang::factory()->create());
        $adminRole = Role::findByName('Admin Jenjang', 'web');

        $response = $this->actingAs($admin)
            ->from(route('jenjang.users.index'))
            ->post(route('jenjang.users.store'), [
                'nama' => 'Admin Baru',
                'username' => 'admin.baru',
                'email' => 'admin.baru@example.test',
                'password' => 'SafePassword!123',
                'password_confirmation' => 'SafePassword!123',
                'status' => 'aktif',
                'roles' => [$adminRole->getKey()],
            ]);

        $response->assertRedirect(route('jenjang.users.index'))
            ->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['username' => 'admin.baru']);
    }

    public function test_admin_jenjang_cannot_create_an_account_with_a_global_role(): void
    {
        $admin = $this->adminFor(Jenjang::factory()->create());
        $globalRole = Role::findByName('IT Support Yayasan', 'web');

        $response = $this->actingAs($admin)
            ->from(route('jenjang.users.index'))
            ->post(route('jenjang.users.store'), [
                'nama' => 'Akun Tidak Diizinkan',
                'username' => 'akun.global.tidak.diizinkan',
                'email' => 'akun.global@example.test',
                'password' => 'SafePassword!123',
                'password_confirmation' => 'SafePassword!123',
                'status' => 'aktif',
                'roles' => [$globalRole->getKey()],
            ]);

        $response->assertRedirect(route('jenjang.users.index'))
            ->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['username' => 'akun.global.tidak.diizinkan']);
    }

    public function test_admin_jenjang_gets_not_found_when_updating_another_levels_account(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $otherLevelUser = $this->userAssignedTo(
            Jenjang::factory()->create(),
            'akun.tetangga'
        );
        $teacherRole = Role::findByName('Guru Mapel', 'web');

        $this->actingAs($admin)
            ->put(route('jenjang.users.update', $otherLevelUser), [
                'nama' => 'Nama Diubah',
                'username' => $otherLevelUser->username,
                'email' => $otherLevelUser->email,
                'status' => 'aktif',
                'roles' => [$teacherRole->getKey()],
            ])
            ->assertNotFound();

        $this->assertSame('akun.tetangga', $otherLevelUser->fresh()->username);
    }

    public function test_admin_jenjang_cannot_delete_an_account_with_a_teacher_profile(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $managedUser = $this->userAssignedTo($jenjang, 'guru.dengan.profil');
        $school = Sekolah::factory()->for($jenjang)->create();
        Guru::factory()->for($school)->for($managedUser)->create();

        $response = $this->actingAs($admin)
            ->from(route('jenjang.users.index'))
            ->delete(route('jenjang.users.destroy', $managedUser));

        $response->assertRedirect(route('jenjang.users.index'))
            ->assertSessionHasErrors([
                'user' => 'Profil guru yang terhubung harus dihapus sebelum akun ini.',
            ]);
        $this->assertModelExists($managedUser);
    }

    public function test_admin_jenjang_without_users_permission_is_forbidden(): void
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);
        $user = User::factory()->create();
        $user->assignRole('Yayasan');

        $this->actingAs($user)
            ->get(route('jenjang.users.index'))
            ->assertForbidden();
    }

    public function test_admin_jenjang_cannot_open_global_user_management(): void
    {
        $admin = $this->adminFor(Jenjang::factory()->create());

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    private function adminFor(Jenjang $jenjang): User
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('Admin Jenjang');
        $admin->jenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $admin;
    }

    private function userAssignedTo(
        Jenjang $jenjang,
        string $username,
        string $roleName = 'Guru Mapel'
    ): User {
        $user = User::factory()->create(['username' => $username]);
        $user->assignRole($roleName);
        $user->jenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $user;
    }
}
