<?php

namespace Tests\Feature\Authentication;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_support_can_search_and_filter_users(): void
    {
        $admin = $this->createItSupportUser();
        $activeUser = User::factory()->create([
            'nama' => 'Dewi Aktif',
            'username' => 'dewi.aktif',
            'status' => 'aktif',
        ]);
        $activeUser->assignRole('Yayasan');

        $inactiveUser = User::factory()->create([
            'nama' => 'Dewi Nonaktif',
            'username' => 'dewi.nonaktif',
            'status' => 'nonaktif',
        ]);
        $inactiveUser->assignRole('Yayasan');

        $response = $this->actingAs($admin)->get(route('users.index', [
            'search' => 'Dewi',
            'status' => 'aktif',
            'role' => Role::findByName('Yayasan', 'web')->getKey(),
        ]));

        $response->assertOk()
            ->assertViewIs('Authentication.users.index')
            ->assertSee('dewi.aktif')
            ->assertDontSee('dewi.nonaktif');
    }

    public function test_it_support_can_view_the_creation_form_with_active_roles(): void
    {
        $admin = $this->createItSupportUser();
        Jenjang::factory()->create([
            'nama_jenjang' => 'Sekolah Dasar',
        ]);
        Role::query()->create([
            'name' => 'Inactive Role',
            'guard_name' => 'web',
            'nama_role' => 'Inactive Role',
            'status' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('users.create'));

        $response->assertOk()
            ->assertViewIs('Authentication.users.create')
            ->assertSee('Tambah User')
            ->assertSee('Yayasan')
            ->assertSee('Jenjang Admin Jenjang')
            ->assertSee('Sekolah Dasar')
            ->assertDontSee('Inactive Role');
    }

    public function test_it_support_can_view_the_edit_form_with_existing_user_data(): void
    {
        $admin = $this->createItSupportUser();
        $jenjang = Jenjang::factory()->create([
            'nama_jenjang' => 'Sekolah Dasar',
        ]);
        $managedUser = User::factory()->create([
            'nama' => 'Akun untuk Diedit',
            'username' => 'akun.diedit',
            'email' => 'akun.diedit@example.test',
        ]);
        $managedUser->assignRole('Admin Jenjang');
        $managedUser->jenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);

        $response = $this->actingAs($admin)->get(route('users.edit', $managedUser));

        $response->assertOk()
            ->assertViewIs('Authentication.users.edit')
            ->assertSee('Ubah Data User')
            ->assertSee('Akun untuk Diedit')
            ->assertSee('akun.diedit@example.test');

        $this->assertSame(
            1,
            preg_match(
                '/<option\s+value="'.$jenjang->getKey().'"\s+selected\s*>/',
                $response->getContent()
            )
        );
    }

    public function test_guest_is_redirected_to_login_for_user_management(): void
    {
        $this->get(route('users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_nonactive_authenticated_user_is_logged_out_before_accessing_features(): void
    {
        $user = $this->createItSupportUser();
        $user->update(['status' => 'nonaktif']);

        $response = $this->actingAs($user)->get(route('users.index'));

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
        $this->assertGuest('web');
    }

    public function test_user_without_users_view_permission_is_forbidden(): void
    {
        $user = $this->createRoleUser('Yayasan');

        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_it_support_can_create_user_with_roles_and_profile_photo(): void
    {
        $admin = $this->createItSupportUser();
        $yayasanRole = Role::findByName('Yayasan', 'web');
        $guruRole = Role::findByName('Guru Mapel', 'web');
        Storage::fake('public');

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'nama' => 'Dewi Pengguna',
            'username' => 'dewi.pengguna',
            'email' => 'dewi@example.test',
            'password' => 'SafePassword!123',
            'password_confirmation' => 'SafePassword!123',
            'status' => 'aktif',
            'roles' => [$yayasanRole->getKey(), $guruRole->getKey()],
            'foto_profil' => UploadedFile::fake()->image('profile.png'),
        ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('status', 'Pengguna berhasil ditambahkan.');

        $createdUser = User::query()->where('username', 'dewi.pengguna')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'id' => $createdUser->getKey(),
            'status' => 'aktif',
            'must_change_password' => true,
        ]);
        $this->assertTrue(Hash::check('SafePassword!123', $createdUser->password));
        $this->assertTrue($createdUser->hasRole('Yayasan'));
        $this->assertTrue($createdUser->hasRole('Guru Mapel'));
        Storage::disk('public')->assertExists($createdUser->foto_profil);
    }

    public function test_it_support_can_create_admin_jenjang_with_an_active_level_assignment(): void
    {
        $admin = $this->createItSupportUser();
        $jenjang = Jenjang::factory()->create();
        $adminJenjangRole = Role::findByName('Admin Jenjang', 'web');

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'nama' => 'Admin Jenjang SD',
            'username' => 'admin.jenjang.sd',
            'email' => 'admin.jenjang.sd@example.test',
            'password' => 'SafePassword!123',
            'password_confirmation' => 'SafePassword!123',
            'status' => 'aktif',
            'roles' => [$adminJenjangRole->getKey()],
            'jenjang_id' => $jenjang->getKey(),
        ]);

        $response->assertRedirect(route('users.index'));

        $createdUser = User::query()->where('username', 'admin.jenjang.sd')->firstOrFail();
        $this->assertTrue($createdUser->hasRole('Admin Jenjang'));
        $this->assertDatabaseHas('user_jenjang', [
            'user_id' => $createdUser->getKey(),
            'jenjang_id' => $jenjang->getKey(),
            'status' => 'aktif',
        ]);
    }

    public function test_admin_jenjang_creation_requires_a_jenjang_assignment(): void
    {
        $admin = $this->createItSupportUser();
        $adminJenjangRole = Role::findByName('Admin Jenjang', 'web');

        $response = $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'nama' => 'Admin Tanpa Jenjang',
                'username' => 'admin.tanpa.jenjang',
                'email' => 'admin.tanpa.jenjang@example.test',
                'password' => 'SafePassword!123',
                'password_confirmation' => 'SafePassword!123',
                'status' => 'aktif',
                'roles' => [$adminJenjangRole->getKey()],
            ]);

        $response->assertRedirect(route('users.create'))
            ->assertSessionHasErrors('jenjang_id');
        $this->assertDatabaseMissing('users', ['username' => 'admin.tanpa.jenjang']);
    }

    public function test_admin_jenjang_creation_rejects_a_nonexistent_level(): void
    {
        $admin = $this->createItSupportUser();
        $adminJenjangRole = Role::findByName('Admin Jenjang', 'web');

        $response = $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'nama' => 'Admin Jenjang Invalid',
                'username' => 'admin.jenjang.invalid',
                'email' => 'admin.jenjang.invalid@example.test',
                'password' => 'SafePassword!123',
                'password_confirmation' => 'SafePassword!123',
                'status' => 'aktif',
                'roles' => [$adminJenjangRole->getKey()],
                'jenjang_id' => 99999,
            ]);

        $response->assertRedirect(route('users.create'))
            ->assertSessionHasErrors('jenjang_id');
        $this->assertDatabaseMissing('users', ['username' => 'admin.jenjang.invalid']);
    }

    public function test_inactive_role_cannot_be_assigned_to_a_new_user(): void
    {
        $admin = $this->createItSupportUser();
        $inactiveRole = Role::query()->create([
            'name' => 'Inactive Role',
            'guard_name' => 'web',
            'nama_role' => 'Inactive Role',
            'status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'nama' => 'User Dengan Role Nonaktif',
                'username' => 'user.nonaktif',
                'email' => 'user.nonaktif@example.test',
                'password' => 'SafePassword!123',
                'password_confirmation' => 'SafePassword!123',
                'status' => 'aktif',
                'roles' => [$inactiveRole->getKey()],
            ]);

        $response->assertRedirect(route('users.create'))
            ->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['username' => 'user.nonaktif']);
    }

    public function test_it_support_can_update_user_and_sync_roles_without_changing_password(): void
    {
        $admin = $this->createItSupportUser();
        $targetUser = User::factory()->create([
            'nama' => 'Nama Lama',
            'username' => 'nama.lama',
            'email' => 'lama@example.test',
            'password' => Hash::make('OriginalPassword!123'),
        ]);
        $targetUser->assignRole('Yayasan');
        $guruRole = Role::findByName('Guru Mapel', 'web');

        $response = $this->actingAs($admin)->put(route('users.update', $targetUser), [
            'nama' => 'Nama Baru',
            'username' => 'nama.baru',
            'email' => 'baru@example.test',
            'status' => 'nonaktif',
            'roles' => [$guruRole->getKey()],
        ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('status', 'Data pengguna berhasil diperbarui.');

        $targetUser->refresh();
        $this->assertSame('Nama Baru', $targetUser->nama);
        $this->assertSame('nonaktif', $targetUser->status);
        $this->assertTrue(Hash::check('OriginalPassword!123', $targetUser->password));
        $this->assertFalse($targetUser->hasRole('Yayasan'));
        $this->assertTrue($targetUser->hasRole('Guru Mapel'));
    }

    public function test_it_support_can_change_an_admin_jenjang_assignment(): void
    {
        $admin = $this->createItSupportUser();
        $targetUser = User::factory()->create();
        $targetUser->assignRole('Admin Jenjang');
        $previousJenjang = Jenjang::factory()->create();
        $newJenjang = Jenjang::factory()->create();
        $targetUser->jenjangs()->attach($previousJenjang->getKey(), ['status' => 'aktif']);
        $adminJenjangRole = Role::findByName('Admin Jenjang', 'web');

        $response = $this->actingAs($admin)->put(route('users.update', $targetUser), [
            'nama' => $targetUser->nama,
            'username' => $targetUser->username,
            'email' => $targetUser->email,
            'status' => 'aktif',
            'roles' => [$adminJenjangRole->getKey()],
            'jenjang_id' => $newJenjang->getKey(),
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('user_jenjang', [
            'user_id' => $targetUser->getKey(),
            'jenjang_id' => $previousJenjang->getKey(),
        ]);
        $this->assertDatabaseHas('user_jenjang', [
            'user_id' => $targetUser->getKey(),
            'jenjang_id' => $newJenjang->getKey(),
            'status' => 'aktif',
        ]);
    }

    public function test_removing_admin_jenjang_role_clears_the_level_assignment(): void
    {
        $admin = $this->createItSupportUser();
        $targetUser = User::factory()->create();
        $targetUser->assignRole('Admin Jenjang');
        $jenjang = Jenjang::factory()->create();
        $targetUser->jenjangs()->attach($jenjang->getKey(), ['status' => 'aktif']);
        $yayasanRole = Role::findByName('Yayasan', 'web');

        $response = $this->actingAs($admin)->put(route('users.update', $targetUser), [
            'nama' => $targetUser->nama,
            'username' => $targetUser->username,
            'email' => $targetUser->email,
            'status' => 'aktif',
            'roles' => [$yayasanRole->getKey()],
            'jenjang_id' => $jenjang->getKey(),
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('user_jenjang', [
            'user_id' => $targetUser->getKey(),
            'jenjang_id' => $jenjang->getKey(),
        ]);
    }

    public function test_update_allows_the_users_unchanged_username_and_email(): void
    {
        $admin = $this->createItSupportUser();
        $targetUser = User::factory()->create([
            'username' => 'same.username',
            'email' => 'same@example.test',
        ]);
        $targetUser->assignRole('Yayasan');
        $yayasanRole = Role::findByName('Yayasan', 'web');

        $this->actingAs($admin)
            ->put(route('users.update', $targetUser), [
                'nama' => 'Nama Diperbarui',
                'username' => 'same.username',
                'email' => 'same@example.test',
                'status' => 'aktif',
                'roles' => [$yayasanRole->getKey()],
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame('Nama Diperbarui', $targetUser->refresh()->nama);
    }

    public function test_duplicate_username_and_email_are_rejected(): void
    {
        $admin = $this->createItSupportUser();
        User::factory()->create([
            'username' => 'already.used',
            'email' => 'already.used@example.test',
        ]);
        $role = Role::findByName('Yayasan', 'web');

        $response = $this->actingAs($admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'nama' => 'Duplicate User',
                'username' => 'already.used',
                'email' => 'already.used@example.test',
                'password' => 'SafePassword!123',
                'password_confirmation' => 'SafePassword!123',
                'status' => 'aktif',
                'roles' => [$role->getKey()],
            ]);

        $response->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['username', 'email']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_user_without_users_create_permission_is_forbidden(): void
    {
        $user = $this->createRoleUser('Yayasan');

        $this->actingAs($user)
            ->post(route('users.store'))
            ->assertForbidden();
    }

    public function test_user_without_users_update_permission_is_forbidden(): void
    {
        $admin = $this->createItSupportUser();
        $userWithoutPermission = $this->createRoleUser('Yayasan');

        $this->actingAs($userWithoutPermission)
            ->put(route('users.update', $admin), [])
            ->assertForbidden();
    }

    public function test_user_without_users_delete_permission_is_forbidden(): void
    {
        $admin = $this->createItSupportUser();
        $userWithoutPermission = $this->createRoleUser('Yayasan');

        $this->actingAs($userWithoutPermission)
            ->delete(route('users.destroy', $admin))
            ->assertForbidden();
    }

    public function test_it_support_can_delete_another_user_and_detach_roles(): void
    {
        $admin = $this->createItSupportUser();
        Storage::fake('public');
        Storage::disk('public')->put('user-profiles/remove-me.png', 'profile');
        $targetUser = User::factory()->create([
            'foto_profil' => 'user-profiles/remove-me.png',
        ]);
        $targetUser->assignRole('Yayasan');

        $response = $this->actingAs($admin)
            ->delete(route('users.destroy', $targetUser));

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('status', 'Pengguna berhasil dihapus.');

        $this->assertDatabaseMissing('users', ['id' => $targetUser->getKey()]);
        $this->assertDatabaseMissing('model_has_roles', [
            'model_id' => $targetUser->getKey(),
            'model_type' => User::class,
        ]);
        Storage::disk('public')->assertMissing('user-profiles/remove-me.png');
    }

    public function test_it_support_cannot_delete_the_current_account(): void
    {
        $admin = $this->createItSupportUser();

        $response = $this->actingAs($admin)
            ->from(route('users.index'))
            ->delete(route('users.destroy', $admin));

        $response->assertRedirect(route('users.index'))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->getKey()]);
    }

    private function createItSupportUser(): User
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole('IT Support Yayasan');

        return $user;
    }

    private function createRoleUser(string $roleName): User
    {
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $user = User::factory()->create();
        $user->assignRole($roleName);

        return $user;
    }
}
