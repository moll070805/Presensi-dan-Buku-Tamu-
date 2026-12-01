<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusPegawai extends Model
{
    protected $table = 'status_pegawai';

    protected $primaryKey = 'status_pegawai_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['nama_status'];
}
