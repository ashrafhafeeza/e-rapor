<?php

namespace App\Domains\Assessment\Models;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Assignment\Models\Mengajar;
use Database\Factories\Domains\Assessment\Models\NilaiFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nilai extends Model
{
    /** @use HasFactory<NilaiFactory> */
    use HasFactory;

    protected $table = 'nilai';

    protected $fillable = [
        'mengajar_id',
        'anggota_rombel_id',
    ];

    protected static function newFactory(): Factory
    {
        return NilaiFactory::new();
    }

    public function mengajar(): BelongsTo
    {
        return $this->belongsTo(Mengajar::class);
    }

    public function anggotaRombel(): BelongsTo
    {
        return $this->belongsTo(AnggotaRombel::class);
    }

    public function detailNilai(): HasMany
    {
        return $this->hasMany(DetailNilai::class);
    }
}
