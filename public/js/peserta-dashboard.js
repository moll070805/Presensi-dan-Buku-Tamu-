(function () {
    var user = window.Absensi.guard(['peserta']);
    if (!user) return;

    function teks(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = (val === null || val === undefined || val === '') ? '-' : String(val);
    }

    function tampil(id, shown) {
        var el = document.getElementById(id);
        if (el) el.classList.toggle('hidden', !shown);
    }

    function tanggalPanjang(v) {
        if (!v) return '';
        var d = new Date(v);
        return isNaN(d) ? '' : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
    }

    // Kunci "YYYY-MM-DD" menurut waktu lokal (WIB), sama seperti zona waktu aplikasi.
    function kunciHari(v) {
        if (!v) return '';
        var d = new Date(v);
        if (isNaN(d)) return '';
        var bulan = String(d.getMonth() + 1);
        var hari = String(d.getDate());
        if (bulan.length < 2) bulan = '0' + bulan;
        if (hari.length < 2) hari = '0' + hari;
        return d.getFullYear() + '-' + bulan + '-' + hari;
    }

    // Baris pengajuan dan alpa otomatis dibuat dengan waktu_in tepat 00.00 (bukan jam datang),
    // jadi hanya baris berjam nyata yang boleh dihitung sebagai kehadiran.
    function jamNyata(v) {
        if (!v) return false;
        var d = new Date(v);
        if (isNaN(d)) return false;
        return !(d.getHours() === 0 && d.getMinutes() === 0);
    }

    // Satu baris = satu kategori, urutan: izin/sakit, kehadiran nyata (tepat/terlambat), alpa.
    function kategori(r) {
        var D = window.Dash;
        var s = String(r.status || '').toLowerCase();
        if (s === 'izin' || D.isIzin(r)) return 'izin';
        if (s === 'sakit' || D.isSakit(r)) return 'sakit';
        if ((s === 'masuk' || s === 'keluar' || s === 'hadir' || s === 'terlambat') && jamNyata(r.waktu_in)) {
            return D.isTerlambat(r) ? 'terlambat' : 'hadir';
        }
        if (s === 'alpa' || D.isAlpa(r)) return 'alpa';
        return 'lain';
    }

    var labelKategori = {
        hadir: 'Hadir',
        terlambat: 'Terlambat',
        izin: 'Izin',
        sakit: 'Sakit',
        alpa: 'Alpa',
        lain: 'Belum jelas',
    };

    var warnaKategori = {
        hadir: 'bg-emerald-500',
        terlambat: 'bg-amber-500',
        izin: 'bg-sky-500',
        sakit: 'bg-sky-500',
        alpa: 'bg-red-500',
        lain: 'bg-slate-300',
    };

    function bagianTerakhir(c) {
        var bagian = String(c || '').split('|');
        return String(bagian[bagian.length - 1] || '').trim();
    }

    // Izin/sakit/alpa disimpan lewat pengajuan: alasannya ada di catatan_masuk, sedangkan
    // catatan_keluar berisi teks otomatis sistem ("Check-out otomatis (sistem)").
    function keteranganBaris(r, k) {
        var alasan = bagianTerakhir(r.catatan_masuk) || bagianTerakhir(r.catatan);
        if (k === 'izin' || k === 'sakit' || k === 'alpa') return alasan;
        return String(r.catatan_keluar || '').trim() || alasan;
    }

    function pasangFoto(url, nama) {
        var img = document.getElementById('p-photo');
        var awal = document.getElementById('p-photo-awal');
        if (awal) awal.textContent = (nama || '?').charAt(0).toUpperCase();
        if (!img) return;
        if (url) {
            img.onerror = function () {
                img.classList.add('hidden');
                if (awal) awal.classList.remove('hidden');
            };
            img.onload = function () { if (awal) awal.classList.add('hidden'); };
            img.src = url;
            img.classList.remove('hidden');
            if (awal) awal.classList.add('hidden');
        } else {
            img.removeAttribute('src');
            img.classList.add('hidden');
            if (awal) awal.classList.remove('hidden');
        }
    }

    async function loadProfile() {
        try {
            var res = await fetch('/api/peserta/profile', { headers: window.Absensi.headers(), cache: 'no-store' });
            var json = await res.json();
            if (!json.success) throw new Error(json.error?.message || 'Gagal memuat profil');
            var p = json.data;
            var nama = p.nama_lengkap || user.username;
            teks('p-name', nama);
            teks('topbar-username', nama);
            teks('p-nim', p.nim);
            teks('p-jurusan', p.jurusan);
            teks('p-universitas', p.universitas);
            teks('p-status', p.status);
            teks('p-periode', (p.tanggal_mulai || p.tanggal_selesai)
                ? tanggalPanjang(p.tanggal_mulai) + ' - ' + tanggalPanjang(p.tanggal_selesai) : null);
            teks('i-pemb-lembaga', p.pembimbing_lembaga);
            teks('i-pemb-dinas', p.pembimbing_dinas && p.pembimbing_dinas.nama);
            teks('i-bidang', p.bidang || p.divisi);
            if (p.tanggal_selesai) {
                var sisa = Math.ceil((new Date(p.tanggal_selesai) - new Date()) / 86400000);
                teks('s-sisa', sisa > 0 ? sisa + ' hari' : 'Masa magang selesai');
            }
            pasangFoto(window.Absensi.fotoUrl(p.foto_profil || user.foto_profil || user.foto), nama);
        } catch (e) {
            console.error('[peserta-dashboard] loadProfile error:', e);
            teks('p-name', 'Error: ' + e.message);
        }
    }

    async function loadToday() {
        teks('today-date', new Date().toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }));
        try {
            var res = await fetch('/api/presensi/today', { headers: window.Absensi.headers(), cache: 'no-store' });
            var json = await res.json();
            var rows = (json.success && json.data) || [];
            if (!rows.length) return;
            var r = rows[rows.length - 1];
            var k = kategori(r);
            tampil('today-kosong', false);
            tampil('today-isi', true);
            var jamMasuk = jamNyata(r.waktu_in);
            teks('t-masuk', jamMasuk ? window.Dash.fmtTime(r.waktu_in) : '-');
            teks('t-keluar', r.waktu_out ? window.Dash.fmtTime(r.waktu_out)
                : (k === 'hadir' || k === 'terlambat' ? 'Belum absen keluar' : '-'));
            teks('t-durasi', jamMasuk && r.waktu_out ? window.Dash.durasi(r.waktu_in, r.waktu_out) : '-');
            var ket = labelKategori[k];
            if (k === 'terlambat' && r.terlambat_menit) ket += ' ' + r.terlambat_menit + ' menit';
            if ((k === 'hadir' || k === 'terlambat') && !r.waktu_out) ket += ' - masih berlangsung';
            teks('t-status', ket);
            var catatan = keteranganBaris(r, k);
            if (catatan) {
                tampil('t-catatan', true);
                teks('t-catatan', 'Keterangan: ' + catatan);
            }
        } catch (e) {
            tampil('today-kosong', true);
            teks('today-kosong', 'Data presensi hari ini tidak dapat dimuat.');
        }
    }

    function renderStrip(rows) {
        var perHari = {};
        rows.forEach(function (r) {
            var k = kategori(r);
            if (k === 'lain') return;
            var hari = kunciHari(r.waktu_in);
            if (!hari) return;
            var prioritas = { hadir: 4, terlambat: 3, sakit: 2, izin: 2, alpa: 1 };
            if (!perHari[hari] || (prioritas[k] || 0) >= (prioritas[perHari[hari]] || 0)) perHari[hari] = k;
        });
        var kotak = document.getElementById('strip');
        if (!kotak) return;
        kotak.innerHTML = '';
        var tercatat = 0;
        for (var i = 13; i >= 0; i--) {
            var d = new Date();
            d.setDate(d.getDate() - i);
            var key = kunciHari(d);
            var akhir = d.getDay() === 0 || d.getDay() === 6;
            var k = perHari[key];
            if (k) tercatat++;
            var judul = d.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'short' })
                + ': ' + (k ? labelKategori[k] : (akhir ? 'Akhir pekan, tanpa catatan' : 'Tanpa catatan'));
            var el = document.createElement('span');
            el.className = 'h-6 w-6 rounded-md ' + (k ? warnaKategori[k] : 'bg-slate-200');
            el.title = judul;
            kotak.appendChild(el);
        }
        teks('strip-ket', tercatat + ' hari tercatat dari 14 hari terakhir');
    }

    function renderStat(rows) {
        var jumlah = { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 };
        var totalMenit = 0;
        rows.forEach(function (r) {
            var k = kategori(r);
            if (k === 'lain') return;
            jumlah[k] = (jumlah[k] || 0) + 1;
            if (k === 'terlambat') totalMenit += Number(r.terlambat_menit || 0);
        });
        var tercatat = jumlah.hadir + jumlah.terlambat + jumlah.izin + jumlah.sakit + jumlah.alpa;
        teks('s-hadir', jumlah.hadir);
        teks('s-hadir-ket', 'tepat waktu');
        teks('s-terlambat', jumlah.terlambat);
        teks('s-terlambat-ket', jumlah.terlambat
            ? 'rata-rata ' + Math.round(totalMenit / jumlah.terlambat) + ' menit' : 'tidak ada keterlambatan');
        teks('s-izin', jumlah.izin + jumlah.sakit);
        teks('s-izin-ket', jumlah.izin + ' izin - ' + jumlah.sakit + ' sakit');
        teks('s-alpa', jumlah.alpa);
        teks('s-alpa-ket', jumlah.alpa ? 'tanpa keterangan' : 'tidak ada alpa');
        teks('s-total', 'Dihitung dari ' + rows.length + ' baris riwayat presensi Anda (' + tercatat + ' hari hasil kategori).');
    }

    function renderRecent(rows) {
        var tbody = document.getElementById('recent-rows');
        if (!tbody) return;
        tbody.innerHTML = '';
        var enam = rows.slice(0, 6);
        enam.forEach(function (r) {
            var k = kategori(r);
            var nyata = jamNyata(r.waktu_in);
            var tr = document.createElement('tr');
            tr.className = 'border-b border-slate-100';
            tr.innerHTML = '<td class="py-2 pr-4">' + window.Dash.esc(window.Dash.fmtDate(r.waktu_in)) + '</td>'
                + '<td class="py-2 pr-4">' + (nyata ? window.Dash.esc(window.Dash.fmtTime(r.waktu_in)) : '-') + '</td>'
                + '<td class="py-2 pr-4">' + (nyata && r.waktu_out ? window.Dash.esc(window.Dash.fmtTime(r.waktu_out)) : '-') + '</td>'
                + '<td class="py-2 pr-4">' + (nyata && r.waktu_out ? window.Dash.esc(window.Dash.durasi(r.waktu_in, r.waktu_out)) : '-') + '</td>'
                + '<td class="py-2 pr-4"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold '
                + window.Dash.badge(k === 'hadir' ? 'masuk' : k) + '">' + window.Dash.esc(labelKategori[k]) + '</span></td>'
                + '<td class="py-2 text-slate-500">' + window.Dash.esc(keteranganBaris(r, k) || '-') + '</td>';
            tbody.appendChild(tr);
        });
        tampil('recent-empty', enam.length === 0);
    }

    async function loadRiwayat() {
        try {
            var res = await fetch('/api/presensi/riwayat?limit=500&page=1', { headers: window.Absensi.headers(), cache: 'no-store' });
            var json = await res.json();
            var rows = (json.success && json.data) || [];
            renderStat(rows);
            renderStrip(rows);
            renderRecent(rows);
        } catch (e) {
            teks('s-hadir-ket', 'Gagal memuat data.');
        }
    }

    loadProfile();
    loadToday();
    loadRiwayat();
})();
