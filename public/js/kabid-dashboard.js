(function () {
    var user = window.Absensi.guard(['kabid', 'admin']);
    if (!user) return;
    window.Absensi.profile(user);
    var bn = document.getElementById('banner-name');
    if (bn) bn.textContent = user.nama || user.username;
    function set(id, v) { var el = document.getElementById(id); if (el) el.textContent = v; }
    function showError(id, msg) {
        var el = document.getElementById(id);
        if (el) { el.textContent = 'Error'; el.title = msg; el.style.color = '#dc2626'; }
        console.error('[kabid-dashboard] ' + id + ': ' + msg);
    }
    async function load() {
        try {
            var json = await window.Dash.get('/api/admin/dashboard');
            if (!json.success) throw new Error(json.error?.message || 'API gagal');
            set('m-total', (json.data.peserta && json.data.peserta.total) || 0);
            set('m-hadir', (json.data.presensi_today && json.data.presensi_today.masuk) || 0);
            set('m-terlambat', (json.data.presensi_today && json.data.presensi_today.terlambat) || 0);
            var counts = { izin: 0, sakit: 0, alpa: 0 };
            var t = new Date().toISOString().slice(0, 10);
            for (var k in counts) {
                var pj = await window.Dash.get('/api/admin/pengajuan/' + k + '?limit=100&start_date=' + t + '&end_date=' + t);
                if (!pj.success) throw new Error('Gagal memuat ' + k + ': ' + (pj.error?.message || 'API error'));
                counts[k] = (pj.success && pj.pagination) ? pj.pagination.total : 0;
            }
            set('m-izin', counts.izin);
            set('m-sakit', counts.sakit);
            set('m-alpa', counts.alpa);
            // Clear errors
            ['m-total', 'm-hadir', 'm-terlambat', 'm-izin', 'm-sakit', 'm-alpa'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.style.color = '';
            });
            // Donut chart - use API data directly, not DOM
            window.Dash.chart('chart-donut', {
                type: 'doughnut',
                data: { labels: ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'], datasets: [{ data: [((json.data.presensi_today && json.data.presensi_today.masuk) || 0), ((json.data.presensi_today && json.data.presensi_today.terlambat) || 0), counts.izin, counts.sakit, counts.alpa], backgroundColor: ['#16a34a', '#f59e0b', '#0ea5e9', '#f43f5e', '#ef4444'] }] },
                options: { responsive: true, plugins: { legend: { position: 'bottom' } } },
            });
        } catch (e) {
            console.error('[kabid-dashboard] load error:', e);
            ['m-total', 'm-hadir', 'm-terlambat', 'm-izin', 'm-sakit', 'm-alpa'].forEach(function(id) { 
                var el = document.getElementById(id); 
                if (el) { el.textContent = 'Error'; el.style.color = '#dc2626'; el.title = e.message; }
            });
        }
    }
    async function loadRecent() {
        try {
            var json = await window.Dash.get('/api/admin/presensi/today?limit=8');
            if (!json.success) throw new Error(json.error?.message || 'Gagal memuat presensi');
            var tbody = document.getElementById('rows');
            if (!tbody) return;
            tbody.innerHTML = '';
            ((json.success && json.data) || []).forEach(function (r) {
                var tr = document.createElement('tr');
                tr.innerHTML = '<td class="py-2 pr-4">' + window.Dash.namaPeserta(r) + '</td>'
                    + '<td class="py-2 pr-4">' + window.Dash.fmtTime(r.waktu_in) + '</td>'
                    + '<td class="py-2"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>';
                tbody.appendChild(tr);
            });
        } catch (e) {
            console.error('[kabid-dashboard] loadRecent error:', e);
            var tbody = document.getElementById('rows');
            if (tbody) tbody.innerHTML = '<tr><td colspan="3">Gagal memuat: ' + e.message + '</td></tr>';
        }
    }
    async function loadPengajuan() {
        try {
            var box = document.getElementById('pengajuan-box');
            if (!box) return;
            box.innerHTML = '';
            var all = [];
            for (var k of ['izin', 'sakit', 'alpa']) {
                var json = await window.Dash.get('/api/admin/pengajuan/' + k + '?limit=3');
                if (!json.success) throw new Error('Gagal memuat ' + k);
                ((json.success && json.data) || []).forEach(function (r) { r._jenis = k; all.push(r); });
            }
            if (!all.length) { box.innerHTML = '<p class="text-slate-500">Belum ada pengajuan.</p>'; return; }
            all.slice(0, 6).forEach(function (r) {
                var parts = String(r.catatan || '').split('|');
                var d = document.createElement('div');
                d.className = 'flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2';
                d.innerHTML = '<span><b>' + window.Dash.namaPeserta(r) + '</b> • ' + r._jenis + ' • ' + window.Dash.fmtDate(r.waktu_in) + '</span>'
                    + '<span class="flex gap-1">'
                    + '<button data-act="setuju" data-id="' + r.id + '" class="rounded bg-emerald-600 px-2 py-1 text-xs font-bold text-white">✓</button>'
                    + '<button data-act="tolak" data-id="' + r.id + '" class="rounded bg-red-600 px-2 py-1 text-xs font-bold text-white">✕</button></span>';
                box.appendChild(d);
            });
        } catch (e) {
            console.error('[kabid-dashboard] loadPengajuan error:', e);
            var box = document.getElementById('pengajuan-box');
            if (box) box.innerHTML = '<p class="text-red-500">Gagal memuat pengajuan: ' + e.message + '</p>';
        }
    }
    document.addEventListener('click', async function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        var act = b.getAttribute('data-act');
        if (act !== 'setuju' && act !== 'tolak') return;
        var res = await fetch('/api/admin/pengajuan/' + b.getAttribute('data-id') + '/putusan', {
            method: 'PUT', headers: window.Absensi.headers(true),
            body: JSON.stringify({ putusan: act === 'setuju' ? 'Disetujui' : 'Ditolak' }),
        });
        var json = await res.json();
        window.Absensi.toast(json.success ? 'Putusan disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        loadPengajuan();
    });
    async function loadWeekly() {
        try {
            var days = window.Dash.last7Days();
            var hadir = [];
            var izin = [];
            for (var i = 0; i < days.length; i++) {
                var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + days[i] + '&end_date=' + days[i] + '&limit=1');
                if (!json.success) throw new Error('Gagal memuat laporan ' + days[i]);
                hadir.push(json.success && json.pagination ? json.pagination.total : 0);
                var pj = await window.Dash.get('/api/admin/pengajuan/izin?limit=1&start_date=' + days[i] + '&end_date=' + days[i]);
                if (!pj.success) throw new Error('Gagal memuat izin ' + days[i]);
                izin.push(pj.success && pj.pagination ? pj.pagination.total : 0);
            }
            var labels = days.map(function (d) { return new Date(d).toLocaleDateString('id-ID', { weekday: 'short' }); });
            window.Dash.chart('chart-weekly', {
                type: 'bar',
                data: { labels: labels, datasets: [{ label: 'Hadir', data: hadir, backgroundColor: '#16a34a' }, { label: 'Izin', data: izin, backgroundColor: '#0ea5e9' }] },
                options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
            });
        } catch (e) {
            console.error('[kabid-dashboard] loadWeekly error:', e);
            var canvas = document.getElementById('chart-weekly');
            if (canvas) canvas.parentNode.innerHTML = '<p class="text-red-500 text-center p-4">Gagal memuat grafik: ' + e.message + '</p>';
        }
    }
    load();
    loadRecent();
    loadPengajuan();
    loadWeekly();
})();
