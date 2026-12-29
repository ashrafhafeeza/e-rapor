<?php

namespace Tests\Feature\Authentication;

use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_page_groups_only_registered_permissions_by_domain(): void
    {
        $this->seed(PermissionSeeder::class);
        Permission::query()->create([
            'name' => 'custom.preview',
            'guard_name' => 'web',
        ]);
        Permission::query()->create([
            'name' => 'finance.manage',
            'guard_name' => 'web',
        ]);
        $user = $this->userWithPermissions('roles.view');

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertViewIs('Authentication.roles.index')
            ->assertSee('Administrasi')
            ->assertSee('Penilaian')
            ->assertSee('Kehadiran')
            ->assertSee('attendance.view')
            ->assertSee('Lihat data siswa')
            ->assertSee('Tetapkan role kepada pengguna')
            ->assertSee('custom.preview')
            ->assertSee('Belum dipetakan')
            ->assertDontSee('rpp.manage')
            ->assertDontSee('Keuangan')
            ->assertDontSee('finance.manage')
            ->assertSee('role-form-modal-form', false);
    }

    public function test_user_with_assignment_permission_can_create_role_with_selected_permissions(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = $this->userWithPermissions('roles.view', 'roles.create', 'roles.assign-permissions');
        $gradePermissionId = Permission::query()
            ->where('name', 'grades.create')
            ->where('guard_name', 'web')
            ->value('id');

        $this->actingAs($user)
            ->post(route('roles.store'), [
                'nama_role' => 'Penilai',
                'deskripsi' => 'Mengelola nilai.',
                'permissions' => [$gradePermissionId],
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('status', 'Role berhasil ditambahkan.');

        $role = Role::findByName('Penilai', 'web');
        $this->assertTrue($role->hasPermissionTo('grades.create'));
        $this->assertFalse($role->hasPermissionTo('report-cards.validate'));
    }

    public function test_user_without_assignment_permission_cannot_grant_permissions_on_create(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = $this->userWithPermissions('roles.view', 'roles.create');
        $gradePermissionId = Permission::query()
            ->where('name', 'grades.create')
            ->where('guard_name', 'web')
            ->value('id');

        $this->actingAs($user)
            ->post(route('roles.store'), [
                'nama_role' => 'Pembaca',
                'permissions' => [$gradePermissionId],
            ])
            ->assertRedirect(route('roles.index'));

        $role = Role::findByName('Pembaca', 'web');
        $this->assertFalse($role->hasPermissionTo('grades.create'));
    }

    public function test_user_without_assignment_permission_cannot_change_existing_grants(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = $this->userWithPermissions('roles.view', 'roles.update');
        $role = $this->makeRole('Guru Pembimbing');
        $role->givePermissionTo('grades.view');
        $gradeCreateId = Permission::query()
            ->where('name', 'grades.create')
            ->where('guard_name', 'web')
            ->value('id');

        $this->actingAs($user)
            ->put(route('roles.update', $role), [
                'nama_role' => 'Guru Pembimbing',
                'permissions' => [$gradeCreateId],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertTrue($role->fresh()->hasPermissionTo('grades.view'));
        $this->assertFalse($role->fresh()->hasPermissionTo('grades.create'));
    }

    public function test_user_with_assignment_permission_can_replace_all_role_grants(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = $this->userWithPermissions('roles.view', 'roles.update', 'roles.assign-permissions');
        $role = $this->makeRole('Penilai');
        $role->givePermissionTo('grades.view');

        $this->actingAs($user)
            ->put(route('roles.update', $role), [
                'nama_role' => 'Penilai',
                'permissions' => [],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertCount(0, $role->fresh()->permissions);
    }

    public function test_role_permissions_must_belong_to_the_web_guard(): void
    {
        $this->seed(PermissionSeeder::class);
        $user = $this->userWithPermissions('roles.view', 'roles.create', 'roles.assign-permissions');
        $apiPermission = Permission::query()->create([
            'name' => 'api.internal',
            'guard_name' => 'api',
        ]);

        $this->actingAs($user)
            ->from(route('roles.index'))
            ->post(route('roles.store'), [
                'nama_role' => 'Role API',
                'permissions' => [$apiPermission->getKey()],
            ])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('roles', [
            'name' => 'Role API',
            'guard_name' => 'web',
        ]);
    }

    public function test_role_name_must_be_unique(): void
    {
        $user = $this->userWithPermissions('roles.view', 'roles.create');
        $this->makeRole('Duplikat');

        $this->actingAs($user)
            ->from(route('roles.index'))
            ->post(route('roles.store'), ['nama_role' => 'Duplikat'])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHasErrors('nama_role');

        $this->assertSame(1, Role::query()->where('name', 'Duplikat')->count());
    }

    public function test_system_role_name_cannot_be_changed(): void
    {
        $user = $this->userWithPermissions('roles.view', 'roles.update');
        $role = $this->makeRole('IT Support Yayasan');

        $this->actingAs($user)
            ->from(route('roles.index'))
            ->put(route('roles.update', $role), ['nama_role' => 'Role Biasa'])
            ->assertRedirect(route('roles.index'))
            ->assertSessionHasErrors([
                'nama_role' => 'Nama role sistem tidak dapat diubah.',
            ]);

        $this->assertDatabaseHas('roles', [
            'id' => $role->getKey(),
            'name' => 'IT Support Yayasan',
        ]);
    }

    public function test_role_cannot_be_deleted_when_system_owned_or_assigned_to_users(): void
    {
        $user = $this->userWithPermissions('roles.view', 'roles.delete');
        $systemRole = $this->makeRole('IT Support Yayasan');
        $assignedRole = $this->makeRole('Digunakan');
        User::factory()->create()->assignRole($assignedRole);

        $this->actingAs($user)
            ->from(route('roles.index'))
            ->delete(route('roles.destroy', $systemRole))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHasErrors('role');

        $this->actingAs($user)
            ->from(route('roles.index'))
            ->delete(route('roles.destroy', $assignedRole))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $systemRole->getKey()]);
        $this->assertDatabaseHas('roles', ['id' => $assignedRole->getKey()]);
    }

    public function test_unused_custom_role_can_be_deleted(): void
    {
        $user = $this->userWithPermissions('roles.view', 'roles.delete');
        $role = $this->makeRole('Role Sementara');

        $this->actingAs($user)
            ->delete(route('roles.destroy', $role))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('status', 'Role berhasil dihapus.');

        $this->assertDatabaseMissing('roles', ['id' => $role->getKey()]);
    }

    public function test_web_role_routes_cannot_modify_roles_from_another_guard(): void
    {
        $user = $this->userWithPermissions(
            'roles.view',
            'roles.update',
            'roles.delete',
            'roles.assign-permissions'
        );
        $apiRole = $this->makeRole('API Role');
        $apiRole->guard_name = 'api';
        $apiRole->save();

        $this->actingAs($user)
            ->put(route('roles.update', $apiRole), ['nama_role' => 'Changed API Role'])
            ->assertNotFound();

        $this->actingAs($user)
            ->delete(route('roles.destroy', $apiRole))
            ->assertNotFound();

        $this->assertDatabaseHas('roles', [
            'id' => $apiRole->getKey(),
            'name' => 'API Role',
            'guard_name' => 'api',
        ]);
    }

    public function test_role_page_requires_roles_view_permission(): void
    {
        $user = $this->userWithPermissions('dashboard.view');

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    private function userWithPermissions(string ...$permissions): User
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function makeRole(string $name): Role
    {
        return Role::query()->create([
            'name' => $name,
            'guard_name' => 'web',
            'nama_role' => $name,
            'status' => true,
        ]);
    }
}
