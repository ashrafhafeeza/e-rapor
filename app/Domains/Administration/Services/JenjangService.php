<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Jenjang;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JenjangService
{
    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = Jenjang::query()
            ->orderBy('nama_jenjang')
            ->orderBy('id');

        if ($user->hasRole('Admin Jenjang')) {
            $query->whereHas('activeUsers', function (Builder $users) use ($user): void {
                $users->whereKey($user->getKey());
            });
        }

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $query->where(function (Builder $query) use ($search): void {
                $query->where('kode_jenjang', 'like', $search)
                    ->orWhere('nama_jenjang', 'like', $search);
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array{kode_jenjang: string, nama_jenjang: string, deskripsi?: string|null}  $attributes
     */
    public function create(array $attributes): Jenjang
    {
        return Jenjang::query()->create($attributes);
    }

    /**
     * @param  array{kode_jenjang: string, nama_jenjang: string, deskripsi?: string|null}  $attributes
     */
    public function update(Jenjang $jenjang, array $attributes): Jenjang
    {
        $jenjang->update($attributes);

        return $jenjang->refresh();
    }

    public function delete(Jenjang $jenjang): bool
    {
        foreach (['jabatan', 'sekolah', 'kelas', 'kategori_mapel', 'mapel', 'user_jenjang'] as $table) {
            if (
                Schema::hasTable($table)
                && DB::table($table)->where('jenjang_id', $jenjang->id)->exists()
            ) {
                return false;
            }
        }

        return $jenjang->delete() ?? false;
    }
}
