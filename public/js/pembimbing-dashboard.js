(function () {
    var user = window.Absensi.guard(['pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (pembimbing)');

    async function load() {
        var p = await window.Dash.get('/api/admin/peserta?limit=100&page=1');
        var binaan = (p.success && p.data) || [];
        document.getElementById('m-total').textContent = p.pagination ? p.pagination.total : binaan.length;
        var t = await window.Dash.get('/api/admin/presensi/today?limit=100&page=1');
        var today = (t.success && t.data) || [];
        document.getElementById('m-hadir').textContent = today.filter(function (r) { return r.status === 'masuk' || r.status === 'keluar'; }).length;
        document.getElementById('m-terlambat').textContent = today.filter(function (r) { return r.status === 'terlambat'; }).length;
    }

    async function loadWeekly() {
        var days = window.Dash.last7Days();
        var counts = [];
        for (var i = 0; i < days.length; i++) {
            var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + days[i] + '&end_date=' + days[i] + '&limit=1');
            counts.push(json.success && json.pagination ? json.pagination.total : 0);
        }
        window.Dash.chart('chart-weekly', {
            type: 'bar',
            data: { labels: days.map(function (d) { return new Date(d).toLocaleDateString('id-ID', { weekday: 'short' }); }), datasets: [{ label: 'Kehadiran Binaan', data: counts, backgroundColor: '#1e3a8a' }] },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });
    }

    load();
    loadWeekly();
})();
