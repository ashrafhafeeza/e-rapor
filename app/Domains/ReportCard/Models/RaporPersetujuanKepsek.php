<?php

namespace App\Domains\ReportCard\Models;

use App\Models\User;
use Database\Factories\Domains\ReportCard\Models\RaporPersetujuanKepsekFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RaporPersetujuanKepsek extends Model
{
    /** @use HasFactory<RaporPersetujuanKepsekFactory> */
    use HasFactory;

    protected $table = 'rapor_persetujuan_kepsek';

    protected $fillable = [
        'rapor_id',
        'approver_id',
        'approver_role',
        'token',
        'signature',
        'content_hash',
        'approved_at',
        'revoked_at',
        'revocation_reason',
    ];

    protected $hidden = [
        'token',
        'signature',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): Factory
    {
        return RaporPersetujuanKepsekFactory::new();
    }

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function penerbitanErapor(): HasOne
    {
        return $this->hasOne(RaporPenerbitanErapor::class, 'persetujuan_kepsek_id');
    }
}
