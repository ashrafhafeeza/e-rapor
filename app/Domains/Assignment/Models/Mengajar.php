<?php

namespace App\Domains\Assignment\Models;

use App\Domains\Assessment\Models\Nilai;
use Database\Factories\Domains\Assignment\Models\MengajarFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mengajar extends Model
{
    /** @use HasFactory<MengajarFactory> */
    use HasFactory;

    protected $table = 'mengajar';

    protected $fillable = [
        'penugasan_guru_id',
        'mapel_rombel_id',
        'status',
    ];

    protected static function newFactory(): Factory
    {
        return MengajarFactory::new();
    }

    public function penugasanGuru(): BelongsTo
    {
        return $this->belongsTo(PenugasanGuru::class);
    }

    public function mapelRombel(): BelongsTo
    {
        return $this->belongsTo(MapelRombel::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
