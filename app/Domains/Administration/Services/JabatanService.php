<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Jabatan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JabatanService
{
    public function __construct(private JenjangAccessService $jenjangAccess) {}

    /**
     * @param  array{search?: string|null}  $filters
     */
    public function paginate(array $filters, User $user): LengthAwarePaginator
    {
        $query = $this->jenjangAccess->scopeQuery(Jabatan::query(), $user)
            ->orderBy('nama_jabatan')
            ->orderBy('id');

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $query->where(function (Builder $query) use ($search): void {
                $query->where('kode_jabatan', 'like', $search)
                    ->orWhere('nama_jabatan', 'like', $search);
            });
        }

        return $query->paginate(15)->withQueryString();
    }

    /**
     * @param  array{kode_jabatan: string, nama_jabatan: string, deskripsi?: string|null}  $attributes
     */
    public function create(array $attributes, User $user): Jabatan
    {
        $jenjangId = $this->jenjangAccess->assignedJenjangId($user);
        abort_if($user->hasRole('Admin Jenjang') && $jenjangId === null, 403);
        $attributes['jenjang_id'] = $jenjangId;

        return Jabatan::query()->create($attributes);
    }

    /**
     * @param  array{kode_jabatan: string, nama_jabatan: string, deskripsi?: string|null}  $attributes
     */
    public function update(Jabatan $jabatan, array $attributes, User $user): Jabatan
    {
        $this->jenjangAccess->assertJenjang($user, $jabatan->jenjang_id);
        $jabatan->update($attributes);

        return $jabatan->refresh();
    }

    public function delete(Jabatan $jabatan, User $user): bool
    {
        $this->jenjangAccess->assertJenjang($user, $jabatan->jenjang_id);

        if (
            Schema::hasTable('user_jabatan')
            && DB::table('user_jabatan')->where('jabatan_id', $jabatan->id)->exists()
        ) {
            return false;
        }

        return $jabatan->delete() ?? false;
    }
}
