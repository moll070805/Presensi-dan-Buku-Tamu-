<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    use HasFactory;

    protected $table = 'login_log';

    protected $primaryKey = 'log_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $casts = [
        'waktu_login' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected $fillable = [
        'user_id', 'username_attempted', 'waktu_login', 'ip_address',
        'status_login', 'keterangan',
    ];
}
