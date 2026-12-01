<?php

namespace App\Http\Requests\Presensi;

use Illuminate\Foundation\Http\FormRequest;

class PresensiMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'foto' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'peserta_id' => 'nullable|uuid|exists:peserta,id',
        ];
    }
}
