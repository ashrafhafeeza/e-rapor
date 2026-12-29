<?php

namespace App\Models;

use App\Domains\Administration\Models\Guru;
use App\Domains\Administration\Models\Jenjang;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
        'foto_profil',
        'status',
        'last_login',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    public function jenjangs(): BelongsToMany
    {
        return $this->belongsToMany(Jenjang::class, 'user_jenjang')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function activeJenjangs(): BelongsToMany
    {
        return $this->jenjangs()->wherePivot('status', 'aktif');
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }
}
