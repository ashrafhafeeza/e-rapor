<?php

namespace App\Domains\Assessment\Models;

use Database\Factories\Domains\Assessment\Models\DetailNilaiFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailNilai extends Model
{
    /** @use HasFactory<DetailNilaiFactory> */
    use HasFactory;

    protected $table = 'detail_nilai';

    protected $fillable = [
        'nilai_id',
        'komponen_penilaian_id',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
        ];
    }

    protected static function newFactory(): Factory
    {
        return DetailNilaiFactory::new();
    }

    public function nilai(): BelongsTo
    {
        return $this->belongsTo(Nilai::class);
    }

    public function komponenPenilaian(): BelongsTo
    {
        return $this->belongsTo(KomponenPenilaian::class);
    }
}
