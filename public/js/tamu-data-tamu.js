(function () {
    var page = 1, lastPage = 1, editId = null;
    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function showPrev(id, path) {
        var el = document.getElementById(id);
        if (!el) return;
        if (path) { el.src = '/storage/' + path; el.classList.remove('hidden'); }
        else { el.src = ''; el.classList.add('hidden'); }
    }
    function openModal(title) {
        document.getElementById('modal-title').textContent = title;
        var m = document.getElementById('modal-tamu');
        m.classList.remove('hidden'); m.classList.add('flex');
    }
    function closeModal() {
        var m = document.getElementById('modal-tamu');
        m.classList.add('hidden'); m.classList.remove('flex');
    }
    async function load() {
        var tbody = document.getElementById('rows');
        var q = document.getElementById('f-search').value.trim();
        try {
            var url = '/api/tamu/operator/tamu?limit=10&page=' + page + (q ? '&search=' + encodeURIComponent(q) : '');
            var res = await fetch(url, { headers: window.Tamu.headers() });
            var json = await res.json();
            if (!res.ok || !json.success) throw new Error('fail');
            var pg = json.pagination || {};
            lastPage = pg.last_page || 1;
            document.getElementById('pg-info').textContent = (pg.current_page || 1) + ' / ' + lastPage;
            tbody.innerHTML = (json.data || []).map(function (t) {
                var foto = t.foto
                    ? '<img src="/storage/' + esc(t.foto) + '" alt="foto" class="h-10 w-10 rounded-full object-cover">'
                    : '<span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#0B2545] text-xs font-bold text-white">' + esc(String(t.nama || '?').trim().split(/\s+/).map(function (w) { return w.charAt(0); }).join('').slice(0, 2).toUpperCase()) + '</span>';
                return '<tr>'
                    + '<td class="py-2 pr-3">' + foto + '</td>'
                    + '<td class="py-2 pr-3 font-medium">' + esc(t.nama || '-') + '</td>'
                    + '<td class="py-2 pr-3 font-mono text-xs">' + esc(t.employee_no || t.nik || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(t.instansi || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(t.no_telp || '-') + '</td>'
                    + '<td class="py-2 pr-3">' + esc(t.email || '-') + '</td>'
                    + '<td class="py-2"><span class="flex gap-1">'
                    + '<button data-edit="' + t.id + '" class="rounded-lg border border-slate-200 px-2 py-1 text-xs hover:bg-slate-50">Ubah</button>'
                    + '<button data-faces="' + t.id + '" class="rounded-lg border border-slate-200 px-2 py-1 text-xs hover:bg-slate-50">Wajah</button>'
                    + '<button data-del="' + t.id + '" class="rounded-lg border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50">Hapus</button>'
                    + '</span></td></tr>';
            }).join('') || '<tr><td colspan="7" class="py-6 text-center text-slate-500">Belum ada data tamu.</td></tr>';
        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-6 text-center text-slate-500">Gagal memuat data.</td></tr>';
        }
    }
    document.getElementById('rows').addEventListener('click', async function (e) {
        var eb = e.target.closest('[data-edit]');
        var fb = e.target.closest('[data-faces]');
        var db = e.target.closest('[data-del]');
        if (fb) {
            var fid = fb.getAttribute('data-faces');
            try {
                var fr = await fetch('/api/tamu/operator/tamu/' + fid + '/faces', { headers: window.Tamu.headers() });
                var fj = await fr.json();
                if (!fr.ok || !fj.success) throw new Error('fail');
                var list = (fj.data || []).map(function (r) {
                    return 'depan: ' + (r.foto_wajah || '-') + '\nkiri: ' + (r.foto_wajah_kiri || '-') + '\nkanan: ' + (r.foto_wajah_kanan || '-');
                }).join('\n---\n') || 'Belum ada wajah terdaftar.';
                alert(list);
            } catch (err) {}
            return;
        }
        if (eb) {
            var id = eb.getAttribute('data-edit');
            try {
                var res = await fetch('/api/tamu/operator/tamu/' + id, { headers: window.Tamu.headers() });
                var json = await res.json();
                if (!res.ok || !json.success) throw new Error('fail');
                editId = id;
                document.getElementById('f-nama').value = json.data.nama || '';
                document.getElementById('f-telp').value = json.data.no_telp || '';
                document.getElementById('f-nik').value = json.data.nik || '';
                document.getElementById('f-instansi').value = json.data.instansi || '';
                document.getElementById('f-alamat').value = json.data.alamat || '';
                document.getElementById('f-email').value = json.data.email || '';
                ['f-depan', 'f-kiri', 'f-kanan'].forEach(function (fid) {
                    var el = document.getElementById(fid);
                    if (el) el.value = '';
                });
                showPrev('f-prev-depan', json.data.foto);
                showPrev('f-prev-kiri', json.data.foto_wajah_kiri);
                showPrev('f-prev-kanan', json.data.foto_wajah_kanan);
                openModal('Ubah Tamu');
            } catch (err) {}
        }
        if (db) {
            if (!confirm('Hapus tamu ini?')) return;
            try {
                var r2 = await fetch('/api/tamu/operator/tamu/' + db.getAttribute('data-del'), { method: 'DELETE', headers: window.Tamu.headers() });
                if (r2.ok) load();
            } catch (err) {}
        }
    });
    document.getElementById('btn-tambah').addEventListener('click', function () {
        editId = null;
        document.getElementById('form-tamu').reset();
        showPrev('f-prev-depan', null);
        showPrev('f-prev-kiri', null);
        showPrev('f-prev-kanan', null);
        openModal('Tambah Tamu');
    });
    document.getElementById('modal-close').addEventListener('click', closeModal);
    document.getElementById('modal-batal').addEventListener('click', closeModal);
    document.getElementById('f-apply').addEventListener('click', function () { page = 1; load(); });
    document.getElementById('pg-prev').addEventListener('click', function () { if (page > 1) { page--; load(); } });
    document.getElementById('pg-next').addEventListener('click', function () { if (page < lastPage) { page++; load(); } });
    ['f-depan', 'f-kiri', 'f-kanan'].forEach(function (fid, i) {
        var inp = document.getElementById(fid);
        if (!inp) return;
        inp.addEventListener('change', function () {
            var f = inp.files[0];
            if (!f) return;
            if (!/^image\/(jpeg|png)$/.test(f.type || '') || f.size > 2 * 1024 * 1024) { inp.value = ''; return; }
            showPrev(['f-prev-depan', 'f-prev-kiri', 'f-prev-kanan'][i], null);
            var el = document.getElementById(['f-prev-depan', 'f-prev-kiri', 'f-prev-kanan'][i]);
            if (el) { el.src = URL.createObjectURL(f); el.classList.remove('hidden'); }
        });
    });
    document.getElementById('form-tamu').addEventListener('submit', async function (e) {
        e.preventDefault();
        var fd = new FormData();
        fd.append('nama', document.getElementById('f-nama').value.trim());
        fd.append('no_telp', document.getElementById('f-telp').value.trim());
        ['nik', 'instansi', 'alamat', 'email'].forEach(function (k) {
            var v = document.getElementById('f-' + (k === 'instansi' ? 'instansi' : k)).value.trim();
            if (v) fd.append(k, v);
        });
        var d = document.getElementById('f-depan').files[0];
        var kl = document.getElementById('f-kiri').files[0];
        var kn = document.getElementById('f-kanan').files[0];
        if (d) fd.append('foto_wajah_depan', d);
        if (kl) fd.append('foto_wajah_kiri', kl);
        if (kn) fd.append('foto_wajah_kanan', kn);
        try {
            var url = editId ? '/api/tamu/operator/tamu/' + editId : '/api/tamu/operator/tamu';
            var res = await fetch(url, {
                method: editId ? 'POST' : 'POST',
                headers: { Accept: 'application/json', Authorization: 'Bearer ' + (window.Tamu.token() || '') },
                body: (() => { if (editId) fd.append('_method', 'PUT'); return fd; })(),
            });
            var json = await res.json();
            if (!res.ok || !json.success) {
                alert((json.error && json.error.message) || 'Gagal menyimpan tamu.');
                return;
            }
            closeModal(); load();
        } catch (err) { alert('Tidak dapat menghubungi server.'); }
    });
    (async function init() {
        if (!await window.Tamu.guard()) return;
        load();
    })();
})();
