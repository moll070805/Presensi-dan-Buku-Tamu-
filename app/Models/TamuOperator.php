<?php

namespace App\Models;

use App\Models\Concerns\HasNoUrut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class TamuOperator extends Authenticatable implements JWTSubject
{
    use HasFactory, HasNoUrut, HasUuids;

    protected $connection = 'mysql_tamu';

    protected $table = 'tamu_operators';

    protected $fillable = [
        'nama',
        'username',
        'email',
        'no_telp',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'guard' => 'tamu',
            'role' => 'operator',
            'username' => $this->username,
        ];
    }
}
