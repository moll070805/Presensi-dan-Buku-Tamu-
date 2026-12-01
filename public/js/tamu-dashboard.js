(function () {
    var page = 1;
    var lastPage = 1;
    var lastRows = [];
    var totalToday = 0;

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function initials(name) {
        return String(name || '?').trim().split(/\s+/).map(function (w) { return w.charAt(0); }).join('').slice(0, 2).toUpperCase();
    }
    function avatar(t) {
        if (t.foto) return '<img src="/storage/' + esc(t.foto) + '" alt="foto" class="h-8 w-8 rounded-full object-cover">';
        return '<span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#0B2545] text-xs font-bold text-white">' + esc(initials(t.nama)) + '</span>';
    }
    function jamMasuk(waktuIn) {
        if (!waktuIn) return '-';
        var d = new Date(String(waktuIn).replace(' ', 'T'));
        if (isNaN(d.getTime())) return String(waktuIn).slice(11, 16) || '-';
        return String(d.getHours()).padStart(2, '0') + '.' + String(d.getMinutes()).padStart(2, '0');
    }
    function badge(selesai) {
        if (selesai) return '<span class="inline-block rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-semibold text-[#334155]">Selesai</span>';
        return '<span class="inline-block rounded-full bg-[#DCFCE7] px-3 py-1 text-xs font-semibold text-[#15803D]">Berkunjung</span>';
    }

    async function loadStats() {
        try {
            var res = await fetch('/api/tamu/dashboard/stats', { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) return;
            var d = json.data;
            totalToday = d.total_hari_ini;
            document.getElementById('m-total').textContent = d.total_hari_ini;
            var diff = d.selisih_kemarin;
            document.getElementById('m-diff').textContent = (diff >= 0 ? '+' : '') + diff + ' dari hari kerja sebelumnya';
            document.getElementById('m-active').textContent = d.sedang_berkunjung;
            document.getElementById('m-done').textContent = d.kunjungan_selesai;
            document.getElementById('m-done-pct').textContent = d.selesai_persen + '% kunjungan telah selesai';
            document.getElementById('m-appoint').textContent = d.dengan_janji;
            document.getElementById('m-appoint-sub').textContent = 'Dari ' + d.total_hari_ini + ' tamu yang terdaftar';
            document.getElementById('recent-title').textContent = 'Tamu terbaru - Hari ini · ' + d.total_hari_ini + ' kunjungan';
        } catch (e) {}
    }

    async function loadCameras() {
        var grid = document.getElementById('cam-grid');
        var status = document.getElementById('cam-status');
        try {
            var res = await fetch('/api/tamu/dashboard/cameras', { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            var cams = (json.data || []).slice(0, 3);
            var online = cams.filter(function (c) { return c.configured; }).length;
            status.textContent = online + ' dari ' + cams.length + ' kamera online';
            status.className = 'rounded-full px-3 py-1 text-xs font-semibold ' + (online > 0 ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#F1F5F9] text-[#334155]');
            grid.innerHTML = cams.map(function (c, i) {
                var live = c.live ? '<span class="rounded bg-red-500 px-2 py-0.5 text-[11px] font-bold text-white">LIVE</span>' : '';
                var st = c.configured
                    ? '<span class="rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[11px] font-semibold text-[#15803D]">Online</span>'
                    : '<span class="rounded-full bg-[#F1F5F9] px-2 py-0.5 text-[11px] font-semibold text-[#334155]">Offline</span>';
                return '<div class="overflow-hidden rounded-xl border border-slate-200">'
                    + '<div class="flex items-center justify-between bg-[#0F172A] px-3 py-2 text-white"><span class="text-xs font-bold">CAM ' + String(i + 1).padStart(2, '0') + '</span>' + live + '</div>'
                    + '<div class="flex h-32 items-center justify-center bg-slate-900 text-xs text-slate-400">Feed ' + esc(c.label || c.id) + '</div>'
                    + '<div class="flex items-center justify-between px-3 py-2 text-xs"><span class="font-medium">' + esc(c.label || c.id) + '</span>' + st + '</div>'
                    + '</div>';
            }).join('') || '<p class="text-sm text-slate-500">Belum ada kamera terkonfigurasi.</p>';
        } catch (e) {
            status.textContent = 'Kamera tidak dapat dimuat';
            grid.innerHTML = '<p class="text-sm text-slate-500">Gagal memuat status kamera.</p>';
        }
    }

    async function loadToday() {
        var tbody = document.getElementById('rows');
        try {
            var res = await fetch('/api/tamu/dashboard/today?limit=10&page=' + page, { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            lastRows = json.data || [];
            var pg = json.pagination || {};
            lastPage = pg.last_page || 1;
            document.getElementById('pg-info').textContent = (pg.current_page || 1) + ' / ' + lastPage;
            tbody.innerHTML = lastRows.map(function (k) {
                var t = k.tamu || {};
                return '<tr>'
                    + '<td class="py-2 pr-3"><span class="flex items-center gap-2">' + avatar(t) + '<span class="font-medium">' + esc(t.nama || '-') + '</span></span></td>'
                    + '<td class="py-2 pr-3">' + esc(t.instansi || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(k.tujuan || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(k.bertemu || '-') + '</td>'
                    + '<td class="py-2 pr-3 tabular-nums">' + esc(jamMasuk(k.waktu_in)) + '</td>'
                    + '<td class="py-2">' + badge(!!k.waktu_out) + '</td>'
                    + '</tr>';
            }).join('') || '<tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada kunjungan hari ini.</td></tr>';
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-500">Gagal memuat data.</td></tr>';
        }
    }

    document.getElementById('pg-prev').addEventListener('click', function () {
        if (page > 1) { page--; loadToday(); }
    });
    document.getElementById('pg-next').addEventListener('click', function () {
        if (page < lastPage) { page++; loadToday(); }
    });

    document.getElementById('btn-export').addEventListener('click', function () {
        var head = 'Nama tamu,Instansi,Keperluan,Pegawai tujuan,Jam masuk,Status';
        var lines = lastRows.map(function (k) {
            var t = k.tamu || {};
            var cells = [t.nama, t.instansi, k.tujuan, k.bertemu, jamMasuk(k.waktu_in), k.waktu_out ? 'Selesai' : 'Berkunjung'];
            return cells.map(function (c) { return '"' + String(c === null || c === undefined ? '' : c).replace(/"/g, '""') + '"'; }).join(',');
        });
        var blob = new Blob([[head].concat(lines).join('\n')], { type: 'text/csv' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'tamu-hari-ini.csv';
        a.click();
        URL.revokeObjectURL(a.href);
    });

    (async function init() {
        var user = await window.Tamu.guard();
        if (!user) return;
        var fd = document.getElementById('filter-date');
        if (fd) fd.textContent = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        loadStats();
        loadCameras();
        loadToday();
    })();
})();
