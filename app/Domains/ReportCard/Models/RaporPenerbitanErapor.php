<?php

namespace App\Domains\ReportCard\Models;

use App\Models\User;
use Database\Factories\Domains\ReportCard\Models\RaporPenerbitanEraporFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaporPenerbitanErapor extends Model
{
    /** @use HasFactory<RaporPenerbitanEraporFactory> */
    use HasFactory;

    protected $table = 'rapor_penerbitan_erapor';

    protected $fillable = [
        'persetujuan_kepsek_id',
        'publisher_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    protected static function newFactory(): Factory
    {
        return RaporPenerbitanEraporFactory::new();
    }

    public function persetujuanKepsek(): BelongsTo
    {
        return $this->belongsTo(RaporPersetujuanKepsek::class, 'persetujuan_kepsek_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }
}
