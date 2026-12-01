(function () {
    var user = window.Absensi.guard(['pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (pembimbing)');

    function todayStr() {
        return new Date().toISOString().slice(0, 10);
    }

    async function load() {
        var date = document.getElementById('f-date').value || todayStr();
        var status = document.getElementById('f-status').value;
        var q = '/api/admin/presensi/laporan?start_date=' + date + '&end_date=' + date + '&limit=100&page=1';
        if (status) q += '&status=' + encodeURIComponent(status);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
        rows.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + window.Dash.namaPeserta(r) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(r.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(r.waktu_out) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>'
                + '<td class="py-2">' + window.Dash.durasi(r.waktu_in, r.waktu_out) + '</td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('f-apply').addEventListener('click', load);
    load();
})();
