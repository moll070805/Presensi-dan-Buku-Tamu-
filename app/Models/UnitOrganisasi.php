<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitOrganisasi extends Model
{
    protected $table = 'unit_organisasi';

    protected $primaryKey = 'unit_organisasi_id';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = ['nama_unit'];
}
