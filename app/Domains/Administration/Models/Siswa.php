<?php

namespace App\Domains\Administration\Models;

use App\Domains\ReportCard\Models\NilaiEkstrakurikuler;
use App\Domains\ReportCard\Models\Prestasi;
use Database\Factories\Domains\Administration\Models\SiswaFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    /** @use HasFactory<SiswaFactory> */
    use HasFactory;

    protected $table = 'siswa';

    protected $fillable = [
        'sekolah_id',
        'nis',
        'nisn',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat',
        'no_hp',
        'email',
        'nama_ayah',
        'nama_ibu',
        'nama_wali',
        'pekerjaan_ayah',
        'pekerjaan_ibu',
        'foto',
        'status',
        'status_santri',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    protected static function newFactory(): Factory
    {
        return SiswaFactory::new();
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function anggotaRombels(): HasMany
    {
        return $this->hasMany(AnggotaRombel::class);
    }

    public function nilaiEkstrakurikulers(): HasMany
    {
        return $this->hasMany(NilaiEkstrakurikuler::class);
    }

    public function prestasis(): HasMany
    {
        return $this->hasMany(Prestasi::class);
    }
}
