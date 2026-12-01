(function () {
    var page = 1, lastPage = 1, rows = [], cur = { start: '', end: '' };
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function day(dt) { return dt ? String(dt).slice(0, 10) : '-'; }
    function hm(dt) { return dt ? String(dt).slice(11, 16).replace(':', '.') : '-'; }
    async function load() {
        var tbody = document.getElementById('rows');
        if (!cur.start || !cur.end) { tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-slate-500">Pilih rentang tanggal lalu Tampilkan.</td></tr>'; return; }
        try {
            var res = await fetch('/api/tamu/operator/kunjungan/laporan?start_date=' + cur.start + '&end_date=' + cur.end + '&limit=10&page=' + page, { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            rows = json.data || [];
            var pg = json.pagination || {};
            lastPage = pg.last_page || 1;
            document.getElementById('pg-info').textContent = (pg.current_page || 1) + ' / ' + lastPage;
            var done = rows.filter(function (k) { return !!k.waktu_out; }).length;
            document.getElementById('s-total').textContent = pg.total !== undefined ? pg.total : rows.length;
            document.getElementById('s-done').textContent = done;
            document.getElementById('s-active').textContent = rows.length - done;
            tbody.innerHTML = rows.map(function (k) {
                var t = k.tamu || {};
                var st = k.waktu_out ? '<span class="inline-block rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-semibold text-[#334155]">Selesai</span>'
                    : '<span class="inline-block rounded-full bg-[#DCFCE7] px-3 py-1 text-xs font-semibold text-[#15803D]">Berkunjung</span>';
                return '<tr><td class="py-2 pr-3 tabular-nums">' + esc(day(k.waktu_in)) + '</td><td class="py-2 pr-3 font-medium">' + esc(t.nama || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(t.instansi || '-') + '</td><td class="py-2 pr-3">' + esc(k.tujuan || '-') + '</td>'
                    + '<td class="py-2 pr-3 tabular-nums">' + esc(hm(k.waktu_in)) + '</td><td class="py-2 pr-3 tabular-nums">' + esc(hm(k.waktu_out)) + '</td>'
                    + '<td class="py-2">' + st + '</td></tr>';
            }).join('') || '<tr><td colspan="7" class="py-6 text-center text-slate-500">Tidak ada data periode ini.</td></tr>';
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-slate-500">Gagal memuat data.</td></tr>';
        }
    }
    document.getElementById('f-apply').addEventListener('click', function () {
        cur.start = document.getElementById('f-start').value;
        cur.end = document.getElementById('f-end').value;
        page = 1; load();
    });
    document.getElementById('pg-prev').addEventListener('click', function () { if (page > 1) { page--; load(); } });
    document.getElementById('pg-next').addEventListener('click', function () { if (page < lastPage) { page++; load(); } });
    document.getElementById('btn-export').addEventListener('click', function () {
        var head = 'Tanggal,Nama,Instansi,Tujuan,Masuk,Keluar,Status';
        var lines = rows.map(function (k) {
            var t = k.tamu || {};
            return [day(k.waktu_in), t.nama, t.instansi, k.tujuan, hm(k.waktu_in), hm(k.waktu_out), k.waktu_out ? 'Selesai' : 'Berkunjung']
                .map(function (c) { return '"' + String(c || '').replace(/"/g, '""') + '"'; }).join(',');
        });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([[head].concat(lines).join('\n')], { type: 'text/csv' }));
        a.download = 'laporan-kunjungan.csv'; a.click();
    });
    document.getElementById('btn-print').addEventListener('click', function () { window.print(); });
    (async function init() { if (!await window.Tamu.guard()) return; load(); })();
})();
