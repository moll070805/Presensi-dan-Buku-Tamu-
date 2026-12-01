@extends('layouts.guest')

@section('title', 'Dashboard ' . ucfirst($role))

@section('content')
<div class="mx-auto max-w-2xl rounded-xl bg-white p-8 text-center shadow-md">
    <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Dashboard {{ ucfirst($role) }}</p>
    <h1 class="mt-2 text-2xl font-bold text-[#172554]">Area Petugas Buku Tamu</h1>
    <p class="mt-2 text-sm text-slate-500">Peran <span class="font-semibold">{{ $role }}</span> memakai jalur buku tamu. Gunakan tautan di bawah untuk mencatat kunjungan.</p>
    <div class="mt-4 flex justify-center gap-2">
        <a href="/buku-tamu-operator" class="inline-block rounded-lg bg-[#1e3a8a] px-5 py-2 text-sm font-semibold text-white">Buka Buku Tamu</a>
        <a href="/operator" class="inline-block rounded-lg border border-[#1e3a8a] px-5 py-2 text-sm font-semibold text-[#1e3a8a]">Dasbor Operator</a>
    </div>
    <div id="me-box" class="mt-4 hidden rounded-lg bg-slate-50 p-4 text-left text-sm text-slate-600"></div>
    <a href="/" class="mt-6 inline-block rounded-lg border border-[#1e3a8a] px-5 py-2 text-sm font-semibold text-[#1e3a8a]">Kembali ke Portal</a>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var box = document.getElementById('me-box');
    var token = localStorage.getItem('absensi_token') || sessionStorage.getItem('absensi_token');
    if (!token || !box) return;
    fetch('/api/auth/me', { headers: { Accept: 'application/json', Authorization: 'Bearer ' + token } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.success) {
                box.classList.remove('hidden');
                box.textContent = 'Login sebagai: ' + j.data.username + ' (' + j.data.role + ')';
            }
        })
        .catch(function () {});
})();
</script>
@endpush
