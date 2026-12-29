<?php

namespace App\Domains\Administration\Models;

use App\Domains\Assessment\Models\KomponenPenilaian;
use App\Models\User;
use Database\Factories\Domains\Administration\Models\JenjangFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jenjang extends Model
{
    /** @use HasFactory<JenjangFactory> */
    use HasFactory;

    protected $table = 'jenjang';

    protected $fillable = [
        'kode_jenjang',
        'nama_jenjang',
        'deskripsi',
    ];

    protected static function newFactory(): Factory
    {
        return JenjangFactory::new();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_jenjang')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function activeUsers(): BelongsToMany
    {
        return $this->users()->wherePivot('status', 'aktif');
    }

    public function jabatans(): HasMany
    {
        return $this->hasMany(Jabatan::class);
    }

    public function sekolahs(): HasMany
    {
        return $this->hasMany(Sekolah::class);
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function komponenPenilaians(): HasMany
    {
        return $this->hasMany(KomponenPenilaian::class);
    }
}
