<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    protected $fillable = ['tanggal', 'nama', 'jenis', 'is_active'];

    protected $casts = ['tanggal' => 'date', 'is_active' => 'boolean'];

    public function isActiveOn($date): bool
    {
        return $this->is_active && $this->tanggal->isSameDay($date);
    }
}
