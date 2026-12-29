<?php

namespace App\Domains\Administration\Models;

use App\Models\User;
use Database\Factories\Domains\Administration\Models\UserJabatanFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserJabatan extends Model
{
    /** @use HasFactory<UserJabatanFactory> */
    use HasFactory;

    protected $table = 'user_jabatan';

    protected $fillable = [
        'user_id',
        'jabatan_id',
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
        return UserJabatanFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
