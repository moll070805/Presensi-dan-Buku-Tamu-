(function () {
    var user = window.Absensi.guard(['admin']);
    if (!user) return;
    window.Absensi.profile(user);

    var canWrite = user.role === 'admin';
    if (!canWrite) document.getElementById('btn-save').style.display = 'none';
    if (user.role !== 'admin') {
        var holidayTab = document.getElementById('tab-btn-hari-libur');
        if (holidayTab) holidayTab.style.display = 'none';
    }

    document.querySelectorAll('.tab-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.tab-btn').forEach(function (x) {
                x.className = 'tab-btn rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100';
            });
            b.className = 'tab-btn rounded-lg bg-[#2563eb] px-4 py-2 font-semibold text-white';
            document.querySelectorAll('.tab-pane').forEach(function (p) { p.classList.add('hidden'); });
            var pane = document.getElementById('tab-' + b.dataset.tab);
            if (pane) pane.classList.remove('hidden');
        });
    });

    function val(id, v) {
        var el = document.getElementById(id);
        if (!el) return '';
        if (v !== undefined) {
            if (el.type === 'checkbox') el.checked = ['1', 'true', true, 1].indexOf(v) !== -1;
            else el.value = v || '';
        }
        if (el.type === 'checkbox') return el.checked ? '1' : '0';
        return el.value;
    }

    async function load() {
        var json = await window.Dash.get('/api/settings');
        if (!json.success) return;
        var s = json.data || {};
        val('s-instansi', s['app.instansi']);
        val('s-alamat', s['app.alamat']);
        val('s-timezone', s['app.timezone'] || 'Asia/Jakarta');
        val('s-datefmt', s['app.date_format'] || 'd M Y');
        val('s-retensi', s['app.log_retention_days'] || '90');
        val('s-jam-masuk', s['kerja.jam_masuk']);
        val('s-jam-pulang', s['kerja.jam_pulang']);
        val('s-toleransi', s['kerja.toleransi_menit']);
        val('s-masuk-akhir', s['absen.masuk_akhir']);
        val('s-terlambat-akhir', s['absen.terlambat_akhir']);
        val('s-checkout-awal', s['absen.checkout_awal']);
        val('s-checkout-akhir', s['absen.checkout_akhir']);
        val('s-hik-ip', s['hik.ip']);
        val('s-hik-port', s['hik.port']);
        val('s-hik-model', s['hik.model']);
        val('s-hik-interval', s['hik.sync_interval'] || '5');
        val('s-hik-auto', s['hik.auto_sync']);
        val('n-email', s['notif.email_harian']);
        val('n-push', s['notif.push_terlambat']);
        val('n-remind', s['notif.pengingat_otomatis']);
        val('b-auto', s['backup.auto']);
        val('k-face', s['security.require_face']);
        var bl = document.getElementById('b-last');
        if (bl) bl.textContent = s['backup.last_at'] ? window.Dash.fmtDateTime(s['backup.last_at']) : '-';
        var prev = document.getElementById('logo-preview');
        var empty = document.getElementById('logo-empty');
        if (s['app.logo']) {
            if (prev) { prev.src = '/storage/' + s['app.logo'].replace(/^public\//, ''); prev.classList.remove('hidden'); }
            if (empty) empty.classList.add('hidden');
        }
        var cam = await window.Dash.get('/api/settings/camera-status');
        var el = document.getElementById('cam-status');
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

    document.getElementById('btn-save').addEventListener('click', async function () {
        var res = await fetch('/api/settings', {
            method: 'PUT',
            headers: window.Absensi.headers(true),
            body: JSON.stringify({
                settings: {
                    'app.instansi': val('s-instansi'),
                    'app.alamat': val('s-alamat'),
                    'app.timezone': val('s-timezone'),
                    'app.date_format': val('s-datefmt'),
                    'app.log_retention_days': val('s-retensi'),
                    'kerja.jam_masuk': val('s-jam-masuk'),
                    'kerja.jam_pulang': val('s-jam-pulang'),
                    'kerja.toleransi_menit': val('s-toleransi'),
                    'absen.masuk_akhir': val('s-masuk-akhir'),
                    'absen.terlambat_akhir': val('s-terlambat-akhir'),
                    'absen.checkout_awal': val('s-checkout-awal'),
                    'absen.checkout_akhir': val('s-checkout-akhir'),
                    'hik.ip': val('s-hik-ip'),
                    'hik.port': val('s-hik-port'),
                    'hik.model': val('s-hik-model'),
                    'hik.sync_interval': val('s-hik-interval'),
                    'hik.auto_sync': val('s-hik-auto'),
                    'notif.email_harian': val('n-email'),
                    'notif.push_terlambat': val('n-push'),
                    'notif.pengingat_otomatis': val('n-remind'),
                    'backup.auto': val('b-auto'),
                    'security.require_face': val('k-face'),
                },
            }),
        });
        var json = await res.json().catch(function () { return {}; });
        window.Absensi.toast(json.success ? 'Pengaturan berhasil disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        load();
    });

    document.getElementById('btn-logo').addEventListener('click', function () {
        document.getElementById('logo-file').click();
    });
    document.getElementById('logo-file').addEventListener('change', async function (e) {
        var f = e.target.files[0];
        if (!f) return;
        var fd = new FormData();
        fd.append('logo', f);
        var res = await fetch('/api/settings/logo', { method: 'POST', headers: window.Absensi.headers(), body: fd });
        var json = await res.json().catch(function () { return {}; });
        window.Absensi.toast(json.success ? 'Logo disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        load();
    });
    document.getElementById('btn-backup').addEventListener('click', async function () {
        var btn = document.getElementById('btn-backup');
        btn.disabled = true;
        btn.textContent = 'Menyiapkan...';
        try {
            var res = await fetch('/api/settings/backup/download', { headers: window.Absensi.headers() });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            var blob = await res.blob();
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'backup-absensi-' + new Date().toISOString().slice(0, 10) + '.json';
            a.click();
            URL.revokeObjectURL(a.href);
            window.Absensi.toast('Backup diunduh, waktu tercatat.', 'success');
        } catch (e) {
            window.Absensi.toast('Backup gagal: ' + e.message, 'error');
        }
        btn.disabled = false;
        btn.textContent = 'Unduh Backup Sekarang';
        load();
    });

    async function rekapToday() {
        var t = new Date().toISOString().slice(0, 10);
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + t + '&end_date=' + t + '&limit=1000&page=1');
        return { t: t, rows: (json.success && json.data) || [] };
    }
    var br = document.getElementById('btn-rekap');
    if (br) br.addEventListener('click', async function () {
        var r = await rekapToday();
        var lines = [['nama', 'nim', 'waktu_in', 'waktu_out', 'status', 'catatan']];
        r.rows.forEach(function (x) {
            lines.push([window.Dash.namaPeserta(x), window.Dash.nimPeserta(x), x.waktu_in || '', x.waktu_out || '', x.status || '', (x.catatan || '').replace(/\n/g, ' ')]);
        });
        window.Dash.toCSV('rekap-' + r.t + '.csv', lines[0], lines.slice(1));
        window.Absensi.toast('Rekap ' + r.rows.length + ' baris diunduh.', 'success');
    });
    var bm = document.getElementById('btn-rekap-mail');
    if (bm) bm.addEventListener('click', async function () {
        var r = await rekapToday();
        var body = 'Rekap presensi ' + r.t + ': ' + r.rows.length + ' baris. File CSV terlampir manual (unduh dulu via tombol di samping).';
        window.location.href = 'mailto:?subject=' + encodeURIComponent('Rekap presensi ' + r.t) + '&body=' + encodeURIComponent(body);
    });

    load();
})();
