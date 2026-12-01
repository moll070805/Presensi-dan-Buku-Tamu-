<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IdentitasHikvision extends Model
{
    use HasFactory;

    protected $table = 'identitas_hikvision';

    protected $primaryKey = 'identitas_id';

    public $incrementing = true;

    protected $casts = [
        'synced_at' => 'datetime',
    ];

    protected $fillable = [
        'camera_id', 'employee_no', 'jenis_identitas', 'peserta_id',
        'tamu_id', 'pegawai_id', 'status_sync', 'synced_at',
    ];

    public function camera()
    {
        return $this->belongsTo(CameraAbsensi::class, 'camera_id', 'camera_id');
    }

    public function peserta()
    {
        return $this->belongsTo(PesertaMagang::class, 'peserta_id', 'peserta_id');
    }

    public function tamu()
    {
        return $this->belongsTo(Tamu::class, 'tamu_id', 'id');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'pegawai_id');
    }
}
