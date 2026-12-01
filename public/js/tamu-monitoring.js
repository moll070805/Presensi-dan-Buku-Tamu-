(function () {
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    async function load() {
        var grid = document.getElementById('cam-grid'), status = document.getElementById('cam-status');
        try {
            var res = await fetch('/api/tamu/operator/cameras', { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            var cams = json.data || [];
            var online = cams.filter(function (c) { return c.configured; }).length;
            status.textContent = online + ' dari ' + cams.length + ' kamera online';
            status.className = 'rounded-full px-3 py-1 text-xs font-semibold ' + (online > 0 ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#F1F5F9] text-[#334155]');
            grid.innerHTML = cams.map(function (c) {
                var live = c.live ? '<span class="rounded bg-red-500 px-2 py-0.5 text-[11px] font-bold text-white">LIVE</span>' : '';
                var snap = c.configured && c.type !== 'webcam'
                    ? '<img src="/api/tamu/operator/cameras/' + esc(c.id) + '/snapshot" alt="' + esc(c.label || c.id) + '" class="h-44 w-full bg-slate-900 object-cover" loading="lazy" onerror="this.outerHTML=\'<div class=&quot;flex h-44 items-center justify-center bg-slate-900 text-xs text-slate-400&quot;>Snapshot belum tersedia</div>\'">'
                    : '<div class="flex h-44 items-center justify-center bg-slate-900 text-xs text-slate-400">' + (c.type === 'webcam' ? 'Webcam diambil dari browser' : 'Belum dikonfigurasi (.env HIK_*)') + '</div>';
                var act = c.configured && c.type !== 'webcam'
                    ? '<button data-start="' + esc(c.id) + '" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">Nyalakan</button>'
                    + '<button data-stop="' + esc(c.id) + '" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">Matikan</button>' : '';
                return '<div class="overflow-hidden rounded-xl border border-slate-200">'
                    + '<div class="flex items-center justify-between bg-[#0F172A] px-3 py-2 text-white"><span class="text-xs font-bold">' + esc(c.label || c.id) + '</span>' + live + '</div>'
                    + snap
                    + '<div class="flex items-center justify-between gap-2 px-3 py-2 text-xs"><span>' + esc(c.type || '') + ' · ' + esc(c.purpose || '') + '</span><span class="flex gap-1">' + act + '</span></div>'
                    + '</div>';
            }).join('') || '<p class="text-sm text-slate-500">Belum ada kamera.</p>';
        } catch (e) {
            status.textContent = 'Kamera tidak dapat dimuat';
        }
    }
    document.getElementById('cam-grid').addEventListener('click', async function (e) {
        var s = e.target.closest('[data-start]'), x = e.target.closest('[data-stop]');
        var id = s ? s.getAttribute('data-start') : (x ? x.getAttribute('data-stop') : null);
        if (!id) return;
        var act = s ? 'start' : 'stop';
        try {
            await fetch('/api/tamu/operator/cameras/' + id + '/' + act, { method: 'POST', headers: window.Tamu.headers() });
            load();
        } catch (err) {}
    });
    (async function init() { if (!await window.Tamu.guard()) return; load(); })();
})();
