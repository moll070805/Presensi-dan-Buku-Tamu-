(function () {
    var user = window.Absensi.guard(['pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (pembimbing)');

    var state = { page: 1, lastPage: 1, all: [] };

    async function load() {
        var end = new Date().toISOString().slice(0, 10);
        var d = new Date();
        d.setMonth(d.getMonth() - 1);
        var start = document.getElementById('f-start').value || d.toISOString().slice(0, 10);
        end = document.getElementById('f-end').value || end;
        var kw = document.getElementById('f-search').value.trim();
        var q = '/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&limit=200&page=1';
        if (kw) q += '&search=' + encodeURIComponent(kw);
        var json = await window.Dash.get(q);
        state.all = (json.success && json.data) || [];
        state.page = 1;
        render();
    }

    function render() {
        var per = 10;
        state.lastPage = Math.max(1, Math.ceil(state.all.length / per));
        var slice = state.all.slice((state.page - 1) * per, state.page * per);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        slice.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + window.Dash.namaPeserta(r) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.nimPeserta(r) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(r.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(r.waktu_out) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>'
                + '<td class="py-2">' + (r.catatan || '-') + '</td>';
            tbody.appendChild(tr);
        });
        window.Dash.pager(state, render);
    }

    document.getElementById('f-apply').addEventListener('click', load);
    document.getElementById('btn-export').addEventListener('click', function () {
        window.Dash.toCSV('riwayat-binaan.csv',
            ['Nama', 'NIM', 'Masuk', 'Keluar', 'Status', 'Keterangan'],
            state.all.map(function (r) { return [window.Dash.namaPeserta(r), window.Dash.nimPeserta(r), r.waktu_in || '', r.waktu_out || '', r.status || '', r.catatan || '']; }));
        window.Absensi.toast('File Excel (CSV) diunduh.', 'success');
    });

    load();
})();
