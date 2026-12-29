<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Jenjang;
use App\Domains\Administration\Models\Kelas;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KelasService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @return array<int, int>
     */
    public function allowedLevels(User $user): array
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        if ($jenjangId === null) {
            return [];
        }

        return match (Jenjang::query()->whereKey($jenjangId)->value('kode_jenjang')) {
            'SD' => range(1, 6),
            'SMP' => range(7, 9),
            'SMA', 'SMK' => range(10, 12),
            default => [],
        };
    }

    public function paginate(User $user): LengthAwarePaginator
    {
        return $this->jenjangAccess->scopeQuery(
            Kelas::query()->with('jenjang')->withCount('rombels'),
            $user
        )->orderBy('tingkat')->orderBy('id')->paginate(15);
    }

    /**
     * @param  array{jenjang_id: int, tingkat: int, nama_kelas: string, status: string}  $attributes
     */
    public function create(array $attributes, User $user): Kelas
    {
        $jenjangId = (int) $attributes['jenjang_id'];
        $this->jenjangAccess->assertJenjang($user, $jenjangId);
        abort_unless(in_array((int) $attributes['tingkat'], $this->allowedLevels($user), true), 404);

        $attributes['tingkat'] = (int) $attributes['tingkat'];

        return Kelas::query()->create($attributes);
    }

    /**
     * @param  array{jenjang_id: int, tingkat: int, nama_kelas: string, status: string}  $attributes
     */
    public function update(Kelas $kelas, array $attributes, User $user): bool
    {
        $jenjangId = (int) $attributes['jenjang_id'];
        $this->jenjangAccess->assertJenjang($user, $kelas->jenjang_id);
        $this->jenjangAccess->assertJenjang($user, $jenjangId);
        abort_unless(in_array((int) $attributes['tingkat'], $this->allowedLevels($user), true), 404);

        $attributes['tingkat'] = (int) $attributes['tingkat'];

        if (
            ($jenjangId !== $kelas->jenjang_id || $attributes['tingkat'] !== $kelas->tingkat)
            && $kelas->rombels()->exists()
        ) {
            return false;
        }

        $kelas->update($attributes);

        return true;
    }

    public function delete(Kelas $kelas, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $kelas->jenjang_id);

        if ($kelas->rombels()->exists()) {
            return false;
        }

        return $kelas->delete() ?? false;
    }
}
