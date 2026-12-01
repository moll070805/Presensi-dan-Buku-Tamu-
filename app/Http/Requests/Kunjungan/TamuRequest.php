<?php

namespace App\Http\Requests\Kunjungan;

use Illuminate\Foundation\Http\FormRequest;

class TamuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|min:3|max:100',
            'nik' => 'nullable|string|max:30',
            'alamat' => 'nullable|string',
            'employee_no' => 'nullable|string|max:50',
            'instansi' => 'nullable|string|max:100',
            'no_telp' => 'required|string|min:10|max:20',
            'email' => 'nullable|email|max:100',
            'foto' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_depan' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_kiri' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_kanan' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi',
            'no_telp.required' => 'Nomor telepon wajib diisi',
            'no_telp.min' => 'Nomor telepon minimal 10 digit',
            'foto.image' => 'Foto harus berupa gambar',
            'foto.max' => 'Ukuran foto maksimal 2MB',
            'foto_wajah_depan.image' => 'Foto depan harus berupa gambar',
        ];
    }
}
