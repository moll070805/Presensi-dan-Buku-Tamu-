<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $connection = 'mysql';

    protected $table = 'users';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'username',
        'nama_lengkap',
        'password',
        'email',
        'foto',
        'no_telp',
        'alamat',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'role' => 'string',
        'last_login_at' => 'datetime',
    ];

    // JWT Methods
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'user_id' => $this->id,
            'username' => $this->username,
            'role' => $this->role,
            'peserta_id' => $this->peserta ? $this->peserta->id : null,
        ];
    }

    // Relations
    public function peserta()
    {
        return $this->hasOne(PesertaMagang::class, 'user_id');
    }

    public function pesertaBinaan()
    {
        return $this->hasMany(PesertaMagang::class, 'pembimbing_user_id');
    }

    public function kunjungans()
    {
        return $this->hasMany(Kunjungan::class, 'user_id');
    }

    // Constants
    const ROLE_ADMIN = 'admin';

    const ROLE_PETUGAS = 'petugas';

    const ROLE_PESERTA = 'peserta';

    const ROLE_PEMBIMBING = 'pembimbing';

    const ROLE_KABID = 'kabid';

    const ROLE_PENGELOLA = 'pengelola';

    const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_PETUGAS,
        self::ROLE_PESERTA,
        self::ROLE_PEMBIMBING,
        self::ROLE_KABID,
        self::ROLE_PENGELOLA,
    ];
}
