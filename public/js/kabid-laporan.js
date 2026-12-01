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
        var bidang = document.getElementById('f-bidang').value.trim();
        var q = '/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&limit=500&page=1';
        if (bidang) q += '&bidang=' + encodeURIComponent(bidang);
        var json = await window.Dash.get(q);
        cache = (json.success && json.data) || [];
        var holidayList = document.getElementById('holiday-list');
        holidayList.innerHTML = ((json.holidays || []).map(function (h) { return '<div>' + h.tanggal + ' (' + h.hari + ') — ' + window.Dash.esc(h.jenis) + ' — ' + window.Dash.esc(h.keterangan) + '</div>'; }).join('')) || 'Tidak ada hari libur.';
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        cache.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + window.Dash.namaPeserta(r) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.nimPeserta(r) + '</td>'
                + '<td class="py-2 pr-3">' + ((r.peserta && (r.peserta.bidang || r.peserta.divisi)) || '-') + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(r.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(r.waktu_out) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>'
                + '<td class="py-2">' + window.Dash.esc(r.catatan || '-') + '</td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('f-apply').addEventListener('click', load);
    document.getElementById('btn-print').addEventListener('click', function () { window.print(); });
    document.getElementById('btn-export').addEventListener('click', function () {
        window.Dash.toCSV('laporan-kabid.csv',
            ['Nama', 'NIM', 'Bidang', 'Masuk', 'Keluar', 'Status', 'Keterangan'],
            cache.map(function (r) { return [window.Dash.namaPeserta(r), window.Dash.nimPeserta(r), (r.peserta && (r.peserta.bidang || r.peserta.divisi)) || '', r.waktu_in || '', r.waktu_out || '', r.status || '', r.catatan || '']; }));
        window.Absensi.toast('File Excel (CSV) diunduh.', 'success');
    });

    load();
})();
