(function () {
    var user = window.Absensi.guard(['peserta']);
    if (!user) return;

    var keyword = '';

    var badge = {
        masuk: 'bg-emerald-100 text-emerald-700',
        keluar: 'bg-slate-200 text-slate-600',
        terlambat: 'bg-amber-100 text-amber-700',
    };

    function fmtDateTime(v) {
        if (!v) return '-';
        return new Date(v).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
    }

    function fmtTime(v) {
        if (!v) return '-';
        return new Date(v).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    }

    function durasi(r) {
        if (!r.waktu_in || !r.waktu_out) return '-';
        var m = Math.round((new Date(r.waktu_out) - new Date(r.waktu_in)) / 60000);
        return Math.floor(m / 60) + ' jam ' + (m % 60) + ' mnt';
    }

    async function ambilSemua() {
        var rows = [];
        for (var page = 1; page <= 40; page++) {
            var res = await fetch('/api/presensi/riwayat?limit=500&page=' + page, { headers: window.Absensi.headers() });
            var json = await res.json();
            var data = (json.success && json.data) ? json.data : [];
            rows = rows.concat(data);
            var total = Number((json.pagination && json.pagination.total) || rows.length);
            if (data.length === 0 || rows.length >= total) break;
        }
        return rows;
    }

    async function load() {
        try {
            var rows = await ambilSemua();
            var tbody = document.getElementById('rows');
            tbody.innerHTML = '';
            if (keyword) {
                var kw = keyword.toLowerCase();
                rows = rows.filter(function (r) {
                    return (r.status || '').toLowerCase().indexOf(kw) !== -1
                        || (r.waktu_in || '').toLowerCase().indexOf(kw) !== -1
                        || (r.catatan || '').toLowerCase().indexOf(kw) !== -1;
                });
            }
            document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
            rows.forEach(function (r) {
                var tr = document.createElement('tr');
                var cls = badge[r.status] || 'bg-slate-100 text-slate-600';
                tr.innerHTML = '<td class="py-2 pr-4">' + fmtDateTime(r.waktu_in) + '</td>'
                    + '<td class="py-2 pr-4">' + fmtTime(r.waktu_in) + '</td>'
                    + '<td class="py-2 pr-4">' + fmtTime(r.waktu_out) + '</td>'
                    + '<td class="py-2 pr-4">' + durasi(r) + '</td>'
                    + '<td class="py-2 pr-4"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + cls + '">' + (r.status || '-') + '</span></td>'
                    + '<td class="py-2">' + (r.catatan || '-') + '</td>';
                tbody.appendChild(tr);
            });
            var info = document.getElementById('page-info');
            if (info) info.textContent = 'Total ' + rows.length + ' baris tampil di halaman ini';
        } catch (e) {
            window.Absensi.toast('Gagal memuat riwayat.', 'error');
        }
    }

    document.getElementById('f-apply').addEventListener('click', function () {
        keyword = document.getElementById('f-search').value.trim();
        load();
    });

    load();
})();
