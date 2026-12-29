<?php

namespace App\Domains\ReportCard\Models;

use Database\Factories\Domains\ReportCard\Models\EkstrakurikulerFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ekstrakurikuler extends Model
{
    /** @use HasFactory<EkstrakurikulerFactory> */
    use HasFactory;

    protected $table = 'ekstrakurikuler';

    protected $fillable = [
        'nama_ekstrakurikuler',
        'pembina',
        'deskripsi',
    ];

    protected static function newFactory(): Factory
    {
        return EkstrakurikulerFactory::new();
    }

    public function nilaiEkstrakurikulers(): HasMany
    {
        return $this->hasMany(NilaiEkstrakurikuler::class);
    }
}
