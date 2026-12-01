(function () {
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function avatar(t) {
        if (t.foto) return '<img src="/storage/' + esc(t.foto) + '" alt="foto" class="h-8 w-8 rounded-full object-cover">';
        return '<span class="font-medium">' + esc(t.nama || '-') + '</span>';
    }
    async function load() {
        var tbody = document.getElementById('rows');
        try {
            var res = await fetch('/api/tamu/operator/kunjungan/active-today', { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            tbody.innerHTML = (json.data || []).map(function (k) {
                var t = k.tamu || {};
                var jam = String(k.waktu_in || '').slice(11, 16).replace(':', '.') || '-';
                return '<tr><td class="py-2 pr-3"><span class="flex items-center gap-2">' + avatar(t) + (t.foto ? '<span class="font-medium">' + esc(t.nama || '-') + '</span>' : '') + '</span></td>'
                    + '<td class="py-2 pr-3">' + esc(t.instansi || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(k.tujuan || '-') + '</td>'
                    + '<td class="py-2 pr-3 tabular-nums">' + esc(jam) + '</td>'
                    + '<td class="py-2"><button data-out="' + k.id + '" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Selesaikan</button></td></tr>';
            }).join('') || '<tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada tamu berkunjung saat ini.</td></tr>';
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-6 text-center text-slate-500">Gagal memuat data.</td></tr>';
        }
    }
    document.getElementById('rows').addEventListener('click', async function (e) {
        var b = e.target.closest('[data-out]');
        if (!b) return;
        if (!confirm('Catat tamu sudah keluar?')) return;
        try {
            var res = await fetch('/api/tamu/operator/kunjungan/' + b.getAttribute('data-out') + '/keluar', {
                method: 'PUT', headers: window.Tamu.headers(true), body: JSON.stringify({}),
            });
            if (res.ok) load();
        } catch (err) {}
    });
    document.getElementById('form-kunjungan').addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
            var res = await fetch('/api/tamu/operator/kunjungan', { method: 'POST', headers: { Accept: 'application/json', Authorization: 'Bearer ' + (window.Tamu.token() || '') }, body: new FormData(e.target) });
            var json = await res.json();
            if (!res.ok || !json.success) { alert((json.error && json.error.message) || 'Gagal mencatat kunjungan.'); return; }
            e.target.reset(); load();
        } catch (err) { alert('Tidak dapat menghubungi server.'); }
    });
    (async function init() { if (!await window.Tamu.guard()) return; load(); })();
})();
