<?php

namespace App\Domains\Administration\Models;

use Database\Factories\Domains\Administration\Models\KategoriMapelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriMapel extends Model
{
    /** @use HasFactory<KategoriMapelFactory> */
    use HasFactory;

    protected $table = 'kategori_mapel';

    protected $fillable = [
        'jenjang_id',
        'kode_kategori',
        'nama_kategori',
        'deskripsi',
        'status',
    ];

    protected static function newFactory(): Factory
    {
        return KategoriMapelFactory::new();
    }

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function mapels(): HasMany
    {
        return $this->hasMany(Mapel::class);
    }
}
