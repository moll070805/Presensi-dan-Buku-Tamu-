<?php

namespace App\Http\Requests\Kunjungan;

use Illuminate\Foundation\Http\FormRequest;

class KunjunganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tamu_id' => 'nullable|uuid|exists:mysql_tamu.tamu,id',
            'nama' => 'required_without:tamu_id|string|min:3|max:100',
            'nik' => 'nullable|string|max:30',
            'alamat' => 'nullable|string',
            'employee_no' => 'nullable|string|max:50',
            'instansi' => 'nullable|string|max:100',
            'no_telp' => 'required_without:tamu_id|string|min:10|max:20',
            'email' => 'nullable|email',
            'tujuan' => 'required|string|min:10',
            'bertemu' => 'nullable|string|max:100',
            'catatan' => 'nullable|string',
            'foto' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_depan' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_kiri' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_kanan' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'kamera_asal' => 'nullable|in:webcam,cctv,upload',
        ];
    }

    public function messages(): array
    {
        return [
            'tujuan.min' => 'Tujuan minimal 10 karakter',
            'no_telp.min' => 'Nomor telepon minimal 10 digit',
        ];
    }
}
