(function () {
    var user = window.Absensi.guard(['peserta']);
    if (!user) return;

    var video = document.getElementById('cam');
    var canvas = document.getElementById('overlay');
    var msg = document.getElementById('cam-msg');
    var stream = null;
    var presensiId = null;
    var tipe = 'masuk';

    function set(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    function tick() {
        var now = new Date();
        set('clock', now.toLocaleTimeString('id-ID', { hour12: false }));
        set('date-line', now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
    }
    tick();
    setInterval(tick, 1000);

    async function detectTipe() {
        try {
            var res = await fetch('/api/presensi/today', { headers: window.Absensi.headers() });
            var json = await res.json();
            if (json.success && json.data && json.data.length) {
                var open = json.data.filter(function (r) { return !r.waktu_out; });
                if (open.length) {
                    tipe = 'keluar';
                    presensiId = open[open.length - 1].id;
                }
            }
            set('d-type', tipe === 'masuk' ? 'Check-In' : 'Check-Out');
            document.getElementById('btn-capture').textContent = tipe === 'masuk' ? 'Ambil & Kirim Presensi Masuk' : 'Ambil & Kirim Presensi Pulang';
        } catch (e) {}
    }

    async function startCam() {
        try {
            if (!window.isSecureContext && window.location.hostname !== 'localhost') {
                msg.textContent = 'Kamera diblokir: buka via HTTPS atau localhost.';
                return;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                msg.textContent = 'Browser tidak mendukung kamera. Pakai Chrome/Edge terbaru.';
                return;
            }
            if (stream && stream.active) return;
            stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
            video.srcObject = stream;
            await video.play();
            var w = video.videoWidth || 1280;
            var h = video.videoHeight || 720;
            set('cam-res', 'Resolusi: ' + w + 'x' + h);
            msg.textContent = 'Kamera aktif. Posisikan wajah dalam kotak hijau.';
            drawOverlay();
            measureFps();
        } catch (e) {
            if (e && e.name === 'NotAllowedError') msg.textContent = 'Izin kamera DITOLAK. Klik ikon kamera di address bar > Allow.';
            else if (e && e.name === 'NotFoundError') msg.textContent = 'Tidak ada kamera terdeteksi.';
            else msg.textContent = 'Gagal akses kamera: ' + (e && e.message ? e.message : e);
        }
    }

    function drawOverlay() {
        var ctx = canvas.getContext('2d');
        function frame() {
            if (!stream || !stream.active) return;
            canvas.width = video.clientWidth;
            canvas.height = video.clientHeight;
            ctx.strokeStyle = '#10B981';
            ctx.lineWidth = 4;
            var bw = canvas.width * 0.32;
            var bh = canvas.height * 0.6;
            var bx = (canvas.width - bw) / 2;
            var by = (canvas.height - bh) / 2;
            ctx.strokeRect(bx, by, bw, bh);
            requestAnimationFrame(frame);
        }
        frame();
    }

    function measureFps() {
        var last = performance.now();
        var frames = 0;
        function loop() {
            if (!stream || !stream.active) return;
            frames++;
            var now = performance.now();
            if (now - last >= 1000) {
                set('cam-fps', 'FPS: ' + frames);
                frames = 0;
                last = now;
            }
            requestAnimationFrame(loop);
        }
        loop();
    }

    function captureBlob() {
        return new Promise(function (resolve) {
            var c = document.createElement('canvas');
            c.width = video.videoWidth || 640;
            c.height = video.videoHeight || 480;
            c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
            c.toBlob(function (b) { resolve(b); }, 'image/jpeg', 0.9);
        });
    }

    function showProcessing(on) {
        document.getElementById('proc-wrap').classList.toggle('hidden', !on);
    }

    function showSuccess(data, accText) {
        document.getElementById('result-fail').classList.add('hidden');
        var box = document.getElementById('result-success');
        box.classList.remove('hidden');
        var p = data.presensi || {};
        var serverTime = p.waktu_in || p.waktu_out || new Date().toISOString();
        var d = new Date(serverTime);
        set('r-acc', accText);
        set('r-name', (data.peserta && data.peserta.nama_lengkap) || user.username);
        set('r-day', d.toLocaleDateString('id-ID', { weekday: 'long' }));
        set('r-time', d.toLocaleString('id-ID'));
        set('r-type', tipe === 'masuk' ? 'Check-In' : 'Check-Out');
        box.scrollIntoView({ behavior: 'smooth' });
    }

    function showFail(message) {
        document.getElementById('result-success').classList.add('hidden');
        var box = document.getElementById('result-fail');
        box.classList.remove('hidden');
        if (message) set('f-msg', message);
        box.scrollIntoView({ behavior: 'smooth' });
    }

    document.getElementById('btn-start-cam').addEventListener('click', startCam);

    document.getElementById('btn-retry').addEventListener('click', function () {
        document.getElementById('result-fail').classList.add('hidden');
        document.getElementById('result-success').classList.add('hidden');
        startCam();
    });

    document.getElementById('btn-capture').addEventListener('click', async function () {
        if (!stream || !stream.active) {
            await startCam();
            if (!stream || !stream.active) return;
        }
        var blob = await captureBlob();
        if (!blob) {
            showFail('Gagal mengambil foto dari kamera.');
            return;
        }
        showProcessing(true);
        try {
            var fd = new FormData();
            if (tipe === 'keluar' && presensiId) fd.append('presensi_id', presensiId);
            fd.append('foto', blob, 'presensi.jpg');
            var url = tipe === 'masuk' ? '/api/presensi/masuk' : '/api/presensi/keluar';
            var res = await fetch(url, { method: 'POST', headers: window.Absensi.headers(), body: fd });
            var json = await res.json();
            showProcessing(false);
            if (!res.ok || !json.success) {
                if (res.status === 404) {
                    showFail('Wajah tidak dikenali. Perbaiki pencahayaan dan posisikan wajah dalam kotak hijau, atau hubungi admin.');
                } else {
                    showFail(window.Absensi.errorMessage(json, 'Presensi gagal. Silakan coba lagi.'));
                }
                return;
            }
            var acc = '-';
            if (json.data && json.data.face_match && typeof json.data.face_match.distance === 'number') {
                acc = ((1 - json.data.face_match.distance) * 100).toFixed(1) + '%';
                set('d-face-id', (json.data.face_match.face_id || '-').toString().slice(0, 8));
                set('d-acc', acc);
            }
            showSuccess(json.data, acc);
            window.Absensi.toast('Presensi Anda Berhasil Disimpan Sistem!', 'success');
            detectTipe();
        } catch (e) {
            showProcessing(false);
            showFail('Tidak dapat menghubungi server. Periksa koneksi Anda.');
        }
    });

    detectTipe();
    startCam();
})();
