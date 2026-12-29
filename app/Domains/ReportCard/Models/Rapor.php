<?php

namespace App\Domains\ReportCard\Models;

use App\Domains\Administration\Models\AnggotaRombel;
use App\Domains\Administration\Models\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rapor extends Model
{
    protected $table = 'rapor';

    protected $fillable = [
        'anggota_rombel_id',
        'semester_id',
        'status',
        'content_hash',
        'predikat_spiritual',
        'deskripsi_spiritual',
        'predikat_sosial',
        'deskripsi_sosial',
        'catatan_wali',
        'status_kenaikan',
        'kelas_tujuan',
    ];

    public function anggotaRombel(): BelongsTo
    {
        return $this->belongsTo(AnggotaRombel::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function signaturesAwal(): HasMany
    {
        return $this->hasMany(RaporSignatureAwal::class, 'rapor_id');
    }

    public function signaturesWali(): HasMany
    {
        return $this->hasMany(RaporSignatureWali::class, 'rapor_id');
    }

    public function persetujuanKepsek(): HasMany
    {
        return $this->hasMany(RaporPersetujuanKepsek::class, 'rapor_id');
    }
}
