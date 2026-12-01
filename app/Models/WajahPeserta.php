<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WajahPeserta extends Model
{
    use HasFactory;

    protected $table = 'wajah_peserta';

    protected $primaryKey = 'wajah_id';

    public $incrementing = true;

    protected $casts = [
        'face_embedding' => 'array',
    ];

    protected $fillable = [
        'peserta_id', 'foto_wajah_depan', 'foto_wajah_kiri', 'foto_wajah_kanan',
        'face_embedding', 'embedding_model',
    ];

    public function peserta()
    {
        return $this->belongsTo(PesertaMagang::class, 'peserta_id', 'peserta_id');
    }
}
