<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CameraAbsensi extends Model
{
    use HasFactory;

    protected $table = 'camera_absensi';

    protected $primaryKey = 'camera_id';

    public $incrementing = true;

    protected $fillable = [
        'nama_camera', 'jenis_camera', 'lokasi', 'device_identifier',
        'ip_address', 'status',
    ];
}
