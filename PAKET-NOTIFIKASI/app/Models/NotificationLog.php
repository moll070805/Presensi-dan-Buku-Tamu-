<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $table = 'notification_logs';

    protected $primaryKey = 'notif_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'notif_id',
        'user_id',
        'role',
        'channel',
        'status',
        'error',
        'attempts',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
