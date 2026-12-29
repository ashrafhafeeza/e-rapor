<?php

namespace App\Domains\Administration\Models;

use Database\Factories\Domains\Administration\Models\JabatanFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    /** @use HasFactory<JabatanFactory> */
    use HasFactory;

    protected $table = 'jabatan';

    protected $fillable = [
        'jenjang_id',
        'kode_jabatan',
        'nama_jabatan',
        'deskripsi',
    ];

    protected static function newFactory(): Factory
    {
        return JabatanFactory::new();
    }

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function userJabatans(): HasMany
    {
        return $this->hasMany(UserJabatan::class);
    }
}
