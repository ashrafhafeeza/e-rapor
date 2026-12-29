<?php

namespace App\Domains\ReportCard\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaporSignatureAwal extends Model
{
    protected $table = 'rapor_signature_awal';

    protected $fillable = [
        'rapor_id',
        'token',
        'signature',
        'signer_id',
        'signer_role',
        'signed_at',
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
            'signed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class);
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_id');
    }
}
