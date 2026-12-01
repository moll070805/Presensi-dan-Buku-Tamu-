<?php

namespace App\Http\Requests\Presensi;

use Illuminate\Foundation\Http\FormRequest;

class PresensiKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'presensi_id' => 'required|integer|exists:presensi,id',
            'foto' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
        ];
    }

    public function messages(): array
    {
        return [
            'presensi_id.required' => 'ID presensi wajib diisi',
            'presensi_id.exists' => 'Data presensi tidak ditemukan',
            'foto.image' => 'Foto harus berupa gambar',
            'foto.max' => 'Ukuran foto maksimal 2MB',
        ];
    }
}
