(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Absensi.profile(user);

    var state = { page: 1, lastPage: 1, emp: '', result: '', pagination: null, users: [] };

    async function load() {
        var q = '/api/admin/sightings?limit=15&page=' + state.page;
        var s = document.getElementById('f-start').value;
        var e = document.getElementById('f-end').value;
        if (s && e) q += '&start_date=' + s + '&end_date=' + e;
        if (state.emp) q += '&employee_no=' + encodeURIComponent(state.emp);
        if (state.result) q += '&result=' + encodeURIComponent(state.result);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        rows.forEach(function (r, i) {
            var no = (state.page - 1) * 15 + i + 1;
            if (state.users.indexOf(r.employee_no || '') === -1 && r.employee_no) state.users.push(r.employee_no);
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3">' + no + '</td>'
                + '<td class="py-2 pr-3 text-xs">' + window.Dash.fmtDateTime(r.occurred_at) + '</td>'
                + '<td class="py-2 pr-3 font-mono text-xs">' + window.Dash.esc(r.employee_no || '-') + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.result) + '">' + window.Dash.esc(r.result || '-') + '</span></td>'
                + '<td class="py-2 text-xs text-slate-500">' + window.Dash.esc(r.error_message || (r.camera_id || '') + ' ' + (r.serial_no || '')) + '</td>';
            tbody.appendChild(tr);
        });
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
        var sel = document.getElementById('f-user');
        if (sel) {
            var cur = state.emp;
            sel.innerHTML = '<option value="">Semua Pengguna</option>' + state.users.map(function (x) { return '<option value="' + window.Dash.esc(x) + '">' + window.Dash.esc(x) + '</option>'; }).join('');
            sel.value = cur;
        }
        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
            state.pagination = json.pagination;
        }
        window.Dash.pager(state, load);
    }

    document.getElementById('f-apply').addEventListener('click', function () {
        state.emp = document.getElementById('f-user').value;
        state.result = document.getElementById('f-act').value;
        state.page = 1;
        load();
    });

    load();
})();
