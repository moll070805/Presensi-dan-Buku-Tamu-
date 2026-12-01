<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $primaryKey = 'pegawai_id';

    public $incrementing = true;

    protected $fillable = [
        'nip', 'employee_no', 'nama', 'photo_profile', 'phone', 'email', 'agama_id',
        'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'status_pegawai_id',
        'jabatan_id', 'unit_organisasi_id', 'pangkat_golongan_id',
    ];

    protected static function booted()
    {
        static::deleting(function ($pegawai) {
            if ($pegawai->user) {
                $pegawai->user->update(['is_active' => false]);
            }
        });
    }

    public function agama()
    {
        return $this->belongsTo(Agama::class, 'agama_id', 'agama_id');
    }

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'jabatan_id');
    }

    public function unit()
    {
        return $this->belongsTo(UnitOrganisasi::class, 'unit_organisasi_id', 'unit_organisasi_id');
    }

    public function statusPegawai()
    {
        return $this->belongsTo(StatusPegawai::class, 'status_pegawai_id', 'status_pegawai_id');
    }

    public function pangkat()
    {
        return $this->belongsTo(PangkatGolongan::class, 'pangkat_golongan_id', 'pangkat_golongan_id');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'pegawai_id', 'pegawai_id');
    }

    public static function generateEmployeeNo($nip = null): string
    {
        if ($nip) {
            return 'PG' . $nip;
        }
        $last = self::orderBy('pegawai_id', 'desc')->first();
        if (!$last || !preg_match('/^PG(\d+)$/', $last->employee_no, $matches)) {
            return 'PG01';
        }
        $num = (int) $matches[1] + 1;
        return 'PG' . str_pad($num, 2, '0', STR_PAD_LEFT);
    }
}
