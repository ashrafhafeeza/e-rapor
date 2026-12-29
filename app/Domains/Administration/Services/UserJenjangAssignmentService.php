<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Jenjang;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserJenjangAssignmentService
{
    /**
     * @return Collection<int, Jenjang>
     */
    public function availableJenjangs(): Collection
    {
        return Jenjang::query()
            ->orderBy('nama_jenjang')
            ->orderBy('id')
            ->get(['id', 'nama_jenjang']);
    }

    public function synchronize(User $user, ?int $jenjangId, bool $assignRegardlessOfRole = false): void
    {
        if ((! $assignRegardlessOfRole && ! $user->hasRole('Admin Jenjang')) || $jenjangId === null) {
            $user->jenjangs()->detach();

            return;
        }

        $user->jenjangs()->sync([
            $jenjangId => ['status' => 'aktif'],
        ]);
    }
}
