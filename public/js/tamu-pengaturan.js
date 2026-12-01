(function () {
    function flash(id, ok, text) {
        var el = document.getElementById(id);
        el.textContent = text;
        el.className = 'mt-3 rounded-lg px-4 py-3 text-sm font-medium ' + (ok ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-red-50 text-red-700 ring-1 ring-red-200');
        el.classList.remove('hidden');
    }
    document.getElementById('form-profil').addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
            var res = await fetch('/api/tamu/auth/profile', {
                method: 'PUT', headers: window.Tamu.headers(true),
                body: JSON.stringify({ nama: document.getElementById('p-nama').value.trim(), email: document.getElementById('p-email').value.trim() || null }),
            });
            var json = await res.json();
            if (!res.ok || !json.success) { flash('prof-msg', false, (json.error && json.error.message) || 'Gagal menyimpan.'); return; }
            localStorage.setItem('tamu_user', JSON.stringify(json.data));
            window.Tamu.profile(json.data);
            flash('prof-msg', true, 'Profil diperbarui.');
        } catch (err) { flash('prof-msg', false, 'Tidak dapat menghubungi server.'); }
    });
    document.getElementById('form-password').addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
            var res = await fetch('/api/tamu/auth/password', {
                method: 'PUT', headers: window.Tamu.headers(true),
                body: JSON.stringify({ password_lama: document.getElementById('pw-lama').value, password_baru: document.getElementById('pw-baru').value, password_baru_confirmation: document.getElementById('pw-konf').value }),
            });
            var json = await res.json();
            if (!res.ok || !json.success) { flash('pass-msg', false, (json.error && json.error.message) || 'Gagal ganti password.'); return; }
            e.target.reset();
            flash('pass-msg', true, 'Password diganti.');
        } catch (err) { flash('pass-msg', false, 'Tidak dapat menghubungi server.'); }
    });
    (async function init() {
        var user = await window.Tamu.guard();
        if (!user) return;
        document.getElementById('p-nama').value = user.nama || '';
        document.getElementById('p-username').value = user.username || '';
        document.getElementById('p-email').value = user.email || '';
    })();
})();
