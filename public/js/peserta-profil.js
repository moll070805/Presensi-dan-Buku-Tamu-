(function () {
    var user = window.Absensi.guard(['peserta']);
    if (!user) return;

    function set(id, val) {
        var el = document.getElementById(id);
        if (el) el.value = val || '';
    }

    // Elemen read-only di halaman ini berupa <p>, jadi isinya teks, bukan value.
    function isi(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = (val === null || val === undefined || val === '') ? '-' : String(val);
    }

    function badge(id, teks, cls) {
        var el = document.getElementById(id);
        if (el) {
            el.textContent = teks;
            el.className = 'rounded-full px-3 py-1 text-xs font-semibold ' + cls;
        }
    }

    // Kolom tanggal dikirim API dalam bentuk UTC ("2008-12-30T17:00:00.000000Z") padahal di
    // basis data tersimpan 2008-12-31 pukul 00.00 WIB. Ambil bagian tanggal versi waktu lokal;
    // mengambil prefiks string akan menggeser tanggal mundur sehari dan nilai bergeser itu ikut
    // tersimpan kembali saat pengguna menekan Simpan.
    function tanggalLocal(v) {
        if (!v) return '';
        var d = new Date(v);
        if (isNaN(d)) return '';
        var bulan = String(d.getMonth() + 1);
        var hari = String(d.getDate());
        if (bulan.length < 2) bulan = '0' + bulan;
        if (hari.length < 2) hari = '0' + hari;
        return d.getFullYear() + '-' + bulan + '-' + hari;
    }

    function tanggalPanjang(v) {
        var s = tanggalLocal(v);
        if (!s) return '';
        return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
    }

    function tanggalJam(v) {
        if (!v) return '';
        var d = new Date(v);
        return isNaN(d) ? String(v) : d.toLocaleString('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function wajahLabel(w) {
        if (!w) return 'Belum terdaftar';
        if (w.has_embedding) return 'Terdaftar (' + (w.embedding_model || 'model tersimpan') + ')';
        return 'Foto tersimpan, embedding belum';
    }

    // Gambar tanpa src (atau src yang salah) ditampilkan peramban sebagai ikon rusak, jadi
    // kartu foto selalu punya cadangan berupa huruf awal nama.
    function pasangFoto(url, nama) {
        var img = document.getElementById('p-photo');
        var awal = document.getElementById('p-photo-awal');
        if (awal) awal.textContent = (nama || '?').charAt(0).toUpperCase();
        if (img) {
            if (url) {
                img.onerror = function () { img.classList.add('hidden'); if (awal) awal.classList.remove('hidden'); };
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
        var top = document.getElementById('topbar-photo');
        if (top && url) top.src = url;
    }

    // Pratinjau hanya mengubah kartu foto; topbar ikut terisi setelah upload berhasil.
    function pratinjau(url) {
        var img = document.getElementById('p-photo');
        var awal = document.getElementById('p-photo-awal');
        if (!img) return;
        img.src = url;
        img.classList.remove('hidden');
        if (awal) awal.classList.add('hidden');
    }

    var fotoInput = document.getElementById('foto-input');
    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            var file = fotoInput.files && fotoInput.files[0];
            var lbl = document.getElementById('foto-nama');
            if (lbl) lbl.textContent = (file && file.name) ? String(file.name).slice(-28) : 'Belum ada file dipilih';
            var info = document.getElementById('foto-msg');
            if (info) info.textContent = '';
            if (file && file.type.indexOf('image/') === 0) {
                var reader = new FileReader();
                reader.onload = function (ev) { pratinjau(ev.target.result); };
                reader.readAsDataURL(file);
            }
        });
    }

    async function load() {
        try {
            var res = await fetch('/api/peserta/profile', { headers: window.Absensi.headers() });
            var json = await res.json();
            if (!json.success) {
                pasangFoto(window.Absensi.fotoUrl(user.foto_profil || user.foto), user.nama_lengkap || user.username);
                return;
            }
            var p = json.data;
            var nama = p.nama_lengkap || user.username;
            document.getElementById('p-name').textContent = nama;
            document.getElementById('topbar-username').textContent = nama;
            document.getElementById('p-nim').textContent = p.nim || '-';
            set('f-nama', p.nama_lengkap);
            set('f-tempat', p.tempat_lahir);
            set('f-tgllahir', tanggalLocal(p.tanggal_lahir));
            set('f-alamat', p.alamat);
            set('f-jurusan', p.jurusan);
            set('f-bidang', p.bidang);
            set('f-universitas', p.universitas);
            set('f-jk', p.jenis_kelamin);
            set('f-agama', p.agama_id);
            set('f-pembimbing-lembaga', p.pembimbing_lembaga);
            isi('r-nim', p.nim);
            isi('r-nik', p.nik || p.nik_masked);
            isi('r-employee', p.employee_no);
            isi('r-email', p.user && p.user.email);
            isi('r-username', p.user && p.user.username);
            isi('r-mulai', tanggalPanjang(p.tanggal_mulai));
            isi('r-selesai', tanggalPanjang(p.tanggal_selesai));
            isi('r-pembimbing', p.pembimbing_dinas && p.pembimbing_dinas.nama);
            isi('r-wajah', wajahLabel(p.wajah));
            isi('r-dibuat', tanggalJam(p.created_at));
            badge('p-status', p.status || '-', ({
                aktif: 'bg-emerald-100 text-emerald-700',
                selesai: 'bg-slate-200 text-slate-600',
                nonaktif: 'bg-red-100 text-red-700',
            })[p.status] || 'bg-slate-100 text-slate-600');
            badge('p-verifikasi', p.verified ? 'Terverifikasi' : 'Belum diverifikasi',
                p.verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700');
            pasangFoto(window.Absensi.fotoUrl(p.foto_profil || user.foto_profil || user.foto), nama);
        } catch (e) {}
    }

    document.getElementById('profile-form').addEventListener('submit', async function (e) {
        e.preventDefault();
        try {
            var res = await fetch('/api/peserta/profile', {
                method: 'PUT',
                headers: window.Absensi.headers(true),
                body: JSON.stringify({
                    nama_lengkap: document.getElementById('f-nama').value,
                    jurusan: document.getElementById('f-jurusan').value,
                    bidang: document.getElementById('f-bidang').value,
                    universitas: document.getElementById('f-universitas').value,
                    tempat_lahir: document.getElementById('f-tempat').value,
                    tanggal_lahir: document.getElementById('f-tgllahir').value || null,
                    alamat: document.getElementById('f-alamat').value,
                    jenis_kelamin: document.getElementById('f-jk').value || null,
                    agama_id: document.getElementById('f-agama').value || null,
                    pembimbing_lembaga: document.getElementById('f-pembimbing-lembaga').value,
                }),
            });
            var json = await res.json();
            if (json.success) {
                window.Absensi.toast('Profil berhasil diupdate.', 'success');
                load();
            } else {
                window.Absensi.toast(window.Absensi.errorMessage(json, 'Gagal update profil.'), 'error');
            }
        } catch (err) {
            window.Absensi.toast('Tidak dapat menghubungi server.', 'error');
        }
    });

    document.getElementById('btn-foto').addEventListener('click', async function () {
        var input = document.getElementById('foto-input');
        var info = document.getElementById('foto-msg');
        if (!input.files || !input.files[0]) {
            info.textContent = 'Pilih file foto dulu.';
            return;
        }
        var fd = new FormData();
        fd.append('foto', input.files[0]);
        info.textContent = 'Mengupload...';
        try {
            var res = await fetch('/api/peserta/upload-foto', {
                method: 'POST',
                headers: window.Absensi.headers(),
                body: fd,
            });
            var json = await res.json();
            if (json.success) {
                info.textContent = 'Foto profil berhasil diupload.';
                window.Absensi.toast('Foto profil berhasil diupload.', 'success');
                input.value = '';
                var lbl = document.getElementById('foto-nama');
                if (lbl) lbl.textContent = 'Belum ada file dipilih';
                load();
            } else {
                info.textContent = window.Absensi.errorMessage(json, 'Gagal upload foto.');
            }
        } catch (err) {
            info.textContent = 'Tidak dapat menghubungi server.';
        }
    });

    load();
})();
