<?php

namespace App\Domains\Assignment\Models;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Sekolah;
use App\Domains\Administration\Models\Semester;
use Database\Factories\Domains\Assignment\Models\PenugasanGuruFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenugasanGuru extends Model
{
    /** @use HasFactory<PenugasanGuruFactory> */
    use HasFactory;

    protected $table = 'penugasan_guru';

    protected $fillable = [
        'guru_id',
        'sekolah_id',
        'semester_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    protected static function newFactory(): Factory
    {
        return PenugasanGuruFactory::new();
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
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
