<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Semester;
use Database\Factories\Domains\Attendance\Models\AbsensiFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    /** @use HasFactory<AbsensiFactory> */
    use HasFactory;

    protected $table = 'absensi';

    protected $fillable = [
        'anggota_rombel_id',
        'semester_id',
        'sakit',
        'izin',
        'alpa',
        'total_hadir',
    ];

    protected function casts(): array
    {
        return [
            'sakit' => 'integer',
            'izin' => 'integer',
            'alpa' => 'integer',
            'total_hadir' => 'integer',
        ];
    }

    protected static function newFactory(): Factory
    {
        return AbsensiFactory::new();
    }

    public function anggotaRombel(): BelongsTo
    {
        return $this->belongsTo(AnggotaRombel::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
