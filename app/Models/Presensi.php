<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Presensi extends Model
{
    use HasFactory;

    protected $table = 'presensi';

    protected $fillable = [
        'peserta_id',
        'camera_id',
        'wajah_id',
        'hik_event_id',
        'waktu_in',
        'waktu_out',
        'foto_in',
        'foto_out',
        'status',
        'catatan',
        'catatan_masuk',
        'catatan_keluar',
        'is_terlambat',
        'terlambat_menit',
        'is_pulang_cepat',
        'pulang_cepat_menit',
    ];

    protected $casts = [
        'peserta_id' => 'integer',
        'waktu_in' => 'datetime',
        'waktu_out' => 'datetime',
        'is_terlambat' => 'boolean',
        'terlambat_menit' => 'integer',
        'is_pulang_cepat' => 'boolean',
        'pulang_cepat_menit' => 'integer',
    ];

    public function peserta()
    {
        return $this->belongsTo(PesertaMagang::class, 'peserta_id', 'peserta_id');
    }

    public function camera()
    {
        return $this->belongsTo(CameraAbsensi::class, 'camera_id', 'camera_id');
    }

    public function wajah()
    {
        return $this->belongsTo(WajahPeserta::class, 'wajah_id', 'wajah_id');
    }

    public function hikEvent()
    {
        return $this->belongsTo(HikvisionEvent::class, 'hik_event_id', 'event_id');
    }

    const STATUS_MASUK = 'masuk';

    const STATUS_KELUAR = 'keluar';

    const STATUS_TERLAMBAT = 'terlambat';

    const STATUS_IZIN = 'IZIN';

    const STATUS_SAKIT = 'SAKIT';

    const STATUS_ALPA = 'ALPA';

    const STATUSES = [
        self::STATUS_MASUK,
        self::STATUS_KELUAR,
        self::STATUS_TERLAMBAT,
        self::STATUS_IZIN,
        self::STATUS_SAKIT,
        self::STATUS_ALPA,
    ];
}
