<?php

namespace App\Models;

use App\Models\Concerns\HasNoUrut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TamuFaceData extends Model
{
    use HasFactory, HasNoUrut, HasUuids;

    protected $connection = 'mysql_tamu';

    protected $table = 'tamu_face_data';

    protected $fillable = [
        'tamu_id',
        'embedding',
        'foto_wajah',
        'foto_wajah_kiri',
        'foto_wajah_kanan',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'embedding' => 'array',
    ];

    protected $hidden = ['embedding'];

    public function tamu()
    {
        return $this->belongsTo(Tamu::class);
    }
}
