(function () {
    function token() {
        return localStorage.getItem('absensi_token') || sessionStorage.getItem('absensi_token');
    }

    window.Absensi = {
        token: token,
        headers: function (json) {
            var h = { Accept: 'application/json', Authorization: 'Bearer ' + (token() || '') };
            if (json) h['Content-Type'] = 'application/json';
            return h;
        },
        roleLabel: function (role) {
            var map = { admin: 'Administrator', kabid: 'Kabid', pembimbing: 'Pembimbing', petugas: 'Petugas', peserta: 'Peserta' };
            return map[role] || role || '...';
        },
        // Kolom foto di database menyimpan jalur relatif disk (contoh: "faces/2_depan.jpg").
        // Dipakai apa adanya di <img src>, peramban menafsirkan jalur itu relatif terhadap
        // alamat halaman sehingga jatuh ke 404 dan yang tampil adalah ikon gambar rusak.
        fotoUrl: function (v) {
            var s = String(v || '').trim();
            if (!s) return '';
            s = s.replace(/^public\//, '');
            if (/^(https?:)?\/\//.test(s) || s.charAt(0) === '/') return s;
            return '/storage/' + s;
        },
        profile: function (user) {
            var name = (user && (user.nama_lengkap || user.nama || user.username)) || '...';
            var role = window.Absensi.roleLabel(user && user.role);
            var photo = window.Absensi.fotoUrl(user && (user.foto_profil || user.foto));
            var tn = document.getElementById('topbar-username');
            if (tn) tn.textContent = name;
            var tp = document.getElementById('topbar-photo');
            if (tp) {
                if (photo) { tp.src = photo; tp.onerror = function () { tp.classList.add('hidden'); }; tp.classList.remove('hidden'); }
                else { tp.classList.add('hidden'); }
            }
            var sn = document.getElementById('sidebar-name');
            if (sn) sn.textContent = name;
            var sr = document.getElementById('sidebar-role');
            if (sr) sr.textContent = role;
            var sa = document.getElementById('sidebar-avatar');
            if (sa) sa.textContent = (name || '?').charAt(0).toUpperCase();
            var sp = document.getElementById('sidebar-photo');
            if (sp) {
                if (photo) {
                    sp.src = photo;
                    sp.onerror = function () { sp.classList.add('hidden'); if (sa) sa.classList.remove('hidden'); };
                    sp.classList.remove('hidden');
                    if (sa) sa.classList.add('hidden');
                }
                else { sp.classList.add('hidden'); if (sa) sa.classList.remove('hidden'); }
            }
        },
        clock: function () {
            var el = document.getElementById('topbar-clock');
            if (!el) return;
            var d = new Date();
            el.textContent = d.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' })
                + ' ' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(/\./g, ':') + ' WIB';
        },
        guard: function (roles) {
            var raw = localStorage.getItem('absensi_user') || sessionStorage.getItem('absensi_user');
            if (!token() || !raw) {
                window.location.href = '/absensi/login';
                return null;
            }
            var user = null;
            try {
                user = JSON.parse(raw);
            } catch (e) {
                window.location.href = '/absensi/login';
                return null;
            }
            window.Absensi.profile(user);
            if (roles && roles.indexOf(user.role) === -1) {
                var home = {
                    peserta: '/peserta/dashboard',
                    admin: '/admin/dashboard',
                    pembimbing: '/pembimbing/dashboard',
                    kabid: '/kabid/dashboard',
                };
                window.location.href = home[user.role] || '/dashboard/' + user.role;
                return null;
            }
            return user;
        },
        logout: function () {
            var t = token();
            if (t) {
                fetch('/api/auth/logout', { method: 'POST', headers: this.headers() }).catch(function () {});
            }
            localStorage.removeItem('absensi_token');
            localStorage.removeItem('absensi_user');
            sessionStorage.removeItem('absensi_token');
            sessionStorage.removeItem('absensi_user');
            window.location.href = '/';
        },
        toast: function (message, type) {
            var el = document.getElementById('toast');
            if (!el) return;
            var colors = {
                success: 'bg-emerald-600 text-white',
                error: 'bg-red-600 text-white',
                warning: 'bg-amber-500 text-white',
            };
            el.className = 'fixed right-5 top-16 z-50 max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg ' + (colors[type] || colors.success);
            el.textContent = message;
            el.classList.remove('hidden');
            setTimeout(function () {
                el.classList.add('hidden');
            }, 4000);
        },
        errorMessage: function (json, fallback) {
            return (json && json.error && json.error.message) || fallback || 'Terjadi kesalahan.';
        },
    };

    window.Absensi.clock();
    setInterval(window.Absensi.clock, 1000);

    (function brand() {
        fetch('/api/settings', { headers: window.Absensi.headers(), cache: 'no-store' })
            .then(function (r) { return r.json().catch(function () { return {}; }); })
            .then(function (json) {
                var s = (json.success && json.data) || {};
                var logo = document.getElementById('sidebar-logo');
                var fb = document.getElementById('sidebar-logo-fallback');
                if (s['app.logo'] && logo) {
                    logo.src = '/storage/' + String(s['app.logo']).replace(/^public\//, '');
                    logo.classList.remove('hidden');
                    if (fb) fb.classList.add('hidden');
                }
                var brand = document.getElementById('sidebar-brand');
                if (brand && s['app.instansi']) brand.textContent = s['app.instansi'];
            })
            .catch(function () {});
    })();

    var bell = document.getElementById('topbar-bell');
    var bellDot = document.getElementById('topbar-bell-dot');
    var pesanPengingat = '';
    var antreanSinkron = 0;

    function peranSaatIni() {
        var raw = localStorage.getItem('absensi_user') || sessionStorage.getItem('absensi_user');
        try { return (JSON.parse(raw) || {}).role || ''; } catch (e) { return ''; }
    }

    function lukisLonceng() {
        if (!bellDot) return;
        var on = !!pesanPengingat || antreanSinkron > 0;
        bellDot.style.display = on ? 'block' : 'none';
        bellDot.title = pesanPengingat || (antreanSinkron > 0 ? antreanSinkron + ' peserta menunggu sinkronisasi terminal' : '');
    }

    if (bell) bell.addEventListener('click', async function () {
        var role = peranSaatIni();
        if (['admin', 'pembimbing', 'kabid'].indexOf(role) !== -1) {
            try {
                var res = await fetch('/api/settings/reminder', { headers: window.Absensi.headers(), cache: 'no-store' });
                var json = await res.json().catch(function () { return {}; });
                if (json.success && json.data && json.data.active) {
                    window.Absensi.toast(json.data.message, 'warning');
                    return;
                }
            } catch (e) {}
        }
        if (role === 'kabid') window.location.href = '/kabid/status';
        else if (role === 'admin') window.location.href = antreanSinkron > 0 ? '/admin/perangkat#antrean-sinkron' : '/admin/log';
        else if (role === 'pembimbing') window.location.href = '/pembimbing/monitoring';
        else window.Absensi.toast('Tidak ada notifikasi baru.', 'success');
    });

    (function pantauLonceng() {
        var role = peranSaatIni();
        if (['admin', 'pembimbing', 'kabid'].indexOf(role) === -1) return;
        fetch('/api/settings/reminder', { headers: window.Absensi.headers(), cache: 'no-store' })
            .then(function (r) { return r.json().catch(function () { return {}; }); })
            .then(function (json) {
                pesanPengingat = (json.success && json.data && json.data.active) ? json.data.message : '';
                lukisLonceng();
            })
            .catch(function () {});
        if (role !== 'admin') return;
        fetch('/api/admin/sinkron-terminal', { headers: window.Absensi.headers(), cache: 'no-store' })
            .then(function (r) { return r.json().catch(function () { return {}; }); })
            .then(function (json) {
                antreanSinkron = (json.success && Array.isArray(json.data)) ? json.data.length : 0;
                lukisLonceng();
            })
            .catch(function () {});
    })();

    var logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) logoutBtn.addEventListener('click', function () {
        window.Absensi.logout();
    });

    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out-quad',
            once: true,
            offset: 100
        });
    }

    document.documentElement.style.scrollBehavior = 'smooth';
})();
