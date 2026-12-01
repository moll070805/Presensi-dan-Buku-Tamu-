<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Buku Tamu - Diskominsa Kota Banda Aceh</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-100">
            <h1 class="text-center text-2xl font-bold text-[#0F172A]">LOGIN BUKU TAMU</h1>
            <p class="mt-1 text-center text-sm text-slate-500">Masuk ke sistem buku tamu</p>
            <div id="login-error" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200"></div>
            <form id="tamu-login-form" class="mt-6 space-y-4">
                <div>
                    <label for="username" class="text-sm font-medium text-slate-700">Username / Email</label>
                    <input id="username" name="username" type="text" autocomplete="username" required placeholder="Masukkan username"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div>
                    <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan password"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20">
                </div>
                <div class="text-sm">
                    <a href="/lupa-password" class="font-medium text-[#2563EB] hover:underline">Lupa Password?</a>
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8]">Login</button>
                <a href="/" class="block w-full rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
            </form>
            <p class="mt-4 text-center text-sm text-slate-500">Tamu kunjungan? <a href="/tamu/daftar" class="font-semibold text-[#2563EB] hover:underline">Isi buku tamu mandiri</a></p>
        </div>
    </div>
    <script src="/js/tamu-auth.js"></script>
</body>
</html>
