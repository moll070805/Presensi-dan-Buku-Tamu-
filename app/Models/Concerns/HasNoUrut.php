<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Schema;

trait HasNoUrut
{
    protected static array $noUrutKolomTersedia = [];

    protected static function bootHasNoUrut(): void
    {
        static::creating(function ($model) {
            if (array_key_exists('no_urut', $model->getAttributes()) && $model->no_urut !== null) {
                return;
            }

            if (! static::kolomNoUrutTersedia($model)) {
                return;
            }

            try {
                $max = $model->newQueryWithoutScopes()->max('no_urut');

                $model->no_urut = (int) $max + 1;
            } catch (\Throwable $e) {
                // Nomor urut hanya untuk tampilan, jadi penyimpanan data tidak boleh gagal karenanya.
                unset($model->no_urut);
            }
        });
    }

    protected static function kolomNoUrutTersedia($model): bool
    {
        $key = $model->getConnectionName().'.'.$model->getTable();

        // Hanya hasil 'tersedia' yang disimpan; hasil negatif tidak di-cache supaya
        // migrasi yang baru berjalan di proses yang sama tetap langsung dipakai.
        if (! empty(self::$noUrutKolomTersedia[$key])) {
            return true;
        }

        try {
            $tersedia = Schema::connection($model->getConnectionName())
                ->hasColumn($model->getTable(), 'no_urut');
        } catch (\Throwable $e) {
            return false;
        }

        if ($tersedia) {
            self::$noUrutKolomTersedia[$key] = true;
        }

        return $tersedia;
    }
}
