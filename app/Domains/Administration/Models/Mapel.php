<?php

namespace App\Domains\Administration\Models;

use Database\Factories\Domains\Administration\Models\MapelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mapel extends Model
{
    /** @use HasFactory<MapelFactory> */
    use HasFactory;

    protected $table = 'mapel';

    protected $fillable = [
        'jenjang_id',
        'kategori_mapel_id',
        'kode_mapel',
        'nama_mapel',
        'deskripsi',
        'status',
    ];

    protected static function newFactory(): Factory
    {
        return MapelFactory::new();
    }

    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function kategoriMapel(): BelongsTo
    {
        return $this->belongsTo(KategoriMapel::class);
    }
}
