<?php

namespace App\Domains\ReportCard\Models;

use App\Domains\Administration\Models\Sekolah;
use Database\Factories\Domains\ReportCard\Models\PengaturanRaporFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanRapor extends Model
{
    /** @use HasFactory<PengaturanRaporFactory> */
    use HasFactory;

    protected $table = 'pengaturan_rapor';

    protected $fillable = [
        'sekolah_id',
        'nama_kepala_sekolah',
        'nip_kepala_sekolah',
        'tempat_terbit',
        'tanggal_terbit',
        'logo_rapor',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
        ];
    }

    protected static function newFactory(): Factory
    {
        return PengaturanRaporFactory::new();
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }
}
