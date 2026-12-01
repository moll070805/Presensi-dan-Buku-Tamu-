(function () {
    var page = 1, lastPage = 1, rows = [];
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmt(dt) {
        if (!dt) return '-';
        var d = new Date(String(dt).replace(' ', 'T'));
        if (isNaN(d.getTime())) return String(dt).slice(0, 16);
        return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + ' ' + String(d.getHours()).padStart(2, '0') + '.' + String(d.getMinutes()).padStart(2, '0');
    }
    function badge(out) {
        return out ? '<span class="inline-block rounded-full bg-[#F1F5F9] px-3 py-1 text-xs font-semibold text-[#334155]">Selesai</span>'
            : '<span class="inline-block rounded-full bg-[#DCFCE7] px-3 py-1 text-xs font-semibold text-[#15803D]">Berkunjung</span>';
    }
    function avatar(t) {
        if (t.foto) return '<img src="/storage/' + esc(t.foto) + '" alt="foto" class="h-8 w-8 rounded-full object-cover">';
        return '<span class="font-medium">' + esc(t.nama || '-') + '</span>';
    }
    async function load() {
        var tbody = document.getElementById('rows');
        var s = document.getElementById('f-start').value, e = document.getElementById('f-end').value, q = document.getElementById('f-search').value.trim();
        try {
            var url = '/api/tamu/operator/kunjungan?limit=10&page=' + page;
            if (s && e) url += '&start_date=' + s + '&end_date=' + e;
            if (q) url += '&search=' + encodeURIComponent(q);
            var res = await fetch(url, { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            rows = json.data || [];
            var pg = json.pagination || {};
            lastPage = pg.last_page || 1;
            document.getElementById('pg-info').textContent = (pg.current_page || 1) + ' / ' + lastPage;
            tbody.innerHTML = rows.map(function (k) {
                var t = k.tamu || {};
                return '<tr><td class="py-2 pr-3"><span class="flex items-center gap-2">' + avatar(t) + (t.foto ? '<span class="font-medium">' + esc(t.nama || '-') + '</span>' : '') + '</span></td><td class="py-2 pr-3">' + esc(t.instansi || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(k.tujuan || '-') + '</td><td class="py-2 pr-3 tabular-nums">' + esc(fmt(k.waktu_in)) + '</td>'
                    + '<td class="py-2 pr-3 tabular-nums">' + esc(fmt(k.waktu_out)) + '</td><td class="py-2">' + badge(!!k.waktu_out) + '</td></tr>';
            }).join('') || '<tr><td colspan="6" class="py-6 text-center text-slate-500">Tidak ada data.</td></tr>';
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-500">Gagal memuat data.</td></tr>';
        }
    }
    document.getElementById('f-apply').addEventListener('click', function () { page = 1; load(); });
    document.getElementById('pg-prev').addEventListener('click', function () { if (page > 1) { page--; load(); } });
    document.getElementById('pg-next').addEventListener('click', function () { if (page < lastPage) { page++; load(); } });
    document.getElementById('btn-export').addEventListener('click', function () {
        var head = 'Nama,Instansi,Tujuan,Masuk,Keluar,Status';
        var lines = rows.map(function (k) {
            var t = k.tamu || {};
            return [t.nama, t.instansi, k.tujuan, fmt(k.waktu_in), fmt(k.waktu_out), k.waktu_out ? 'Selesai' : 'Berkunjung']
                .map(function (c) { return '"' + String(c || '').replace(/"/g, '""') + '"'; }).join(',');
        });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([[head].concat(lines).join('\n')], { type: 'text/csv' }));
        a.download = 'riwayat-kunjungan.csv'; a.click();
    });
    (async function init() {
        if (!await window.Tamu.guard()) return;
        var t = new Date().toISOString().slice(0, 10);
        document.getElementById('f-start').value = t;
        document.getElementById('f-end').value = t;
        load();
    })();
})();
