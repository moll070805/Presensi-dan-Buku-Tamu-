(function () {
    var user = window.Absensi.guard(['admin']);
    if (!user) return;
    var rows = document.getElementById('holiday-rows');
    var form = document.getElementById('holiday-form');
    async function load() {
        var res = await window.Dash.get('/api/holidays');
        rows.innerHTML = '';
        ((res.success && res.data) || []).forEach(function (h) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2">' + h.tanggal + '</td><td class="py-2">' + window.Dash.esc(h.nama) + '</td><td class="py-2">' + window.Dash.esc(h.jenis) + '</td><td class="py-2">' + (h.is_active ? 'Aktif' : 'Nonaktif') + '</td><td class="py-2"><button data-id="' + h.id + '" class="holiday-toggle rounded bg-amber-500 px-2 py-1 text-xs font-semibold text-white">' + (h.is_active ? 'Nonaktifkan' : 'Aktifkan') + '</button> <button data-delete="' + h.id + '" class="rounded bg-red-600 px-2 py-1 text-xs font-semibold text-white">Hapus</button></td>';
            rows.appendChild(tr);
        });
    }
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        var res = await fetch('/api/holidays', { method: 'POST', headers: window.Absensi.headers(true), body: JSON.stringify({ tanggal: document.getElementById('holiday-date').value, nama: document.getElementById('holiday-name').value.trim(), jenis: document.getElementById('holiday-type').value, is_active: true }) });
        var json = await res.json();
        window.Absensi.toast(json.success ? 'Hari libur ditambahkan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        if (json.success) { form.reset(); load(); }
    });
    rows.addEventListener('click', async function (e) {
        var toggle = e.target.closest('.holiday-toggle');
        var del = e.target.closest('button[data-delete]');
        if (toggle) {
            var row = await window.Dash.get('/api/holidays');
            var item = (row.data || []).find(function (x) { return String(x.id) === String(toggle.dataset.id); });
            if (item) await fetch('/api/holidays/' + item.id, { method: 'PUT', headers: window.Absensi.headers(true), body: JSON.stringify({ is_active: !item.is_active }) });
            load();
        }
        if (del && confirm('Hapus hari libur ini?')) { await fetch('/api/holidays/' + del.dataset.delete, { method: 'DELETE', headers: window.Absensi.headers() }); load(); }
    });
    load();
})();
