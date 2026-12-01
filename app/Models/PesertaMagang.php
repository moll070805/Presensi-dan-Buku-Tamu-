<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PesertaMagang extends Model
{
    use HasFactory;

    protected $table = 'peserta_magang';

    protected $primaryKey = 'peserta_id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nama', 'nik', 'nim', 'nama_lembaga', 'program_studi', 'bidang_magang',
        'periode_mulai', 'periode_selesai', 'jenis_kelamin', 'agama_id',
        'pembimbing_lembaga', 'pembimbing_user_id', 'status',
        'user_id', 'employee_no', 'tempat_lahir', 'tanggal_lahir', 'alamat',
        'foto_profil', 'foto_ktp', 'verified',
    ];

    protected $casts = [
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'tanggal_lahir' => 'date',
        'verified' => 'boolean',
    ];

    protected $hidden = ['nik'];

    protected $appends = ['nik_masked', 'nama_lengkap', 'id'];

    protected static function booted()
    {
        static::updated(function ($peserta) {
            if ($peserta->user) {
                $peserta->user->update([
                    'nama_lengkap' => $peserta->nama,
                    'alamat' => $peserta->alamat,
                    'foto' => $peserta->foto_profil,
                ]);
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'peserta_id';
    }

    public function getIdAttribute()
    {
        return $this->peserta_id;
    }

    public function getNamaLengkapAttribute(): ?string
    {
        return $this->nama;
    }

    public function setNamaLengkapAttribute($v): void
    {
        $this->attributes['nama'] = $v;
    }

    public function getNikMaskedAttribute(): ?string
    {
        if (! $this->nik) {
            return null;
        }
        $nik = (string) $this->nik;
        if (strlen($nik) < 8) {
            return str_repeat('*', strlen($nik));
        }

        return substr($nik, 0, 4).str_repeat('*', strlen($nik) - 8).substr($nik, -4);
    }

    public function toMaskedArray(): array
    {
        $arr = $this->toArray();
        $arr['id'] = $this->peserta_id;
        $arr['nik_masked'] = $this->nik_masked;
        unset($arr['nik']);

        return $arr;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pembimbing()
    {
        return $this->belongsTo(User::class, 'pembimbing_user_id');
    }

    public function agama()
    {
        return $this->belongsTo(Agama::class, 'agama_id', 'agama_id');
    }

    public function wajah()
    {
        return $this->hasOne(WajahPeserta::class, 'peserta_id', 'peserta_id');
    }

    public function identitas()
    {
        return $this->hasOne(IdentitasHikvision::class, 'peserta_id', 'peserta_id');
    }

    public function captures()
    {
        return $this->hasMany(CaptureWajahAbsensi::class, 'peserta_id', 'peserta_id');
    }

    public function presensis()
    {
        return $this->hasMany(Presensi::class, 'peserta_id', 'peserta_id');
    }

    const STATUS_AKTIF = 'aktif';

    const STATUS_SELESAI = 'selesai';

    const STATUS_NONAKTIF = 'nonaktif';

    const STATUSES = [
        self::STATUS_AKTIF,
        self::STATUS_SELESAI,
        self::STATUS_NONAKTIF,
    ];

    public function isActive()
    {
        return $this->status === self::STATUS_AKTIF && $this->verified;
    }

    protected static $hasPembimbingCol = null;

    public static function hasPembimbingCol(): bool
    {
        if (self::$hasPembimbingCol === null) {
            self::$hasPembimbingCol = Schema::hasColumn('peserta_magang', 'pembimbing_user_id');
        }

        return self::$hasPembimbingCol;
    }

    public function getPembimbingIdSafe(): int|string|null
    {
        return self::hasPembimbingCol() ? $this->pembimbing_user_id : null;
    }
}
