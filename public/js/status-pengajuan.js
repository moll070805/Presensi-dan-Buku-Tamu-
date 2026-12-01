(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');
    var canDecide = ['kabid', 'admin', 'pembimbing'].indexOf(user.role) !== -1;
    var state = { page: 1, lastPage: 1, search: '', jenis: 'izin' };
    function parseCatatan(c) {
        var p = String(c || '').split('|');
        return { jenis: p[0] || '-', status: p[1] || 'Menunggu', ket: p[2] || '-' };
    }
    function jenisAktif() {
        var sel = document.getElementById('f-jenis');
        if (sel) return sel.value;
        var path = window.location.pathname;
        if (path.indexOf('/sakit') !== -1) return 'sakit';
        if (path.indexOf('/alpa') !== -1) return 'alpa';
        return 'izin';
    }
    async function load() {
        state.jenis = jenisAktif();
        var q = '/api/admin/pengajuan/' + state.jenis + '?limit=10&page=' + state.page + '&status=semua';
        if (state.search) q += '&search=' + encodeURIComponent(state.search);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
            var rows = (json.success && json.data) || [];
            rows.forEach(function (r) {
                var c = parseCatatan(r.catatan);
                var tr = document.createElement('tr');
                var aksi = '-';
                if (canDecide) {
                    if (c.status === 'Menunggu') {
                        aksi = '<button data-act="setuju" data-id="' + r.id + '" class="mr-1 rounded bg-emerald-600 px-2 py-1 text-xs font-bold text-white">Setuju</button>'
                            + '<button data-act="tolak" data-id="' + r.id + '" class="mr-1 rounded bg-red-600 px-2 py-1 text-xs font-bold text-white">Tolak</button>'
                            + '<button data-act="hapus" data-id="' + r.id + '" class="rounded bg-slate-500 px-2 py-1 text-xs font-bold text-white">Hapus</button>';
                    } else {
                        aksi = '<span class="text-xs font-semibold text-slate-500">' + c.status + '</span>';
                    }
                }
                var badge = '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(c.status.toLowerCase()) + '">' + c.status + '</span>';
                tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + window.Dash.namaPeserta(r) + '</td>'
                    + '<td class="py-2 pr-3">' + window.Dash.fmtDate(r.waktu_in) + '</td>'
                    + '<td class="py-2 pr-3">' + c.ket + '</td>'
                    + '<td class="py-2 pr-3">' + badge + '</td>'
                    + '<td class="py-2">' + aksi + '</td>';
                tbody.appendChild(tr);
            });
        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
        }
        window.Dash.pager(state, load);
    }
    document.addEventListener('click', async function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        var act = b.getAttribute('data-act');
        var id = b.getAttribute('data-id');
        if (act === 'setuju' || act === 'tolak') {
            var res = await fetch('/api/admin/pengajuan/' + id + '/putusan', {
                method: 'PUT', headers: window.Absensi.headers(true),
                body: JSON.stringify({ putusan: act === 'setuju' ? 'Disetujui' : 'Ditolak' }),
            });
            var json = await res.json();
            window.Absensi.toast(json.success ? 'Putusan disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
            load();
        }
        if (act === 'hapus') {
            if (!confirm('Hapus pengajuan ini?')) return;
            var res = await fetch('/api/admin/pengajuan/' + id, { method: 'DELETE', headers: window.Absensi.headers() });
            var json = await res.json();
            window.Absensi.toast(json.success ? 'Pengajuan dihapus.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
            load();
        }
    });
    var fa = document.getElementById('f-apply');
    if (fa) fa.addEventListener('click', function () {
        var s = document.getElementById('f-search');
        state.search = s ? s.value.trim() : '';
        state.page = 1;
        load();
    });
    var fj = document.getElementById('f-jenis');
    if (fj) fj.addEventListener('change', function () { state.page = 1; load(); });
    async function loadPesertaDropdown() {
        var sel = document.getElementById('catat-peserta');
        if (!sel) return;
        try {
            var url = (user && user.role === 'pembimbing') ? '/api/admin/peserta?pembimbing_id=' + user.id + '&limit=100' : '/api/admin/peserta?limit=100';
            var res = await window.Dash.get(url);
            if (res.success && res.data) {
                sel.innerHTML = '<option value="">-- Pilih Peserta --</option>' +
                    res.data.map(function (p) {
                        return '<option value="' + (p.id || p.peserta_id) + '">' + p.nama_lengkap + ' (' + (p.nim || '-') + ')</option>';
                    }).join('');
            }
        } catch (e) {}
    }

    function openCatatModal() {
        var m = document.getElementById('modal-catat');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
        loadPesertaDropdown();
        var tgl = document.getElementById('catat-tanggal');
        if (tgl) tgl.value = new Date().toISOString().slice(0, 10);
        var j = document.getElementById('catat-jenis');
        if (j) j.value = state.jenis;
    }

    function closeCatatModal() {
        var m = document.getElementById('modal-catat');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    var bc = document.getElementById('btn-catat');
    if (bc) bc.addEventListener('click', openCatatModal);

    var cc = document.getElementById('catat-close');
    if (cc) cc.addEventListener('click', closeCatatModal);

    var cb = document.getElementById('catat-batal');
    if (cb) cb.addEventListener('click', closeCatatModal);

    var formCatat = document.getElementById('form-catat');
    if (formCatat) {
        formCatat.addEventListener('submit', async function (e) {
            e.preventDefault();
            var payload = {
                peserta_id: document.getElementById('catat-peserta').value,
                tanggal: document.getElementById('catat-tanggal').value,
                jenis: document.getElementById('catat-jenis').value,
                keterangan: document.getElementById('catat-ket').value.trim(),
            };

            if (!payload.peserta_id) {
                window.Absensi.toast('Pilih peserta terlebih dahulu.', 'error');
                return;
            }

            var res = await fetch('/api/admin/pengajuan', {
                method: 'POST', headers: window.Absensi.headers(true),
                body: JSON.stringify(payload),
            });
            var json = await res.json();
            if (json.success) {
                window.Absensi.toast('Pengajuan berhasil dicatat.', 'success');
                closeCatatModal();
                formCatat.reset();
                load();
            } else {
                window.Absensi.toast(window.Absensi.errorMessage(json), 'error');
            }
        });
    }
    load();
})();
