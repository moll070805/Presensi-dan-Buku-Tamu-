<?php

namespace App\Models;

use App\Models\Concerns\HasNoUrut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tamu extends Model
{
    use HasFactory, HasNoUrut, HasUuids;

    protected $connection = 'mysql_tamu';

    protected $table = 'tamu';

    protected $fillable = [
        'nama',
        'nik',
        'alamat',
        'instansi',
        'no_telp',
        'email',
        'foto',
        'foto_wajah_kiri',
        'foto_wajah_kanan',
        'employee_no',
    ];

    // Relations
    public function kunjungans()
    {
        return $this->hasMany(Kunjungan::class);
    }

    public function faceData()
    {
        return $this->hasMany(TamuFaceData::class);
    }
}
