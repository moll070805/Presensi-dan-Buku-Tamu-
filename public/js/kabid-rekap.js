(function () {
    var user = window.Absensi.guard(['kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (kabid)');

    var cache = [];

    async function load() {
        var end = new Date().toISOString().slice(0, 10);
        var d = new Date();
        d.setMonth(d.getMonth() - 1);
        var start = document.getElementById('f-start').value || d.toISOString().slice(0, 10);
        end = document.getElementById('f-end').value || end;
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&limit=1000&page=1');
        var rows = (json.success && json.data) || [];
        var by = {};
        rows.forEach(function (r) {
            var b = (r.peserta && (r.peserta.bidang || r.peserta.divisi)) || 'Lainnya';
            if (!by[b]) by[b] = { hadir: 0, lambat: 0, total: 0 };
            by[b].total++;
            if (r.status === 'terlambat') by[b].lambat++;
            else by[b].hadir++;
        });
        cache = Object.keys(by).map(function (k) {
            return { bidang: k, hadir: by[k].hadir, lambat: by[k].lambat, total: by[k].total, performa: by[k].total ? Math.round((by[k].hadir / by[k].total) * 100) : 0 };
        });
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        cache.forEach(function (c) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + c.bidang + '</td><td class="py-2 pr-3">' + c.hadir + '</td>'
                + '<td class="py-2 pr-3">' + c.lambat + '</td><td class="py-2 pr-3">' + c.total + '</td>'
                + '<td class="py-2"><span class="font-semibold text-[#1e3a8a]">' + c.performa + '%</span></td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('f-apply').addEventListener('click', load);
    document.getElementById('btn-export').addEventListener('click', function () {
        window.Dash.toCSV('rekap-bidang.csv', ['Bidang', 'Hadir', 'Terlambat', 'Total', 'Performa%'],
            cache.map(function (c) { return [c.bidang, c.hadir, c.lambat, c.total, c.performa]; }));
        window.Absensi.toast('File Excel (CSV) diunduh.', 'success');
    });

    load();
})();
