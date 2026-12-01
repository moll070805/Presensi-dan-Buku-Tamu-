(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid', 'peserta', 'petugas']);
    if (!user) return;
    window.Absensi.profile(user);

    var ti = document.getElementById('tab-info');
    var tp = document.getElementById('tab-pass');
    var fi = document.getElementById('form-info');
    var fp = document.getElementById('form-pass');

    function paint(activeInfo) {
        if (!ti || !tp) return;
        ti.className = 'rounded-lg px-4 py-2 ' + (activeInfo ? 'bg-[#2563eb] font-semibold text-white' : 'font-medium text-slate-600 hover:bg-slate-100');
        tp.className = 'rounded-lg px-4 py-2 ' + (!activeInfo ? 'bg-[#2563eb] font-semibold text-white' : 'font-medium text-slate-600 hover:bg-slate-100');
        if (fi) fi.classList.toggle('hidden', !activeInfo);
        if (fp) fp.classList.toggle('hidden', activeInfo);
    }
    if (ti) ti.addEventListener('click', function () { paint(true); });
    if (tp) tp.addEventListener('click', function () { paint(false); });

    function fill(u) {
        var name = u.nama_lengkap || u.nama || u.username || '...';
        var role = window.Absensi.roleLabel(u.role);
        var av = document.getElementById('p-avatar');
        var ph = document.getElementById('p-photo');
        if (u.foto) {
            if (ph) { ph.src = u.foto; ph.classList.remove('hidden'); }
            if (av) av.classList.add('hidden');
        } else {
            if (av) { av.textContent = name.charAt(0).toUpperCase(); av.classList.remove('hidden'); }
            if (ph) ph.classList.add('hidden');
        }
        var pn = document.getElementById('p-name');
        if (pn) pn.textContent = name;
        var pr = document.getElementById('p-role');
        if (pr) pr.textContent = role;
        var pe = document.getElementById('p-email');
        if (pe) pe.textContent = u.email || '-';
        var dl = document.getElementById('p-detail');
        if (dl) {
            var rows = [['Username', u.username], ['Role', role], ['Email', u.email], ['No. Telepon', u.no_telp], ['Alamat', u.alamat]];
            var html = '';
            rows.forEach(function (r) { html += '<div class="rounded-lg bg-slate-50 px-3 py-2"><dt class="text-slate-500">' + r[0] + '</dt><dd class="font-medium">' + window.Dash.esc(r[1] || '-') + '</dd></div>'; });
            dl.innerHTML = html;
        }
        if (fi) {
            fi.nama_lengkap.value = u.nama_lengkap || '';
            fi.username.value = u.username || '';
            fi.email.value = u.email || '';
            fi.no_telp.value = u.no_telp || '';
            fi.alamat.value = u.alamat || '';
        }
    }

    async function refresh() {
        var json = await window.Dash.get('/api/auth/me');
        if (json.success && json.data) {
            fill(json.data);
            window.Absensi.profile(json.data);
            try {
                var raw = localStorage.getItem('absensi_user') || sessionStorage.getItem('absensi_user');
                if (raw) {
                    if (localStorage.getItem('absensi_user')) localStorage.setItem('absensi_user', JSON.stringify(json.data));
                    else sessionStorage.setItem('absensi_user', JSON.stringify(json.data));
                }
            } catch (e) {}
        } else fill(user);
    }

    if (fi) fi.addEventListener('submit', async function (e) {
        e.preventDefault();
        var res = await fetch('/api/auth/profile', {
            method: 'PUT',
            headers: window.Absensi.headers(true),
            body: JSON.stringify({
                nama_lengkap: fi.nama_lengkap.value.trim() || null,
                username: fi.username.value.trim(),
                email: fi.email.value.trim() || null,
                no_telp: fi.no_telp.value.trim() || null,
                alamat: fi.alamat.value.trim() || null,
            }),
        });
        var json = await res.json().catch(function () { return {}; });
        window.Absensi.toast(json.success ? 'Profil diperbarui.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        if (json.success) refresh();
    });

    if (fp) fp.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (fp.password_baru.value !== fp.password_baru_confirmation.value) {
            window.Absensi.toast('Konfirmasi password tidak sama.', 'error');
            return;
        }
        var res = await fetch('/api/auth/password', {
            method: 'PUT',
            headers: window.Absensi.headers(true),
            body: JSON.stringify({
                password_lama: fp.password_lama.value,
                password_baru: fp.password_baru.value,
                password_baru_confirmation: fp.password_baru_confirmation.value,
            }),
        });
        var json = await res.json().catch(function () { return {}; });
        window.Absensi.toast(json.success ? 'Password diganti.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        if (json.success) fp.reset();
    });

    paint(true);
    refresh();
})();
