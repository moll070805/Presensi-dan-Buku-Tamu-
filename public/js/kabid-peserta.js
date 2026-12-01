(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');
    var state = { page: 1, lastPage: 1, search: '', status: '' };
    async function load() {
        var q = '/api/admin/peserta?limit=10&page=' + state.page;
        if (state.search) q += '&search=' + encodeURIComponent(state.search);
        if (state.status) q += '&status=' + encodeURIComponent(state.status);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
        rows.forEach(function (r, i) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3">' + ((state.page - 1) * 10 + i + 1) + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + (r.nama_lengkap || '-') + '</td>'
                + '<td class="py-2 pr-3">' + (r.nim || '-') + '</td>'
                + '<td class="py-2 pr-3">' + (r.jurusan || '-') + '</td>'
                + '<td class="py-2 pr-3">' + (r.bidang || r.divisi || '-') + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>'
                + '<td class="py-2 text-slate-400">-</td>';
            tbody.appendChild(tr);
        });
        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
        }
        window.Dash.pager(state, load);
    }
    document.getElementById('f-apply').addEventListener('click', function () {
        state.search = document.getElementById('f-search').value.trim();
        state.status = document.getElementById('f-status').value;
        state.page = 1;
        load();
    });
    load();
})();
