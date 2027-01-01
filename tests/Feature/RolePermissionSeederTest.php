<?php

namespace Tests\Feature;

use App\Domains\Authentication\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_database_seeding_preserves_admin_test_permission_mapping(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $adminTest = User::factory()->create(['username' => 'admin.test']);

        $expectedPermissionsByRole = [
            'IT Support Yayasan' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'roles.view',
                'roles.create',
                'roles.update',
                'roles.delete',
                'roles.assign-permissions',
                'positions.view',
                'positions.create',
                'positions.update',
                'positions.delete',
                'levels.view',
                'levels.create',
                'levels.update',
                'levels.delete',
                'teachers.view',
                'students.view',
                'backups.view',
                'backups.create',
                'backups.download',
                'backups.restore',
            ],
            'Yayasan' => [
                'dashboard.view',
                'schools.view',
                'teachers.view',
                'students.view',
                'grades.view',
                'report-cards.view',
            ],
            'Admin Jenjang' => [
                'dashboard.view',
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'roles.view',
                'roles.assign-users',
                'positions.view',
                'positions.create',
                'positions.update',
                'positions.delete',
                'schools.view',
                'schools.create',
                'schools.update',
                'schools.delete',
                'teachers.view',
                'teachers.create',
                'teachers.update',
                'teachers.delete',
                'students.view',
                'students.create',
                'students.update',
                'students.delete',
            ],
            'Waka Kurikulum' => [
                'dashboard.view',
                'levels.view',
                'teachers.view',
                'students.view',
                'academic-years.manage',
                'semesters.manage',
                'classes.manage',
                'rombels.manage',
                'subject-categories.manage',
                'subjects.manage',
                'assignments.manage',
                'grades.view',
                'report-cards.view',
                'report-cards.initial-validate',
            ],
            'Guru Mapel' => [
                'dashboard.view',
                'grades.view',
                'grades.create',
                'grades.update',
            ],
            'Wali Kelas' => [
                'dashboard.view',
                'students.view',
                'grades.view',
                'grades.create',
                'grades.update',
                'attendance.view',
                'attendance.create',
                'attendance.update',
                'report-cards.view',
                'report-cards.generate',
                'student-records.view',
                'student-records.create',
                'student-records.update',
                'student-records.delete',
            ],
            'Kepsek' => [
                'dashboard.view',
                'report-cards.view',
                'report-cards.validate',
            ],
        ];

        $this->assertDatabaseCount('roles', 7);
        $this->assertDatabaseCount('permissions', 56);
        $this->assertDatabaseCount('users', 2);

        foreach ($expectedPermissionsByRole as $roleName => $expectedPermissions) {
            $adminTest->syncRoles($roleName);

            $actualPermissions = Role::findByName($roleName, 'web')
                ->permissions
                ->pluck('name')
                ->sort()
                ->values()
                ->all();

            sort($expectedPermissions);

            $this->assertSame($expectedPermissions, $actualPermissions);
            $this->assertTrue($adminTest->hasRole($roleName));

            foreach ($expectedPermissions as $permission) {
                $this->assertTrue($adminTest->hasPermissionTo($permission));
            }
        }

        $this->assertTrue($adminTest->hasPermissionTo('report-cards.validate'));
        $this->assertFalse($adminTest->hasPermissionTo('report-cards.initial-validate'));
        $this->assertFalse($adminTest->hasPermissionTo('report-cards.generate'));
    }
}
