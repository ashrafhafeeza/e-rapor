<?php

namespace App\Domains\ReportCard\Models;

use App\Domains\Administration\Models\Siswa;
use Database\Factories\Domains\ReportCard\Models\NilaiEkstrakurikulerFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiEkstrakurikuler extends Model
{
    /** @use HasFactory<NilaiEkstrakurikulerFactory> */
    use HasFactory;

    protected $table = 'nilai_ekstrakurikuler';

    protected $fillable = [
        'siswa_id',
        'ekstrakurikuler_id',
        'predikat',
        'keterangan',
    ];

    protected static function newFactory(): Factory
    {
        return NilaiEkstrakurikulerFactory::new();
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function ekstrakurikuler(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class);
    }
}
