(function () {
    var user = window.Absensi.guard(['admin']);
    if (!user) return;
    window.Absensi.profile(user);

    var state = { page: 1, lastPage: 1, search: '', role: '', status: '', pagination: null };
    var roleKelola = ['admin', 'pembimbing', 'kabid'];

    function openModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }
    function closeModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    function statusBadge(r) {
        var on = !!r.is_active;
        return '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(on ? 'aktif' : 'tidak_aktif') + '">' + (on ? 'Aktif' : 'Tidak Aktif') + '</span>';
    }

    async function load() {
        var q = '/api/admin/users?limit=10&page=' + state.page;
        if (state.search) q += '&search=' + encodeURIComponent(state.search);
        if (state.role) q += '&role=' + encodeURIComponent(state.role);
        if (state.status !== '') q += '&is_active=' + encodeURIComponent(state.status);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        var perPage = (json.pagination && json.pagination.per_page) || 10;
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
        rows.forEach(function (r, i) {
            var no = (state.page - 1) * perPage + i + 1;
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3">' + no + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.avatar(r.nama_lengkap || r.username, r.foto) + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + window.Dash.esc(r.nama_lengkap || r.username || '-') + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.esc(r.username || '-') + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.esc(r.email || '-') + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.roleBadge(r.role) + '</td>'
                + '<td class="py-2 pr-3">' + statusBadge(r) + '</td>'
                + '<td class="py-2 pr-3 text-xs text-slate-500">' + window.Dash.fmtDateTime(r.last_login_at) + '</td>'
                + '<td class="py-2"><span class="flex gap-1">' + window.Dash.aksi3(r.id) + '</span></td>';
            tbody.appendChild(tr);
        });
        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
            state.pagination = json.pagination;
        }
        window.Dash.pager(state, load);
    }

    async function loadPegawaiOptions() {
        var sel = document.querySelector('select[name="pegawai_id"]');
        if (!sel || sel.options.length > 1) return;
        var json = await window.Dash.get('/api/referensi/pegawai');
        if (json.success && json.data) {
            json.data.forEach(function (p) {
                var opt = document.createElement('option');
                opt.value = p.pegawai_id;
                opt.textContent = p.nama + (p.nip ? ' (' + p.nip + ')' : '');
                sel.appendChild(opt);
            });
        }
    }

    async function showDetail(id) {
        var json = await window.Dash.get('/api/admin/users/' + id);
        if (!json.success) {
            window.Absensi.toast(window.Absensi.errorMessage(json), 'error');
            return;
        }
        var r = json.data || {};
        var html = window.Dash.detailHeader(r.nama_lengkap || r.username, r.foto, (r.role || '-') + ' • ' + (r.is_active ? 'Aktif' : 'Tidak Aktif'));
        var rows = [
            { label: 'Nama Lengkap', value: r.nama_lengkap || r.username },
            { label: 'Username', value: r.username },
            { label: 'Email', value: r.email },
            { label: 'Role', value: r.role },
            { label: 'Status', value: r.is_active ? 'Aktif' : 'Tidak Aktif' },
            { label: 'No. Telepon', value: r.no_telp },
            { label: 'Alamat', value: r.alamat, wide: true },
            { label: 'Terakhir Login', value: r.last_login_at ? window.Dash.fmtDateTime(r.last_login_at) : '-' },
            { label: 'Dibuat', value: r.created_at ? window.Dash.fmtDateTime(r.created_at) : '-' },
        ];
        html += window.Dash.detailGrid(rows);
        document.getElementById('detail-body').innerHTML = html;
        openModal('modal-detail');
    }

    function fillForm(r) {
        var f = document.getElementById('form-user');
        f.id.value = r.id || '';
        f.nama_lengkap.value = r.nama_lengkap || '';
        f.username.value = r.username || '';
        f.email.value = r.email || '';
        f.password.value = '';
        // Akun peserta/petugas tetap bisa disunting field lain, tapi role-nya dikunci di luar pilihan form.
        Array.prototype.slice.call(f.role.querySelectorAll('option[data-luar]')).forEach(function (o) { o.remove(); });
        if (r.role && roleKelola.indexOf(r.role) === -1) {
            var luar = document.createElement('option');
            luar.value = r.role;
            luar.textContent = r.role + ' (tidak dapat diganti dari formulir ini)';
            luar.disabled = true;
            luar.dataset.luar = '1';
            f.role.appendChild(luar);
        }
        f.role.value = r.role || 'admin';
        f.no_telp.value = r.no_telp || '';
        f.alamat.value = r.alamat || '';
        f.pegawai_id.value = r.pegawai_id || '';
        document.getElementById('modal-title').textContent = r.id ? 'Edit Pengguna' : 'Tambah Pengguna';
        document.getElementById('pw-hint').textContent = r.id ? '(kosongkan bila tidak diganti)' : '(wajib saat tambah)';
    }

    document.getElementById('rows').addEventListener('click', async function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        var id = b.dataset.id;
        if (b.dataset.act === 'view') { showDetail(id); return; }
        if (b.dataset.act === 'edit') {
            var json = await window.Dash.get('/api/admin/users/' + id);
            if (!json.success) {
                window.Absensi.toast(window.Absensi.errorMessage(json), 'error');
                return;
            }
            fillForm(json.data || {});
            loadPegawaiOptions();
            openModal('modal-user');
            return;
        }
        if (b.dataset.act === 'del') {
            if (!confirm('Hapus pengguna ini?')) return;
            var res = await fetch('/api/admin/users/' + id, { method: 'DELETE', headers: window.Absensi.headers() });
            var del = await res.json().catch(function () { return {}; });
            window.Absensi.toast(del.success ? 'Pengguna dihapus.' : window.Absensi.errorMessage(del), del.success ? 'success' : 'error');
            load();
        }
    });

    document.getElementById('btn-tambah').addEventListener('click', function () {
        fillForm({});
        loadPegawaiOptions();
        openModal('modal-user');
    });
    document.getElementById('modal-close').addEventListener('click', function () { closeModal('modal-user'); });
    document.getElementById('modal-batal').addEventListener('click', function () { closeModal('modal-user'); });
    document.getElementById('detail-close').addEventListener('click', function () { closeModal('modal-detail'); });

    document.getElementById('form-user').addEventListener('submit', async function (e) {
        e.preventDefault();
        var f = e.target;
        var payload = {
            nama_lengkap: f.nama_lengkap.value.trim() || null,
            username: f.username.value.trim(),
            email: f.email.value.trim() || null,
            no_telp: f.no_telp.value.trim() || null,
            alamat: f.alamat.value.trim() || null,
            pegawai_id: f.pegawai_id.value ? Number(f.pegawai_id.value) : null,
            notify_email: f.notify_email.checked,
            notify_whatsapp: f.notify_whatsapp.checked,
        };
        if (roleKelola.indexOf(f.role.value) !== -1) payload.role = f.role.value;
        if (f.password.value) payload.password = f.password.value;
        var id = f.id.value;
        var res = await fetch(id ? '/api/admin/users/' + id : '/api/admin/users', {
            method: id ? 'PUT' : 'POST',
            headers: window.Absensi.headers(true),
            body: JSON.stringify(payload),
        });
        var json = await res.json().catch(function () { return {}; });
        window.Absensi.toast(json.success ? json.message || 'Disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        if (json.success) {
            closeModal('modal-user');
            load();
        }
    });

    document.getElementById('f-apply').addEventListener('click', function () {
        state.search = document.getElementById('f-search').value.trim();
        state.role = document.getElementById('f-role').value;
        state.status = document.getElementById('f-status').value;
        state.page = 1;
        load();
    });

    load();
})();
