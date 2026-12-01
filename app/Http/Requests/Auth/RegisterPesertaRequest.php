<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterPesertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => 'required|string|min:3|max:50|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'email' => 'required|email|unique:users',
            'nama_lengkap' => 'required|string|min:3|max:100',
            'nim' => 'required|string|min:5|max:20|unique:peserta_magang,nim',
            'employee_no' => 'nullable|string|max:50|unique:peserta_magang,employee_no',
            'nik' => 'nullable|string|size:16|regex:/^[0-9]+$/|unique:peserta_magang,nik',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date|date_format:Y-m-d|before:today',
            'alamat' => 'nullable|string|max:500',
            'divisi' => 'required|string|min:3|max:50',
            'jurusan' => 'nullable|string|max:100',
            'bidang' => 'nullable|string|max:100',
            'universitas' => 'nullable|string|max:150',
            'jenis_kelamin' => 'nullable|in:L,P,LAKI-LAKI,PEREMPUAN,Laki-laki,Perempuan',
            'agama_id' => 'nullable|integer|exists:agama,agama_id',
            'agama' => 'nullable|string|max:30',
            'pembimbing_dinas_id' => 'nullable|integer|exists:pegawai,pegawai_id',
            'pembimbing_lembaga' => 'nullable|string|max:100',
            'tanggal_mulai' => 'required|date|date_format:Y-m-d',
            'tanggal_selesai' => 'nullable|date|date_format:Y-m-d|after_or_equal:tanggal_mulai',
            'foto' => 'nullable|image|max:2048|mimes:jpg,jpeg,png',
            'foto_wajah_depan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
            'foto_wajah_kiri' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
            'foto_wajah_kanan' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
            'foto_ktp' => 'nullable|image|max:8192|mimes:jpg,jpeg,png',
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah digunakan',
            'email.unique' => 'Email sudah digunakan',
            'nim.unique' => 'NIM sudah terdaftar',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
        ];
    }
}
