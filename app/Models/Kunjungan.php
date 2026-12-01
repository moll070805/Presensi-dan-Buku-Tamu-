<?php

namespace App\Models;

use App\Models\Concerns\HasNoUrut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kunjungan extends Model
{
    use HasFactory, HasNoUrut, HasUuids;

    protected $connection = 'mysql_tamu';

    protected $table = 'kunjungan';

    protected $fillable = [
        'tamu_id',
        'camera_id',
        'face_data_id',
        'user_id',
        'tujuan',
        'bertemu',
        'waktu_in',
        'waktu_out',
        'catatan',
        'kamera_asal',
    ];

    protected $casts = [
        'waktu_in' => 'datetime',
        'waktu_out' => 'datetime',
    ];

    // Relations
    public function tamu()
    {
        return $this->belongsTo(Tamu::class);
    }
}
