(function () {
    var form = document.getElementById('tamu-daftar-form');
    var errBox = document.getElementById('daftar-error');
    var okBox = document.getElementById('daftar-success');
    var video = document.getElementById('ktp-video');
    var canvas = document.getElementById('ktp-canvas');
    var preview = document.getElementById('ktp-preview');
    var msg = document.getElementById('ktp-msg');
    var conf = document.getElementById('ktp-conf');
    var result = document.getElementById('ktp-result');
    var fileInput = document.getElementById('ktp-file');
    var autoBox = document.getElementById('ktp-auto');
    var stream = null, busy = false, locked = false, firstDone = false, lastHash = 0, stable = 0, timer = null, cooldown = 0;

    function say(t) { if (msg) msg.textContent = t; }
    function setVal(id, v) { if (v === null || v === undefined || v === '') return; var el = document.getElementById(id); if (el) el.value = v; }
    function clearKtp() {
        ['nik', 'nama', 'alamat'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) { el.classList.remove('border-red-400', 'bg-red-50'); }
        });
        if (conf) { conf.textContent = ''; conf.classList.add('hidden'); }
        if (result) { result.innerHTML = ''; result.classList.add('hidden'); }
    }
    function markMissing(missing) {
        var map = { nik: 'nik', nama_lengkap: 'nama', nama: 'nama', alamat: 'alamat' };
        ['nik', 'nama', 'alamat'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) { el.classList.remove('border-red-400', 'bg-red-50'); }
        });
        (missing || []).forEach(function (k, i) {
            var id = map[k] || null;
            if (!id) return;
            var el = document.getElementById(id);
            if (el) {
                el.classList.add('border-red-400', 'bg-red-50');
                el.placeholder = 'tidak terbaca — isi manual';
                if (i === 0) { try { el.focus(); } catch (_) {} }
            }
        });
    }
    function showResult(d) {
        if (!result) return;
        var rows = [['NIK', d.nik], ['Nama', d.nama_lengkap || d.nama], ['Alamat', d.alamat]];
        var html = '<p class="mb-1 font-semibold text-emerald-700">Hasil scan KTP:</p><dl class="grid grid-cols-2 gap-x-2 gap-y-0.5">';
        rows.forEach(function (r) {
            html += '<dt class="text-slate-500">' + r[0] + '</dt><dd class="font-medium">' + (r[1] ? String(r[1]).replace(/&/g, '&amp;').replace(/</g, '&lt;') : '<span class="text-red-500">isi manual</span>') + '</dd>';
        });
        result.innerHTML = html + '</dl>';
        result.classList.remove('hidden');
    }
    async function sendKtp(blob, name, isAuto) {
        if (busy) return;
        busy = true;
        var fd = new FormData();
        fd.append('foto', blob, name || 'ktp.jpg');
        say(isAuto ? 'Auto-scan: membaca KTP...' : 'Membaca KTP...');
        try {
            var res = await fetch('/api/tamu/ocr-ktp', { method: 'POST', headers: { Accept: 'application/json' }, body: fd });
            var json = await res.json();
            if (!json.success) {
                var hint = (json.error && json.error.message) || 'tidak terbaca.';
                say((isAuto ? 'Auto-scan gagal: ' : '') + hint + ' Paskan KTP dalam kotak — atau isi manual.');
                busy = false;
                return false;
            }
            var d = json.data || {};
            setVal('nik', d.nik);
            setVal('nama', d.nama_lengkap || d.nama);
            setVal('alamat', d.alamat);
            var miss = d.missing || [];
            markMissing(miss);
            if (conf && d.fields) {
                var parts = [];
                if (d.fields.nik && d.fields.nik.value) parts.push('NIK ' + Math.round((d.fields.nik.confidence || 0) * 100) + '%');
                if ((d.fields.nama_lengkap && d.fields.nama_lengkap.value)) parts.push('Nama ' + Math.round((d.fields.nama_lengkap.confidence || 0) * 100) + '%');
                if (parts.length) { conf.textContent = 'Tingkat baca: ' + parts.join(' · '); conf.classList.remove('hidden'); }
            }
            showResult(d);
            stopCam();
            locked = true;
            if (autoBox) autoBox.checked = false;
            cooldown = Date.now() + 999999999;
            say('KTP terbaca.' + (miss.length ? ' Kurang: ' + miss.join(', ') + ' — isi manual (kotak merah).' : ' Semua terbaca.') + ' Kamera mati — klik Ulangi untuk scan ulang.');
            busy = false;
            return true;
        } catch (e) {
            say('Server OCR tidak tersambung — isi manual saja.');
            busy = false;
            return false;
        }
    }
    function roiBlob(cb) {
        var guide = document.getElementById('ktp-guide-box');
        if (!stream || !video.videoWidth || !guide) return;
        var vw = video.videoWidth, vh = video.videoHeight;
        var rv = video.getBoundingClientRect(), rg = guide.getBoundingClientRect();
        var scale = Math.min(rv.width / vw, rv.height / vh);
        var dw = vw * scale, dh = vh * scale;
        var ox = rv.left + (rv.width - dw) / 2, oy = rv.top + (rv.height - dh) / 2;
        var x = Math.max(0, Math.round((rg.left - ox) / scale));
        var y = Math.max(0, Math.round((rg.top - oy) / scale));
        var w = Math.min(vw - x, Math.round(rg.width / scale));
        var h = Math.min(vh - y, Math.round(rg.height / scale));
        if (w < 50 || h < 50) { say('Box di luar gambar. Paskan KTP dalam sudut.'); return; }
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(video, x, y, w, h, 0, 0, w, h);
        canvas.toBlob(cb, 'image/jpeg', 0.92);
    }
    function frameHash() {
        try {
            var c = document.createElement('canvas'); c.width = 32; c.height = 32;
            var x = c.getContext('2d'); x.drawImage(video, 0, 0, 32, 32);
            var d = x.getImageData(0, 0, 32, 32).data, s = 0;
            for (var i = 0; i < d.length; i += 16) s += d[i];
            return s;
        } catch (e) { return 0; }
    }
    function autoCapture() {
        roiBlob(function (b) {
            if (!b) { say('Gagal ambil gambar.'); return; }
            preview.src = URL.createObjectURL(b);
            preview.classList.remove('hidden');
            sendKtp(b, 'ktp-auto.jpg', true);
        });
    }
    function tick() {
        if (!autoBox || !autoBox.checked) return;
        if (locked || !stream || !video.videoWidth || busy || Date.now() < cooldown) return;
        if (!firstDone) { firstDone = true; say('Scan pertama otomatis...'); autoCapture(); return; }
        var h2 = frameHash();
        if (Math.abs(h2 - lastHash) < 600) stable++; else stable = 0;
        lastHash = h2;
        if (stable < 2) { say('Arahkan & tahan KTP dalam kotak...'); return; }
        stable = 0;
        autoCapture();
    }
    function stopCam() {
        if (timer) { clearInterval(timer); timer = null; }
        try { if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); } catch (_) {}
        if (video) video.srcObject = null;
        stream = null;
    }
    async function startCam() {
        try {
            if (stream && stream.active) return;
            if (!window.isSecureContext) { say('Buka via http://localhost (jangan file://).'); return; }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { say('Browser tidak mendukung kamera.'); return; }
            try { stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false }); }
            catch (e) { stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false }); }
            video.muted = true; video.srcObject = stream;
            try { await video.play(); } catch (_) {}
            say('Kamera aktif. Paskan KTP dalam kotak — otomatis terbaca tiap 2 detik.');
            locked = false; firstDone = false; stable = 0; cooldown = 0;
            if (autoBox) autoBox.checked = true;
            if (!timer) timer = setInterval(tick, 2000);
        } catch (e) { say('Gagal akses kamera: ' + (e.name || '') + '. Cek izin kamera.'); }
    }
    var bStart = document.getElementById('ktp-start');
    if (bStart) bStart.addEventListener('click', startCam);
    var bCap = document.getElementById('ktp-capture');
    if (bCap) bCap.addEventListener('click', function () {
        if (!stream) { say('Nyalakan kamera dulu.'); return; }
        roiBlob(function (b) {
            if (!b) { say('Gagal ambil gambar.'); return; }
            preview.src = URL.createObjectURL(b);
            preview.classList.remove('hidden');
            sendKtp(b, 'ktp-webcam.jpg', false);
        });
    });
    var bRe = document.getElementById('ktp-retake');
    if (bRe) bRe.addEventListener('click', function () {
        locked = false; firstDone = false; stable = 0; cooldown = 0;
        clearKtp();
        if (fileInput) fileInput.value = '';
        if (preview) { preview.src = ''; preview.classList.add('hidden'); }
        if (autoBox) autoBox.checked = true;
        startCam();
        say('Ulangi: arahkan KTP lalu Scan, atau upload file.');
    });
    var bUp = document.getElementById('ktp-upload-btn');
    if (bUp && fileInput) bUp.addEventListener('click', function () { fileInput.click(); });
    if (fileInput) fileInput.addEventListener('change', function () {
        var f = fileInput.files[0];
        if (!f) return;
        if (!/^image\/(jpeg|png)$/.test(f.type || '')) { say('File KTP harus JPG/PNG.'); fileInput.value = ''; return; }
        if (f.size > 8 * 1024 * 1024) { say('File KTP maksimal 8MB.'); fileInput.value = ''; return; }
        if (timer) { clearInterval(timer); timer = null; }
        if (autoBox) autoBox.checked = false;
        preview.src = URL.createObjectURL(f);
        preview.classList.remove('hidden');
        say('File dipilih, membaca otomatis...');
        sendKtp(f, f.name, false);
    });

    if (!form) return;

    var wVideo = document.getElementById('wajah-video');
    var wCanvas = document.getElementById('wajah-canvas');
    var wMsg = document.getElementById('wajah-msg');
    var wStream = null;
    var wBlobs = { depan: null, kiri: null, kanan: null };

    function wSay(t) { if (wMsg) wMsg.textContent = t; }
    function wPreview(slot, blob) {
        var img = document.getElementById('wajah-prev-' + slot);
        if (img && blob) { img.src = URL.createObjectURL(blob); img.classList.remove('hidden'); }
    }
    async function wStart() {
        try {
            if (wStream && wStream.active) return;
            if (!window.isSecureContext) { wSay('Buka via http://localhost (jangan file://).'); return; }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { wSay('Browser tidak mendukung kamera.'); return; }
            try { wStream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 640 } }, audio: false }); }
            catch (e) { wStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false }); }
            wVideo.muted = true; wVideo.srcObject = wStream;
            try { await wVideo.play(); } catch (_) {}
            wSay('Kamera wajah aktif. Ambil Depan (wajib), lalu Kiri + Kanan.');
        } catch (e) { wSay('Gagal akses kamera: ' + (e.name || '')); }
    }
    function wSnap(slot) {
        if (!wStream) { wStart(); wSay('Menyalakan kamera dulu.'); return; }
        if (!wVideo.videoWidth) { wSay('Tunggu gambar muncul.'); return; }
        wCanvas.width = wVideo.videoWidth; wCanvas.height = wVideo.videoHeight;
        wCanvas.getContext('2d').drawImage(wVideo, 0, 0, wCanvas.width, wCanvas.height);
        wCanvas.toBlob(function (b) {
            if (!b) { wSay('Gagal ambil foto.'); return; }
            wBlobs[slot] = b;
            wPreview(slot, b);
            wSay('Foto ' + slot + ' diambil.' + (wBlobs.depan ? '' : ' Depan masih wajib.'));
        }, 'image/jpeg', 0.9);
    }
    function wBindUpload(inputId, slot) {
        var inp = document.getElementById(inputId);
        if (!inp) return;
        inp.addEventListener('change', function () {
            var f = inp.files[0];
            if (!f) return;
            if (!/^image\/(jpeg|png)$/.test(f.type || '')) { wSay('Foto harus JPG/PNG.'); inp.value = ''; return; }
            if (f.size > 2 * 1024 * 1024) { wSay('Foto maksimal 2MB.'); inp.value = ''; return; }
            wBlobs[slot] = f;
            wPreview(slot, f);
        });
    }
    var bWStart = document.getElementById('wajah-start');
    if (bWStart) bWStart.addEventListener('click', wStart);
    var bWDepan = document.getElementById('wajah-depan');
    if (bWDepan) bWDepan.addEventListener('click', function () { wSnap('depan'); });
    var bWKiri = document.getElementById('wajah-kiri');
    if (bWKiri) bWKiri.addEventListener('click', function () { wSnap('kiri'); });
    var bWKanan = document.getElementById('wajah-kanan');
    if (bWKanan) bWKanan.addEventListener('click', function () { wSnap('kanan'); });
    var bWUlangi = document.getElementById('wajah-ulangi');
    if (bWUlangi) bWUlangi.addEventListener('click', function () {
        wBlobs = { depan: null, kiri: null, kanan: null };
        ['wajah-file-depan', 'wajah-file-kiri', 'wajah-file-kanan'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.value = '';
        });
        ['wajah-prev-depan', 'wajah-prev-kiri', 'wajah-prev-kanan'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) { el.src = ''; el.classList.add('hidden'); }
        });
        wSay('Ulangi ambil foto.');
    });
    wBindUpload('wajah-file-depan', 'depan');
    wBindUpload('wajah-file-kiri', 'kiri');
    wBindUpload('wajah-file-kanan', 'kanan');

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        errBox.classList.add('hidden');
        okBox.classList.add('hidden');
        try {
            var fd = new FormData(form);
            [['depan', 'foto_wajah_depan', 'wajah-file-depan'], ['kiri', 'foto_wajah_kiri', 'wajah-file-kiri'], ['kanan', 'foto_wajah_kanan', 'wajah-file-kanan']].forEach(function (t) {
                if (wBlobs[t[0]]) {
                    fd.append(t[1], wBlobs[t[0]], t[0] + '.jpg');
                } else {
                    var inp = document.getElementById(t[2]);
                    if (inp && inp.files[0]) fd.append(t[1], inp.files[0]);
                }
            });
            if (!fd.get('foto_wajah_depan')) {
                errBox.textContent = 'Foto depan wajib diambil/diunggah (dipakai untuk profil + absensi).';
                errBox.classList.remove('hidden');
                return;
            }
            var res = await fetch('/api/tamu/kunjungan-publik', { method: 'POST', headers: { Accept: 'application/json' }, body: fd });
            var json = await res.json();
            if (!res.ok || !json.success) {
                errBox.textContent = (json.error && json.error.message) || json.message || 'Kunjungan gagal dicatat.';
                errBox.classList.remove('hidden');
                return;
            }
            okBox.textContent = 'Kunjungan berhasil dicatat. Silakan lapor ke resepsionis.';
            okBox.classList.remove('hidden');
            form.reset();
        } catch (err) {
            errBox.textContent = 'Tidak dapat menghubungi server.';
            errBox.classList.remove('hidden');
        }
    });
})();
