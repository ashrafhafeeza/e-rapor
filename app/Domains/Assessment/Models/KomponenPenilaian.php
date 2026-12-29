<?php

namespace App\Domains\Assessment\Models;

use App\Domains\Administration\Models\Jenjang;
use Database\Factories\Domains\Assessment\Models\KomponenPenilaianFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KomponenPenilaian extends Model
{
    /** @use HasFactory<KomponenPenilaianFactory> */
    use HasFactory;

    protected $table = 'komponen_penilaian';

    protected $fillable = [
        'jenjang_id',
        'nama_komponen',
        'bobot',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'decimal:2',
        ];
    }

    protected static function newFactory(): Factory
    {
        return KomponenPenilaianFactory::new();
    }

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function detailNilai(): HasMany
    {
        return $this->hasMany(DetailNilai::class);
    }
}
