<?php

namespace App\Domains\Administration\Models;

use Database\Factories\Domains\Administration\Models\RombelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rombel extends Model
{
    /** @use HasFactory<RombelFactory> */
    use HasFactory;

    protected $table = 'rombel';

    protected $fillable = [
        'sekolah_id',
        'kelas_id',
        'user_jabatan_id',
        'semester_id',
        'nama_rombel',
        'kapasitas',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
        ];
    }

    protected static function newFactory(): Factory
    {
        return RombelFactory::new();
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function userJabatan(): BelongsTo
    {
        return $this->belongsTo(UserJabatan::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function anggotaRombels(): HasMany
    {
        return $this->hasMany(AnggotaRombel::class);
    }
}
