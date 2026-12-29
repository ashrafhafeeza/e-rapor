<?php

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\Sekolah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class JenjangAccessService
{
    public function assignedJenjangId(User $user): ?int
    {
        if (! $this->hasAssignedJenjangScope($user)) {
            return null;
        }

        $jenjangId = $user->activeJenjangs()->value('jenjang.id');

        return $jenjangId === null ? null : (int) $jenjangId;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scopeQuery(Builder $query, User $user, ?string $schoolRelation = null): Builder
    {
        if (! $this->hasAssignedJenjangScope($user)) {
            return $query;
        }

        $jenjangId = $this->assignedJenjangId($user);

        if ($schoolRelation === null) {
            return $query->where('jenjang_id', $jenjangId);
        }

        return $query->whereHas(
            $schoolRelation,
            fn (Builder $schoolQuery) => $schoolQuery->where('jenjang_id', $jenjangId)
        );
    }

    /**
     * @return Collection<int, Sekolah>
     */
    public function availableSchools(User $user): Collection
    {
        return $this->scopeQuery(Sekolah::query()->with('jenjang'), $user)
            ->orderBy('nama_sekolah')
            ->orderBy('id')
            ->get();
    }

    public function assertJenjang(User $user, ?int $jenjangId): void
    {
        if (
            $this->hasAssignedJenjangScope($user)
            && ($jenjangId === null || $this->assignedJenjangId($user) !== $jenjangId)
        ) {
            abort(404);
        }
    }

    public function assertSchool(User $user, int $schoolId): void
    {
        if (! $this->hasAssignedJenjangScope($user)) {
            return;
        }

        $jenjangId = $this->assignedJenjangId($user);
        $schoolExists = Sekolah::query()
            ->whereKey($schoolId)
            ->where('jenjang_id', $jenjangId)
            ->exists();

        abort_unless($schoolExists, 404);
    }

    private function hasAssignedJenjangScope(User $user): bool
    {
        return $user->hasAnyRole(['Admin Jenjang', 'Waka Kurikulum']);
    }
}
