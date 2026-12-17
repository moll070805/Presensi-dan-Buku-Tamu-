(function () {
    var user = window.Absensi.guard(['pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (pembimbing)');

    function set(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }
    function showError(id, msg) {
        var el = document.getElementById(id);
        if (el) { el.textContent = 'Error'; el.title = msg; el.style.color = '#dc2626'; }
        console.error('[pembimbing-dashboard] ' + id + ': ' + msg);
    }

    async function load() {
        try {
            var p = await window.Dash.get('/api/admin/peserta?limit=100&page=1');
            if (!p.success) throw new Error(p.error?.message || 'Gagal memuat peserta');
            var binaan = (p.success && p.data) || [];
            set('m-total', p.pagination ? p.pagination.total : binaan.length);
            var t = await window.Dash.get('/api/admin/presensi/today?limit=100&page=1');
            if (!t.success) throw new Error(t.error?.message || 'Gagal memuat presensi');
            var today = (t.success && t.data) || [];
            set('m-hadir', today.filter(function (r) { return r.status === 'masuk' || r.status === 'keluar'; }).length);
            set('m-terlambat', today.filter(function (r) { return r.status === 'terlambat'; }).length);
            // Clear errors
            ['m-total', 'm-hadir', 'm-terlambat'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.style.color = '';
            });
        } catch (e) {
            console.error('[pembimbing-dashboard] load error:', e);
            ['m-total', 'm-hadir', 'm-terlambat'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) { el.textContent = 'Error'; el.style.color = '#dc2626'; el.title = e.message; }
            });
        }
    }

    async function loadWeekly() {
        try {
            var days = window.Dash.last7Days();
            var counts = [];
            for (var i = 0; i < days.length; i++) {
                var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + days[i] + '&end_date=' + days[i] + '&limit=1');
                if (!json.success) throw new Error('Gagal memuat ' + days[i]);
                counts.push(json.success && json.pagination ? json.pagination.total : 0);
            }
            window.Dash.chart('chart-weekly', {
                type: 'bar',
                data: { labels: days.map(function (d) { return new Date(d).toLocaleDateString('id-ID', { weekday: 'short' }); }), datasets: [{ label: 'Kehadiran Binaan', data: counts, backgroundColor: '#1e3a8a' }] },
                options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
            });
        } catch (e) {
            console.error('[pembimbing-dashboard] loadWeekly error:', e);
            var canvas = document.getElementById('chart-weekly');
            if (canvas) canvas.parentNode.innerHTML = '<p class="text-red-500 text-center p-4">Gagal memuat grafik: ' + e.message + '</p>';
        }
    }

    load();
    loadWeekly();
})();
