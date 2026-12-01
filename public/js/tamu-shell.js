(function () {
    function token() { return localStorage.getItem('tamu_token'); }
    function rawUser() { return localStorage.getItem('tamu_user'); }

    window.Tamu = {
        token: token,
        headers: function (json) {
            var h = { Accept: 'application/json', Authorization: 'Bearer ' + (token() || '') };
            if (json) h['Content-Type'] = 'application/json';
            return h;
        },
        guard: async function () {
            if (!token()) {
                window.location.href = '/login';
                return null;
            }
            try {
                var res = await fetch('/api/tamu/auth/me', { headers: window.Tamu.headers() });
                var json = await res.json();
                if (!res.ok || !json.success) throw new Error('unauthorized');
                window.Tamu.profile(json.data);
                return json.data;
            } catch (e) {
                localStorage.removeItem('tamu_token');
                localStorage.removeItem('tamu_user');
                window.location.href = '/login';
                return null;
            }
        },
        profile: function (user) {
            var name = (user && (user.nama || user.username)) || 'Operator';
            var tn = document.getElementById('tamu-name');
            if (tn) tn.textContent = name;
            var av = document.getElementById('tamu-avatar');
            if (av) av.textContent = (name || '?').trim().split(/\s+/).map(function (w) { return w.charAt(0); }).join('').slice(0, 2).toUpperCase();
        },
    };

    try {
        var cached = rawUser();
        if (cached) window.Tamu.profile(JSON.parse(cached));
    } catch (e) {}

    var dateBadge = document.getElementById('tamu-date-badge');
    if (dateBadge) {
        dateBadge.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    var logoutBtn = document.getElementById('tamu-logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async function () {
            try {
                await fetch('/api/tamu/auth/logout', { method: 'POST', headers: window.Tamu.headers() });
            } catch (e) {}
            localStorage.removeItem('tamu_token');
            localStorage.removeItem('tamu_user');
            window.location.href = '/login';
        });
    }
})();
