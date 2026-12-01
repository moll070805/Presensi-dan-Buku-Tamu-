<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HikvisionEvent extends Model
{
    use HasFactory;

    protected $table = 'hikvision_events';

    protected $primaryKey = 'event_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $casts = [
        'occurred_at' => 'datetime',
        'processed_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected $fillable = [
        'camera_id', 'serial_no', 'employee_no', 'wajah_id', 'peserta_id',
        'tamu_id', 'pegawai_id', 'occurred_at', 'processed_at', 'result', 'error_message',
    ];

    const RESULT_PEGAWAI = 'pegawai';

    public function camera()
    {
        return $this->belongsTo(CameraAbsensi::class, 'camera_id', 'camera_id');
    }

    public function wajah()
    {
        return $this->belongsTo(WajahPeserta::class, 'wajah_id', 'wajah_id');
    }

    public function peserta()
    {
        return $this->belongsTo(PesertaMagang::class, 'peserta_id', 'peserta_id');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'pegawai_id');
    }

    public function presensi()
    {
        return $this->hasOne(Presensi::class, 'hik_event_id', 'event_id');
    }
}
