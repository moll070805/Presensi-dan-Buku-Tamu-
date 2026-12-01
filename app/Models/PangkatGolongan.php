<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PangkatGolongan extends Model
{
    protected $table = 'pangkat_golongan';

    protected $primaryKey = 'pangkat_golongan_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['nama_pangkat', 'status_pegawai_id'];
}
