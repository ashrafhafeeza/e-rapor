<?php

namespace Database\Seeders;

use App\Domains\Authentication\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByRole = [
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

        foreach ($permissionsByRole as $roleName => $permissions) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->firstOrFail();

            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
