(function () {
    var user = window.Absensi.guard(['kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (kabid)');

    function keterangan(r) {
        if (r.catatan) return r.catatan;
        if (r.status === 'masuk') return 'Datang tepat waktu';
        if (r.status === 'keluar') return 'Sudah pulang';
        return '-';
    }

    async function load() {
        var json = await window.Dash.get('/api/admin/presensi/today?limit=50&page=1');
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        ((json.success && json.data) || []).forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + window.Dash.namaPeserta(r) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(r.waktu_in) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>'
                + '<td class="py-2">' + keterangan(r) + '</td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('btn-refresh').addEventListener('click', load);
    load();
    setInterval(load, 30000);
})();
