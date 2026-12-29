<?php

namespace App\Domains\Administration\Models;

use App\Domains\Assessment\Models\Nilai;
use App\Domains\Attendance\Models\Absensi;
use Database\Factories\Domains\Administration\Models\AnggotaRombelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnggotaRombel extends Model
{
    /** @use HasFactory<AnggotaRombelFactory> */
    use HasFactory;

    protected $table = 'anggota_rombel';

    protected $fillable = [
        'rombel_id',
        'siswa_id',
        'status',
    ];

    protected static function newFactory(): Factory
    {
        return AnggotaRombelFactory::new();
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }
}
