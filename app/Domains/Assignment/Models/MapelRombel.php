<?php

namespace App\Domains\Assignment\Models;

use App\Domains\Administration\Models\Mapel;
use App\Domains\Administration\Models\Rombel;
use App\Domains\Administration\Models\Semester;
use Database\Factories\Domains\Assignment\Models\MapelRombelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MapelRombel extends Model
{
    /** @use HasFactory<MapelRombelFactory> */
    use HasFactory;

    protected $table = 'mapel_rombel';

    protected $fillable = [
        'mapel_id',
        'rombel_id',
        'semester_id',
        'nilai_kkm',
        'status_kkm',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'nilai_kkm' => 'decimal:2',
        ];
    }

    protected static function newFactory(): Factory
    {
        return MapelRombelFactory::new();
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function mengajars(): HasMany
    {
        return $this->hasMany(Mengajar::class);
    }
}
