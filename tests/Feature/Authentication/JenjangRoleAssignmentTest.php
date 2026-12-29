<?php

namespace Tests\Feature\Authentication;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_jenjang_can_assign_existing_roles_to_users_in_its_level(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $managedUser = $this->userAssignedTo($jenjang, 'guru.role.dapat.diubah');
        $waliKelasRole = Role::findByName('Wali Kelas', 'web');

        $response = $this->actingAs($admin)
            ->get(route('jenjang.roles.index'))
            ->assertOk()
            ->assertViewIs('Administration.jenjang.roles.index')
            ->assertSee('guru.role.dapat.diubah')
            ->assertSee('Atur Role');

        $response = $this->actingAs($admin)->put(route('jenjang.roles.update', $managedUser), [
            'roles' => [$waliKelasRole->getKey()],
            '_managed_user_id' => $managedUser->getKey(),
        ]);

        $response->assertRedirect(route('jenjang.roles.index'))
            ->assertSessionHas('status', 'Role pengguna berhasil diperbarui.');
        $this->assertTrue($managedUser->fresh()->hasRole('Wali Kelas'));
        $this->assertFalse($managedUser->fresh()->hasRole('Guru Mapel'));
    }

    public function test_admin_jenjang_is_redirected_from_global_role_management(): void
    {
        $admin = $this->adminFor(Jenjang::factory()->create());

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertRedirect(route('jenjang.roles.index'));
    }

    public function test_admin_jenjang_gets_not_found_when_assigning_role_outside_its_level(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $otherLevelUser = $this->userAssignedTo(
            Jenjang::factory()->create(),
            'guru.role.jenjang.lain'
        );
        $waliKelasRole = Role::findByName('Wali Kelas', 'web');

        $this->actingAs($admin)
            ->put(route('jenjang.roles.update', $otherLevelUser), [
                'roles' => [$waliKelasRole->getKey()],
            ])
            ->assertNotFound();

        $this->assertTrue($otherLevelUser->fresh()->hasRole('Guru Mapel'));
        $this->assertFalse($otherLevelUser->fresh()->hasRole('Wali Kelas'));
    }

    public function test_admin_jenjang_cannot_assign_roles_that_are_not_available_to_its_level(): void
    {
        $jenjang = Jenjang::factory()->create();
        $admin = $this->adminFor($jenjang);
        $managedUser = $this->userAssignedTo($jenjang, 'guru.role.ditolak');
        $globalRole = Role::findByName('IT Support Yayasan', 'web');

        $response = $this->actingAs($admin)
            ->from(route('jenjang.roles.index'))
            ->put(route('jenjang.roles.update', $managedUser), [
                'roles' => [$globalRole->getKey()],
                '_managed_user_id' => $managedUser->getKey(),
            ]);

        $response->assertRedirect(route('jenjang.roles.index'))
            ->assertSessionHasErrors('roles.0');
        $this->assertTrue($managedUser->fresh()->hasRole('Guru Mapel'));
        $this->assertFalse($managedUser->fresh()->hasRole('IT Support Yayasan'));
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

    private function userAssignedTo(Jenjang $jenjang, string $username): User
    {
        $user = User::factory()->create(['username' => $username]);
        $user->assignRole('Guru Mapel');
        $user->jenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        return $user;
    }
}
