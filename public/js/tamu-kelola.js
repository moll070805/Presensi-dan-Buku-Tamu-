(function () {
    var page = 1, lastPage = 1;
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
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
        var q = document.getElementById('f-search').value.trim(), st = document.getElementById('f-status').value;
        try {
            var url = '/api/tamu/operator/kunjungan?limit=10&page=' + page;
            if (q) url += '&search=' + encodeURIComponent(q);
            if (st !== '') url += '&is_active=' + st;
            var res = await fetch(url, { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            var pg = json.pagination || {};
            lastPage = pg.last_page || 1;
            document.getElementById('pg-info').textContent = (pg.current_page || 1) + ' / ' + lastPage;
            tbody.innerHTML = (json.data || []).map(function (k) {
                var t = k.tamu || {};
                var aksi = k.waktu_out ? '<span class="text-xs text-slate-400">-</span>'
                    : '<button data-out="' + k.id + '" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Selesaikan</button>';
                return '<tr><td class="py-2 pr-3"><span class="flex items-center gap-2">' + avatar(t) + (t.foto ? '<span class="font-medium">' + esc(t.nama || '-') + '</span>' : '') + '</span></td><td class="py-2 pr-3">' + esc(k.tujuan || '-') + '</td>'
                    + '<td class="py-2 pr-3 tabular-nums">' + esc(String(k.waktu_in || '').slice(0, 16)) + '</td>'
                    + '<td class="py-2 pr-3 tabular-nums">' + esc(k.waktu_out ? String(k.waktu_out).slice(0, 16) : '-') + '</td>'
                    + '<td class="py-2 pr-3">' + badge(!!k.waktu_out) + '</td><td class="py-2">' + aksi + '</td></tr>';
            }).join('') || '<tr><td colspan="6" class="py-6 text-center text-slate-500">Tidak ada data.</td></tr>';
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-500">Gagal memuat data.</td></tr>';
        }
    }
    document.getElementById('rows').addEventListener('click', async function (e) {
        var b = e.target.closest('[data-out]');
        if (!b || !confirm('Catat tamu sudah keluar?')) return;
        try {
            var res = await fetch('/api/tamu/operator/kunjungan/' + b.getAttribute('data-out') + '/keluar', { method: 'PUT', headers: window.Tamu.headers(true), body: JSON.stringify({}) });
            if (res.ok) load();
        } catch (err) {}
    });
    document.getElementById('f-apply').addEventListener('click', function () { page = 1; load(); });
    document.getElementById('pg-prev').addEventListener('click', function () { if (page > 1) { page--; load(); } });
    document.getElementById('pg-next').addEventListener('click', function () { if (page < lastPage) { page++; load(); } });
    (async function init() { if (!await window.Tamu.guard()) return; load(); })();
})();
