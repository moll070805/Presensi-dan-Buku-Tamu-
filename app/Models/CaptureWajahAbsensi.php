<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CaptureWajahAbsensi extends Model
{
    use HasFactory;

    protected $table = 'capture_wajah_absensi';

    protected $primaryKey = 'capture_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $casts = [
        'captured_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected $fillable = [
        'peserta_id', 'camera_id', 'jenis_capture', 'file_path', 'captured_at',
    ];

    const JENIS_DEPAN = 'registrasi_depan';

    const JENIS_KIRI = 'registrasi_kiri';

    const JENIS_KANAN = 'registrasi_kanan';

    const JENIS_RECOGNITION = 'recognition';

    public function peserta()
    {
        return $this->belongsTo(PesertaMagang::class, 'peserta_id', 'peserta_id');
    }

    public function camera()
    {
        return $this->belongsTo(CameraAbsensi::class, 'camera_id', 'camera_id');
    }
}
