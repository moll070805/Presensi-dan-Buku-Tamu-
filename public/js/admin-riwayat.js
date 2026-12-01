(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var state = { page: 1, lastPage: 1, cache: [], all: [] };

    function range() {
        var end = new Date().toISOString().slice(0, 10);
        var s = document.getElementById('f-start').value || end;
        var e = document.getElementById('f-end').value || end;
        return { start: s, end: e };
    }

    async function fetchAll() {
        var r = range();
        var kw = document.getElementById('f-search').value.trim();
        var q = '/api/admin/presensi/laporan?start_date=' + r.start + '&end_date=' + r.end + '&limit=100&page=1';
        if (kw) q += '&search=' + encodeURIComponent(kw);
        var json = await window.Dash.get(q);
        state.all = (json.success && json.data) || [];
    }

    function render() {
        var per = 10;
        state.lastPage = Math.max(1, Math.ceil(state.all.length / per));
        if (state.page > state.lastPage) state.page = state.lastPage;
        var slice = state.all.slice((state.page - 1) * per, state.page * per);
        state.cache = slice;
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        slice.forEach(function (row) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + window.Dash.namaPeserta(row) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.nimPeserta(row) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(row.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(row.waktu_out) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.durasi(row.waktu_in, row.waktu_out) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(row.status) + '">' + (row.status || '-') + '</span></td>'
                + '<td class="py-2">' + (row.catatan || '-') + '</td>';
            tbody.appendChild(tr);
        });
        window.Dash.pager(state, render);
    }

    async function load() {
        await fetchAll();
        state.page = 1;
        render();
    }

    document.getElementById('f-apply').addEventListener('click', load);

    document.getElementById('btn-export').addEventListener('click', function () {
        window.Dash.toCSV('riwayat-presensi.csv',
            ['Nama', 'NIM', 'Masuk', 'Keluar', 'Durasi', 'Status', 'Keterangan'],
            state.all.map(function (r) {
                return [window.Dash.namaPeserta(r), window.Dash.nimPeserta(r), r.waktu_in || '', r.waktu_out || '', window.Dash.durasi(r.waktu_in, r.waktu_out), r.status || '', r.catatan || ''];
            }));
        window.Absensi.toast('File Excel (CSV) diunduh.', 'success');
    });

    load();
})();
