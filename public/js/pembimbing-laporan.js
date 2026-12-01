(function () {
    var user = window.Absensi.guard(['pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (pembimbing)');

    async function load() {
        var end = new Date().toISOString().slice(0, 10);
        var d = new Date();
        d.setMonth(d.getMonth() - 1);
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + d.toISOString().slice(0, 10) + '&end_date=' + end + '&limit=500&page=1');
        var rows = (json.success && json.data) || [];
        var holidayList = document.getElementById('holiday-list');
        holidayList.innerHTML = ((json.holidays || []).map(function (h) { return '<div>' + h.tanggal + ' (' + h.hari + ') — ' + window.Dash.esc(h.jenis) + ' — ' + window.Dash.esc(h.keterangan) + '</div>'; }).join('')) || 'Tidak ada hari libur.';
        document.getElementById('c-total').textContent = rows.length;
        var libur = rows.filter(function (r) { return r.status === 'LIBUR'; }).length;
        var lambat = rows.filter(function (r) { return window.Dash.isTerlambat(r); }).length;
        var alpa = rows.filter(function (r) { return window.Dash.isAlpa(r); }).length;
        var izin = rows.filter(function (r) { return window.Dash.isIzin(r); }).length;
        var sakit = rows.filter(function (r) { return window.Dash.isSakit(r); }).length;
        var hadir = rows.length - lambat - alpa - izin - sakit;
        document.getElementById('c-rata').textContent = rows.length ? Math.round((hadir / rows.length) * 100) + '%' : '-';
        var by = {};
        rows.forEach(function (r) {
            var key = r.status === 'LIBUR' ? 'libur-' + r.waktu_in.slice(0, 10) : ((r.peserta && r.peserta.id) || r.peserta_id || '?');
            if (!by[key]) by[key] = { nama: window.Dash.namaPeserta(r), hadir: 0, lambat: 0, pulangCepat: 0, izin: 0, sakit: 0, alpa: 0, libur: libur, total: 0 };
            by[key].total++;
            if (r.status === 'LIBUR') by[key].libur++;
            else if (window.Dash.isAlpa(r)) by[key].alpa++;
            else if (window.Dash.isIzin(r)) by[key].izin++;
            else if (window.Dash.isSakit(r)) by[key].sakit++;
            else if (window.Dash.isTerlambat(r)) by[key].lambat++;
            else by[key].hadir++;
            if (window.Dash.isPulangCepat(r)) by[key].pulangCepat++;
        });
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        Object.keys(by).forEach(function (k) {
            var p = by[k];
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + p.nama + '</td><td class="py-2 pr-3">' + p.hadir + '</td><td class="py-2 pr-3">' + p.lambat + '</td><td class="py-2 pr-3">' + p.pulangCepat + '</td><td class="py-2 pr-3">' + p.izin + '</td><td class="py-2 pr-3">' + p.sakit + '</td><td class="py-2 pr-3">' + p.alpa + '</td><td class="py-2 pr-3">' + p.libur + '</td><td class="py-2">' + p.total + '</td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('btn-print').addEventListener('click', function () { window.print(); });
    load();
})();
