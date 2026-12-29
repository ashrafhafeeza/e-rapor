<?php

namespace App\Domains\Administration\Models;

use App\Domains\ReportCard\Models\PengaturanRapor;
use Database\Factories\Domains\Administration\Models\SekolahFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sekolah extends Model
{
    /** @use HasFactory<SekolahFactory> */
    use HasFactory;

    protected $table = 'sekolah';

    protected $fillable = [
        'jenjang_id',
        'nama_sekolah',
        'npsn',
        'alamat',
        'kelurahan',
        'kecamatan',
        'kabupaten',
        'kota',
        'provinsi',
        'kode_pos',
        'telepon',
        'email',
        'website',
        'logo',
        'status',
    ];

    protected static function newFactory(): Factory
    {
        return SekolahFactory::new();
    }

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function gurus(): HasMany
    {
        return $this->hasMany(Guru::class);
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function tahunAjarans(): HasMany
    {
        return $this->hasMany(TahunAjaran::class);
    }

    public function rombels(): HasMany
    {
        return $this->hasMany(Rombel::class);
    }

    public function userJabatans(): HasMany
    {
        return $this->hasMany(UserJabatan::class);
    }

    public function pengaturanRapor(): HasOne
    {
        return $this->hasOne(PengaturanRapor::class);
    }
}
