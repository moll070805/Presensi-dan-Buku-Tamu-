(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');
    async function load() {
        var json = await window.Dash.get('/api/settings');
        if (!json.success) return;
        var s = json.data || {};
        var set = function (id, v) { var el = document.getElementById(id); if (el) el.value = v || ''; };
        set('s-app-name', s['app.name']);
        set('s-jam-masuk', s['kerja.jam_masuk']);
        set('s-jam-pulang', s['kerja.jam_pulang']);
        set('s-toleransi', s['kerja.toleransi_menit']);
        set('s-hik-ip', s['hik.ip']);
        var cam = await window.Dash.get('/api/settings/camera-status');
        var el = document.getElementById('cam-status');
        if (el) {
            if (cam.success && cam.data && cam.data.connected) {
                el.textContent = 'Terhubung (' + cam.data.ip + ':' + cam.data.port + ', ' + (cam.data.latency_ms || '-') + 'ms)';
                el.className = 'font-semibold text-emerald-600';
            } else if (cam.success && cam.data) {
                el.textContent = 'Terputus' + (cam.data.reason ? ' (' + cam.data.reason + ')' : '');
                el.className = 'font-semibold text-red-600';
            } else {
                el.textContent = 'Terputus';
                el.className = 'font-semibold text-red-600';
            }
        }
    }
    load();
})();
