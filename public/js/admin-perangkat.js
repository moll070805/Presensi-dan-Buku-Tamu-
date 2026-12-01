(function () {
    var user = window.Absensi.guard(['admin']);
    if (!user) return;
    window.Absensi.profile(user);

    var autoSync = localStorage.getItem('hik_auto_sync') === '1';
    function paintToggle(on) {
        var t = document.getElementById('sync-toggle');
        var k = document.getElementById('sync-knob');
        if (!t || !k) return;
        t.style.background = on ? '#2563eb' : '#cbd5e1';
        k.style.left = on ? '1.375rem' : '0.125rem';
        t.setAttribute('aria-pressed', on ? 'true' : 'false');
    }
    var tg = document.getElementById('sync-toggle');
    if (tg) tg.addEventListener('click', function () {
        autoSync = !autoSync;
        localStorage.setItem('hik_auto_sync', autoSync ? '1' : '0');
        paintToggle(autoSync);
        window.Absensi.toast('Sinkronisasi otomatis ' + (autoSync ? 'diaktifkan.' : 'dimatikan.'), 'success');
    });

    function val(id, v) {
        var el = document.getElementById(id);
        if (!el) return '';
        if (v !== undefined) el.value = v || '';
        return el.value;
    }

    function paintStatus(connected, detail, latency) {
        var st = document.getElementById('d-status');
        if (!st) return;
        if (connected) {
            st.textContent = 'Terhubung' + (detail ? ' (' + detail + ')' : '') + (latency ? ', ' + latency + 'ms' : '');
            st.className = 'font-semibold text-emerald-600';
        } else {
            st.textContent = 'Terputus' + (detail ? ' (' + detail + ')' : '');
            st.className = 'font-semibold text-red-600';
        }
    }

    function badgeFor(connected) {
        return connected
            ? '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold bg-emerald-100 text-emerald-700">Terhubung</span>'
            : '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold bg-red-100 text-red-700">Terputus</span>';
    }

    function renderDeviceTable(s, connected) {
        var tbody = document.getElementById('rows-dev');
        if (!tbody) return;
        tbody.innerHTML = '';
        var tr = document.createElement('tr');
        var badge = badgeFor(connected);
        tr.innerHTML = '<td class="py-2 pr-3">1</td>'
            + '<td class="py-2 pr-3 font-medium">' + window.Dash.esc(s['hik.model'] || 'Hikvision DS-K1TA70MI-T') + '</td>'
            + '<td class="py-2 pr-3 font-mono">' + window.Dash.esc(s['hik.ip'] || '-') + '</td>'
            + '<td class="py-2 pr-3">Pintu Masuk</td>'
            + '<td class="py-2 pr-3">' + badge + '</td>'
            + '<td class="py-2 pr-3 text-xs" id="dev-last">-</td>'
            + '<td class="py-2"><span class="flex gap-1">' + window.Dash.aksi3('dev-1') + '</span></td>';
        tbody.appendChild(tr);
    }

    function paintCam(cam) {
        var d = (cam && cam.data) || {};
        var ok = !!(cam && cam.success && d.connected);
        var detail = (d.ip || '') + (d.port ? ':' + d.port : '');
        if (!ok && d.reason) detail = d.reason;
        paintStatus(ok, detail, d.latency_ms);
        return { ok: ok, d: d };
    }

    async function loadSettings() {
        var json = await window.Dash.get('/api/settings');
        if (!json.success) return;
        var s = json.data || {};
        val('s-hik-ip', s['hik.ip']);
        val('s-interval', s['hik.sync_interval'] || '5');
        autoSync = String(s['hik.auto_sync'] || localStorage.getItem('hik_auto_sync') || '1') === '1';
        paintToggle(autoSync);
        var dip = document.getElementById('d-ip');
        if (dip) dip.textContent = s['hik.ip'] || '-';
        var dport = document.getElementById('d-port');
        if (dport) dport.textContent = s['hik.port'] || '80';
        var dname = document.getElementById('d-name');
        if (dname && s['hik.model']) dname.textContent = s['hik.model'];
        var cam = await window.Dash.get('/api/settings/camera-status');
        var r = paintCam(cam);
        renderDeviceTable(s, r.ok);
        var sl = document.getElementById('s-last');
        if (sl) sl.textContent = (r.d && r.d.last_ok_at) ? window.Dash.fmtDateTime(r.d.last_ok_at) : '-';
        var dl = document.getElementById('dev-last');
        if (dl && r.d && r.d.last_ok_at) dl.textContent = window.Dash.fmtDateTime(r.d.last_ok_at);
    }

    async function testConn() {
        var bt = document.getElementById('btn-test');
        var st = document.getElementById('d-status');
        if (bt) { bt.disabled = true; bt.textContent = 'Menguji...'; }
        if (st) { st.textContent = 'Menguji koneksi...'; st.className = 'font-semibold text-slate-500'; }
        var cam = await window.Dash.get('/api/settings/camera-status');
        var r = paintCam(cam);
        if (r.ok) window.Absensi.toast('Terhubung (' + r.d.ip + ':' + r.d.port + ', ' + r.d.latency_ms + 'ms).', 'success');
        else window.Absensi.toast('Terputus: ' + ((r.d && r.d.reason) || 'terminal tidak menjawab'), 'error');
        if (bt) { bt.disabled = false; bt.textContent = 'Uji Koneksi'; }
        loadSettings();
        loadLog();
    }

    async function loadLog() {
        var json = await window.Dash.get('/api/admin/sightings?limit=15');
        var tbody = document.getElementById('rows');
        if (!tbody) return;
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        rows.forEach(function (r) {
            var tr = document.createElement('tr');
            var aksi = String(r.error_message || '').split(':')[0] || '-';
            var foto = (r.presensi && (r.presensi.foto_in || r.presensi.foto_out)) || '';
            var fotoHtml = foto
                ? '<a href="/storage/' + window.Dash.esc(String(foto).replace(/^public\//, '')) + '" target="_blank"><img src="/storage/' + window.Dash.esc(String(foto).replace(/^public\//, '')) + '" class="h-10 w-10 rounded-md object-cover" loading="lazy" onerror="this.style.display=\'none\'"></a>'
                : '<span class="text-slate-300">-</span>';
            var delay = '-';
            try {
                if (r.occurred_at && r.processed_at) delay = Math.max(0, Math.round((new Date(r.processed_at) - new Date(r.occurred_at)) / 1000)) + 's';
            } catch (e) {}
            tr.innerHTML = '<td class="py-2 pr-3">' + fotoHtml + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDateTime(r.occurred_at) + '</td>'
                + '<td class="py-2 pr-3 font-mono">' + window.Dash.esc(r.employee_no || '-') + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.result) + '">' + window.Dash.esc(r.result || '-') + '</span></td>'
                + '<td class="py-2 pr-3 text-xs">' + delay + '</td>'
                + '<td class="py-2 text-xs text-slate-600">' + window.Dash.esc(aksi) + '</td>';
            tbody.appendChild(tr);
        });
        if (!rows.length) tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-slate-400">Belum ada log.</td></tr>';
    }

    var bt = document.getElementById('btn-test');
    if (bt) bt.addEventListener('click', testConn);
    var bAdd = document.getElementById('btn-tambah');
    if (bAdd) bAdd.addEventListener('click', function () {
        window.Absensi.toast('Penambahan multi-perangkat tahap berikutnya. Saat ini 1 terminal via Pengaturan.', 'warning');
    });
    var devRows = document.getElementById('rows-dev');
    if (devRows) devRows.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        if (b.dataset.act === 'view') testConn();
        else if (b.dataset.act === 'edit') { window.Absensi.toast('Ubah IP / interval pada kartu di atas lalu Simpan.', 'success'); }
        else window.Absensi.toast('Perangkat utama tidak dapat dihapus.', 'error');
    });
    var bs = document.getElementById('btn-save');
    if (bs) bs.addEventListener('click', async function () {
        var res = await fetch('/api/settings', {
            method: 'PUT',
            headers: window.Absensi.headers(true),
            body: JSON.stringify({ settings: { 'hik.ip': val('s-hik-ip'), 'hik.sync_interval': val('s-interval'), 'hik.auto_sync': autoSync ? '1' : '0' } }),
        });
        var json = await res.json().catch(function () { return {}; });
        window.Absensi.toast(json.success ? 'Pengaturan perangkat disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        loadSettings();
    });
    var antrean = [];
    var sedangSinkron = false;

    function renderAntrean() {
        var el = document.getElementById('sinkron-count');
        if (el) el.textContent = antrean.length ? antrean.length + ' peserta' : 'tidak ada antrean';
        var tbody = document.getElementById('rows-sinkron');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!antrean.length) {
            var kosong = document.createElement('tr');
            kosong.innerHTML = '<td class="py-4 text-center text-slate-400">Semua wajah di terminal sudah sesuai database.</td>';
            tbody.appendChild(kosong);
            return;
        }
        antrean.forEach(function (r, i) {
            var tr = document.createElement('tr');
            var src = String(r.foto_profil || '').replace(/^public\//, '');
            var foto = src
                ? '<img src="/storage/' + window.Dash.esc(src) + '" class="h-10 w-10 rounded-md object-cover" loading="lazy" onerror="this.style.display=\'none\'">'
                : '<span class="text-slate-400">-</span>';
            tr.innerHTML = '<td class="py-2 pr-3">' + (i + 1) + '</td>'
                + '<td class="py-2 pr-3">' + foto + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + window.Dash.esc(r.nama_lengkap || '-') + '</td>'
                + '<td class="py-2 pr-3 font-mono text-xs">' + window.Dash.esc(r.employee_no || '-') + '</td>'
                + '<td class="py-2 pr-3 text-xs text-slate-600">' + window.Dash.esc(r.alasan || '-') + '</td>'
                + '<td class="py-2"><button data-sinkron="' + r.id + '" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Kirim ulang</button></td>';
            tbody.appendChild(tr);
        });
    }

    async function loadAntrean() {
        var el = document.getElementById('sinkron-count');
        if (el) el.textContent = 'memeriksa...';
        try {
            var json = await window.Dash.get('/api/admin/sinkron-terminal');
            antrean = (json.success && json.data) || [];
        } catch (e) {
            antrean = [];
        }
        renderAntrean();
    }

    async function kirimUlang(id, tombol) {
        if (tombol) { tombol.textContent = 'Mengirim...'; tombol.disabled = true; }
        var berhasil = false;
        try {
            var res = await fetch('/api/admin/peserta/' + id + '/enroll', { method: 'POST', headers: window.Absensi.headers(true) });
            var json = await res.json().catch(function () { return {}; });
            berhasil = !!json.success;
            if (tombol) tombol.textContent = berhasil ? 'Terkirim' : 'Gagal';
            if (!berhasil) window.Absensi.toast(window.Absensi.errorMessage(json, 'Terminal menolak pengiriman'), 'error');
        } catch (e) {
            if (tombol) tombol.textContent = 'Gagal';
        }
        if (tombol) tombol.disabled = false;
        return berhasil;
    }

    var btnSemua = document.getElementById('btn-sinkron-all');
    if (btnSemua) btnSemua.addEventListener('click', async function () {
        if (sedangSinkron) return;
        if (!antrean.length) { window.Absensi.toast('Tidak ada yang perlu disinkronkan.', 'success'); return; }
        if (!confirm('Kirim ' + antrean.length + ' peserta ke terminal? Wajah lama akan diganti.')) return;
        sedangSinkron = true;
        btnSemua.disabled = true;
        var data = antrean.slice();
        var ok = 0, gagal = 0;
        for (var i = 0; i < data.length; i++) {
            btnSemua.textContent = 'Mengirim ' + (i + 1) + '/' + data.length + '...';
            if (await kirimUlang(data[i].id, null)) ok++; else gagal++;
        }
        btnSemua.disabled = false;
        btnSemua.textContent = 'Sinkronkan Semua';
        window.Absensi.toast(ok + ' terkirim, ' + gagal + ' gagal. Pastikan terminal menyala untuk yang gagal.', gagal ? 'warning' : 'success');
        sedangSinkron = false;
        loadAntrean();
        loadLog();
    });

    var tbSinkron = document.getElementById('rows-sinkron');
    if (tbSinkron) tbSinkron.addEventListener('click', async function (e) {
        var b = e.target.closest('button[data-sinkron]');
        if (!b || sedangSinkron) return;
        sedangSinkron = true;
        await kirimUlang(b.dataset.sinkron, b);
        sedangSinkron = false;
        loadAntrean();
    });

    loadSettings();
    loadLog();
    loadAntrean();
    setInterval(async function () {
        var cam = await window.Dash.get('/api/settings/camera-status');
        var s = {};
        try {
            var j = await window.Dash.get('/api/settings');
            if (j.success) s = j.data || {};
        } catch (e) { }
        var r = paintCam(cam);
        renderDeviceTable(s, r.ok);
    }, 15000);
})();
