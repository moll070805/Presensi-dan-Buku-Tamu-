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
        'pegawai_id',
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

    protected static function booted()
    {
        static::updated(function ($user) {
            if ($user->role === 'peserta' && $user->peserta) {
                $user->peserta->update([
                    'nama' => $user->nama_lengkap,
                    'alamat' => $user->alamat,
                    'foto_profil' => $user->foto,
                ]);
            }
        });
    }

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

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'pegawai_id');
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

    const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_PETUGAS,
        self::ROLE_PESERTA,
        self::ROLE_PEMBIMBING,
        self::ROLE_KABID,
    ];
}
