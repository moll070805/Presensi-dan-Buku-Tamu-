(function () {
    var user = window.Absensi.guard(['kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (kabid)');

    var chBar = null;
    var chDonut = null;

    async function load() {
        var mv = document.getElementById('f-month').value;
        var start;
        var end;
        if (mv) {
            start = mv + '-01';
            var d = new Date(mv + '-01');
            d.setMonth(d.getMonth() + 1);
            d.setDate(d.getDate() - 1);
            end = d.toISOString().slice(0, 10);
        } else {
            end = new Date().toISOString().slice(0, 10);
            var s = new Date();
            s.setDate(s.getDate() - 29);
            start = s.toISOString().slice(0, 10);
        }
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&limit=1000&page=1');
        var rows = (json.success && json.data) || [];
        var lambat = rows.filter(function (r) { return window.Dash.isTerlambat(r); }).length;
        var alpa = rows.filter(function (r) { return window.Dash.isAlpa(r); }).length;
        var izin = rows.filter(function (r) { return window.Dash.isIzin(r); }).length;
        var sakit = rows.filter(function (r) { return window.Dash.isSakit(r); }).length;
        var hadir = rows.length - lambat - alpa - izin - sakit;
        document.getElementById('c-rata').textContent = rows.length ? Math.round((hadir / rows.length) * 100) + '%' : '-';

        var by = {};
        rows.forEach(function (r) {
            var b = (r.peserta && (r.peserta.bidang || r.peserta.divisi)) || 'Lainnya';
            by[b] = (by[b] || 0) + 1;
        });
        if (chBar) chBar.destroy();
        chBar = window.Dash.chart('chart-bidang', {
            type: 'bar',
            data: { labels: Object.keys(by), datasets: [{ label: 'Kehadiran', data: Object.keys(by).map(function (k) { return by[k]; }), backgroundColor: '#1e3a8a' }] },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
        });

        var st = { masuk: 0, terlambat: 0, keluar: 0 };
        rows.forEach(function (r) { if (st[r.status] !== undefined) st[r.status]++; });
        if (chDonut) chDonut.destroy();
        chDonut = window.Dash.chart('chart-donut', {
            type: 'doughnut',
            data: { labels: ['Masuk', 'Terlambat', 'Keluar'], datasets: [{ data: [st.masuk, st.terlambat, st.keluar], backgroundColor: ['#10B981', '#F59E0B', '#94A3B8'] }] },
            options: { responsive: true },
        });
    }

    document.getElementById('f-apply').addEventListener('click', load);
    load();
})();
