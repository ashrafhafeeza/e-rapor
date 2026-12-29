<?php

namespace App\Domains\Authentication\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    public const SYSTEM_ROLE_NAMES = [
        'IT Support Yayasan',
        'Yayasan',
        'Admin Jenjang',
        'Waka Kurikulum',
        'Guru Mapel',
        'Wali Kelas',
        'Kepsek',
    ];

    public const JENJANG_ASSIGNABLE_ROLE_NAMES = [
        'Waka Kurikulum',
        'Guru Mapel',
        'Wali Kelas',
        'Kepsek',
    ];

    protected $fillable = [
        'name',
        'guard_name',
        'nama_role',
        'deskripsi',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    public function isSystemRole(): bool
    {
        return in_array($this->name, self::SYSTEM_ROLE_NAMES, true);
    }
}
