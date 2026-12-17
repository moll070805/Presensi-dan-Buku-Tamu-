@extends('layouts.app')

@section('title', 'Dashboard Admin Absensi')
@section('page-title', 'Dashboard Admin Absensi')

@section('content')
<style>
    /* Tema kartu putih untuk halaman dashboard admin saja (sidebar + topbar tetap navy).
       Body class `dash-navy` ditambahkan oleh public/js/admin-dashboard.js,
       jadi rule di bawah tidak berpengaruh ke halaman role lain. */
    body.dash-navy header { background: #0d1b3a; border-bottom-color: rgba(148, 163, 184, .16); }
    body.dash-navy header h1 { color: #f1f5fb; }
    body.dash-navy header #topbar-clock,
    body.dash-navy header #topbar-username { color: #9db4dc; }
    body.dash-navy header button:hover { background: rgba(148, 163, 184, .16); }

    .adk-wrap { --line: #e2e8f0; --text: #0f172a; --muted: #64748b; --accent: #1d4ed8; --blue: #1e3a8a; display: grid; gap: 16px; }
    .adk-card { position: relative; overflow: hidden; border: 1px solid var(--line); border-radius: 16px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .06), 0 8px 24px -12px rgba(15, 23, 42, .12); padding: 16px; }
    .adk-title { font-size: 14px; font-weight: 700; color: var(--text); }
    .adk-sub { font-size: 12px; color: var(--muted); }
    .adk-link { font-size: 12px; font-weight: 600; color: var(--accent); text-decoration: none; }
    .adk-link:hover { color: #1e40af; text-decoration: underline; }

    .adk-hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
    .adk-hero h2 { font-size: 20px; font-weight: 700; color: #0f172a; }
    .adk-hero p { margin-top: 4px; max-width: 46rem; font-size: 13px; color: var(--muted); }
    .adk-cta { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .adk-hero .adk-cta { margin-top: 12px; }
    .adk-hero svg { width: 160px; height: 110px; flex: none; color: rgba(30, 58, 138, .28); }

    .adk-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
    .adk-metric { padding-left: 20px; }
    .adk-metric::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--accent); }
    .adk-metric.is-blue::before { background: #2563eb; }
    .adk-metric.is-green::before { background: #16a34a; }
    .adk-metric.is-amber::before { background: #f59e0b; }
    .adk-metric.is-red::before { background: #dc2626; }
    .adk-label { font-size: 11px; font-weight: 600; letter-spacing: .07em; text-transform: uppercase; color: var(--muted); }
    .adk-value { margin-top: 6px; font-size: 30px; font-weight: 800; letter-spacing: -.02em; color: #0f172a; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .adk-value.is-red { color: #dc2626; }
    .adk-value.is-green { color: #16a34a; }
    .adk-metric .adk-sub { margin-top: 6px; }
    .adk-metric .adk-sub b { color: #0f172a; }

    .adk-row { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 16px; align-items: stretch; }
    .adk-row--narrow { grid-template-columns: minmax(0, 1fr) minmax(0, 340px); }
    .adk-row-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }

    .adk-input { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; color: #0f172a; padding: 8px 12px; font-size: 13px; outline: none; }
    .adk-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(37, 99, 235, .15); }
    .adk-input::placeholder { color: #94a3b8; }
    select.adk-input option { background: #fff; color: #0f172a; }

    .adk-btn { display: inline-flex; align-items: center; gap: 6px; border: 1px solid transparent; border-radius: 10px; background: var(--blue); color: #fff; padding: 8px 14px; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; }
    .adk-btn:hover { background: #1d4ed8; }
    .adk-btn--ghost { background: #f8fafc; border-color: #cbd5e1; color: #334155; }
    .adk-btn--ghost:hover { background: #eef2f7; color: #0f172a; }
    .adk-btn:disabled { opacity: .45; cursor: not-allowed; }

    .adk-note { margin-top: 6px; font-size: 12px; color: var(--muted); }
    .adk-chartbox { position: relative; margin-top: 12px; height: 260px; }

    .adk-bigpct { margin-top: 10px; font-size: 46px; font-weight: 800; letter-spacing: -.03em; color: #0f172a; line-height: 1; font-variant-numeric: tabular-nums; }
    .adk-bar { display: flex; height: 12px; margin-top: 16px; overflow: hidden; border-radius: 999px; background: #e2e8f0; }
    .adk-bar span { display: block; height: 100%; transition: width .35s ease; }
    .adk-seg-hadir { background: #2563eb; }
    .adk-seg-izin { background: #f59e0b; }
    .adk-seg-alpa { background: #dc2626; }
    .adk-legend { display: grid; gap: 8px; margin-top: 14px; }
    .adk-legend-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12px; color: #475569; margin: 0; }
    .adk-legend-item b { color: #0f172a; font-variant-numeric: tabular-nums; }
    .adk-dot { width: 9px; height: 9px; border-radius: 999px; display: inline-block; flex: none; margin-right: 6px; }
    .adk-foot { margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--line); font-size: 12px; color: var(--muted); }

    .adk-tablewrap { margin-top: 12px; overflow-x: auto; }
    .adk-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
    .adk-table th { padding: 10px 12px; text-align: left; font-size: 11px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--line); white-space: nowrap; }
    .adk-table td { padding: 10px 12px; color: var(--text); border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .adk-table tbody tr:hover td { background: rgba(37, 99, 235, .05); }
    .adk-table .adk-empty td { padding: 22px 12px; text-align: center; color: var(--muted); }
    .adk-name { display: flex; align-items: center; gap: 10px; min-width: 180px; }
    .adk-name b { font-size: 13px; font-weight: 600; color: #0f172a; }
    .adk-name small { display: block; font-size: 11px; color: var(--muted); }
    .adk-avatar { width: 36px; height: 36px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #fff; background: linear-gradient(140deg, #1e3a8a, #2563eb); flex: none; object-fit: cover; }
    .adk-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 3px 11px; font-size: 11px; font-weight: 700; letter-spacing: .02em; text-transform: capitalize; }
    .adk-pill::before { content: ""; width: 6px; height: 6px; border-radius: 999px; background: currentColor; flex: none; }
    /* Fallback warna badge yang tidak ada di bundle Tailwind; hanya berlaku di halaman ini. */
    .adk-pill.bg-sky-100 { background: #e0f2fe; color: #0369a1; }
    .adk-pill.bg-rose-100 { background: #ffe4e6; color: #be123c; }
    .adk-pill.bg-slate-100 { background: #f1f5f9; color: #475569; }
    .adk-pill.bg-slate-200 { background: #e2e8f0; color: #334155; }
    .adk-time { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .adk-time.is-none { color: #94a3b8; }

    .adk-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-top: 14px; }
    .adk-pager-info { font-size: 12px; color: var(--muted); }
    .adk-pager-ctrl { display: flex; align-items: center; gap: 6px; }
    .adk-pager button { background: #fff; border: 1px solid #cbd5e1; color: #334155; font-size: 12px; font-weight: 600; }
    .adk-pager button:hover:not(:disabled) { border-color: var(--accent); background: #f8fafc; color: #1d4ed8; }
    .adk-pager button:disabled { opacity: .4; }
    .adk-pager #page-numbers { display: flex; gap: 6px; }
    .adk-pager #page-numbers button { min-width: 34px; padding: 6px 10px; }
    .adk-pager #page-numbers button.bg-\[\#2563eb\] { background: #2563eb; border-color: #2563eb; color: #fff; }

    .adk-hik { display: flex; flex-direction: column; }
    .adk-hik-body { margin-top: 12px; display: grid; gap: 10px; }
    .adk-hik-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12px; color: var(--muted); margin: 0; }
    .adk-hik-row b { color: var(--text); font-weight: 600; text-align: right; }
    .adk-hik-state { margin-top: 12px; display: flex; align-items: center; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; font-size: 13px; font-weight: 600; }
    .adk-hik-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; color: #475569; }
    .adk-hik .adk-link { margin-top: auto; padding-top: 14px; }

    .adk-log-scroll { max-height: 300px; overflow-y: auto; }

    @@media (max-width: 1100px) {
        .adk-row, .adk-row--narrow { grid-template-columns: minmax(0, 1fr); }
    }
    @@media (max-width: 900px) {
        .adk-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @@media (max-width: 560px) {
        .adk-metrics { grid-template-columns: minmax(0, 1fr); }
        .adk-value { font-size: 26px; }
        .adk-bigpct { font-size: 38px; }
        .adk-hero svg { display: none; }
    }
</style>

<div class="adk-wrap">
    <div class="adk-card adk-hero" data-aos="fade-up">
        <div class="min-w-0">
            <h2>Selamat Datang, <span id="banner-name">Admin Sistem</span></h2>
            <p>Kelola pengguna, peserta magang, perangkat Hikvision, dan pantau kehadiran harian dalam satu tempat.</p>
            <div class="adk-cta">
                <a href="/admin/peserta" class="adk-btn">Kelola Peserta</a>
                <a href="/admin/perangkat" class="adk-btn adk-btn--ghost">Perangkat</a>
            </div>
        </div>
        <svg fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 160 110">
            <rect x="8" y="30" width="60" height="70" rx="3"/><path stroke-linecap="round" d="M18 42h12M18 52h12M18 62h12M36 42h12M36 52h12M36 62h12M18 74h30"/>
            <rect x="24" y="88" width="12" height="12"/>
            <circle cx="74" cy="88" r="3" fill="currentColor"/><path stroke-linecap="round" d="M80 88h22M102 88V60M96 60h12"/>
            <rect x="108" y="30" width="44" height="58" rx="4"/><circle cx="130" cy="52" r="10"/><path stroke-linecap="round" d="M130 46v6l4 3M118 72h24M122 78h16"/>
            <path stroke-linecap="round" d="M74 30c4-8 14-12 22-8M96 22l4-6 3 7"/>
        </svg>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        @component('components.metric-card', ['label' => 'Total peserta magang', 'value' => 'm-total', 'color' => 'blue', 'subtitle' => 'Peserta aktif periode <span id="m-periode">-</span>', 'delay' => 0])
            @slot('extra')
                <p class="adk-sub mt-1 text-xs text-slate-500">Total Pengguna: <b id="m-users">-</b></p>
            @endslot
        @endcomponent
        @component('components.metric-card', ['label' => 'Hadir hari ini', 'value' => 'm-hadir', 'color' => 'green', 'delay' => 100])
            @slot('extra')
                <p class="adk-sub mt-1 text-xs text-slate-500" id="m-hadir-pct">-</p>
            @endslot
        @endcomponent
        @component('components.metric-card', ['label' => 'Izin / sakit', 'value' => 'm-izinsakit', 'color' => 'amber', 'delay' => 200])
            @slot('extra')
                <p class="adk-sub mt-1 text-xs text-slate-500"><span id="m-izin">-</span> izin &bull; <span id="m-sakit">-</span> sakit</p>
            @endslot
        @endcomponent
        @component('components.metric-card', ['label' => 'Tanpa keterangan', 'value' => 'm-alpa', 'color' => 'red', 'delay' => 300])
            @slot('extra')
                <p class="adk-sub mt-1 text-xs text-slate-500">Belum melakukan absensi</p>
            @endslot
        @endcomponent
    </div>

    <div class="adk-row">
        <div class="adk-card" data-aos="fade-up" data-aos-delay="200">
            <div class="adk-row-head">
                <div>
                    <h3 class="adk-title">Tren kehadiran</h3>
                    <p class="adk-note" id="trend-note">Memuat data...</p>
                </div>
                <select id="trend-range" class="adk-input">
                    <option value="7" selected>7 hari kerja terakhir</option>
                    <option value="14">14 hari terakhir</option>
                    <option value="30">30 hari terakhir</option>
                </select>
            </div>
            <div class="adk-chartbox">
                <canvas id="chart-weekly"></canvas>
            </div>
        </div>

        <div class="adk-card" data-aos="fade-up" data-aos-delay="300">
            <h3 class="adk-title">Kehadiran hari ini</h3>
            <p class="adk-note" id="today-date">-</p>
            <p class="adk-bigpct" id="today-pct">-</p>
            <div class="adk-bar">
                <span class="adk-seg-hadir" id="bar-hadir" style="width:0%"></span>
                <span class="adk-seg-izin" id="bar-izin" style="width:0%"></span>
                <span class="adk-seg-alpa" id="bar-alpa" style="width:0%"></span>
            </div>
            <div class="adk-legend">
                <p class="adk-legend-item"><span><i class="adk-dot adk-seg-hadir"></i>Hadir</span><b id="lg-hadir">-</b></p>
                <p class="adk-legend-item"><span><i class="adk-dot adk-seg-izin"></i>Izin / sakit</span><b id="lg-izin">-</b></p>
                <p class="adk-legend-item"><span><i class="adk-dot adk-seg-alpa"></i>Tanpa keterangan</span><b id="lg-alpa">-</b></p>
            </div>
            <p class="adk-foot"><span id="m-terlambat">-</span> dari <span id="late-from">-</span> peserta hadir tercatat terlambat</p>
        </div>
    </div>

    <div class="adk-row adk-row--narrow">
        <div class="adk-card" data-aos="fade-up" data-aos-delay="400">
            <div class="adk-row-head">
                <h3 class="adk-title">Absensi terbaru</h3>
                <div class="adk-cta">
                    <input id="search" class="adk-input" type="search" placeholder="Cari nama / NIM / divisi..." autocomplete="off">
                    <select id="f-divisi" class="adk-input"><option value="">Semua divisi</option></select>
                    <select id="f-status" class="adk-input">
                        <option value="">Semua status</option>
                        <option value="hadir">Hadir</option>
                        <option value="terlambat">Terlambat</option>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="alpa">Alpa</option>
                    </select>
                    <button id="btn-export" class="adk-btn" type="button">Ekspor</button>
                    <a href="/admin/presensi" class="adk-btn adk-btn--ghost">Lihat semua</a>
                </div>
            </div>
            <div class="adk-tablewrap">
                <table class="adk-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Peserta magang</th>
                            <th>Divisi</th>
                            <th>Jam masuk</th>
                            <th>Jam pulang</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="rows"></tbody>
                </table>
            </div>
            <div class="adk-pager">
                <span class="adk-pager-info" id="page-info">-</span>
                <span class="adk-pager-ctrl">
                    <button id="prev" type="button">Prev</button>
                    <span id="page-numbers"></span>
                    <button id="next" type="button">Next</button>
                </span>
            </div>
        </div>

        <div class="adk-card adk-hik" data-aos="fade-up" data-aos-delay="500">
            <div class="adk-row-head">
                <h3 class="adk-title">Status Perangkat Hikvision</h3>
                <button id="hik-refresh" class="adk-btn adk-btn--ghost" type="button">Cek ulang</button>
            </div>
            <div class="adk-hik-body">
                <p class="adk-hik-row"><span>Perangkat</span><b id="hik-name">Terminal Hikvision</b></p>
                <p class="adk-hik-row"><span>Alamat</span><b id="hik-ip" class="adk-hik-mono">-</b></p>
            </div>
            <div class="adk-hik-state">
                <span id="hik-dot" class="adk-dot" style="background:#94a3b8"></span>
                <span id="hik-status-text" style="color:#64748b">Memeriksa...</span>
            </div>
            <p class="adk-note" id="hik-sync">Sinkron: -</p>
            <p class="adk-note">Pemeriksaan otomatis setiap 60 detik.</p>
            <a href="/admin/perangkat" class="adk-link">Kelola perangkat →</a>
        </div>
    </div>

    <div class="adk-card" data-aos="fade-up" data-aos-delay="500">
        <div class="adk-row-head">
            <h3 class="adk-title">Aktivitas Sistem Terbaru</h3>
            <a href="/admin/log" class="adk-link">Lihat semua →</a>
        </div>
        <div class="adk-log-scroll adk-tablewrap">
            <table class="adk-table">
                <thead>
                    <tr><th>No</th><th>Waktu</th><th>Aktivitas</th><th>Pengguna</th></tr>
                </thead>
                <tbody id="rows-log"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/dash-common.js') }}"></script>
<script src="{{ asset('js/admin-dashboard.js') . '?v=light-1' }}"></script>
@endpush
