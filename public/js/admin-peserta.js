(function() {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Absensi.profile(user);

    var canWrite = user.role === 'admin';
    var state = { page: 1, lastPage: 1, search: '', status: '', pagination: null, instansiList: [] };
    var pembimbingOptions = [];

    async function loadPembimbingOptions() {
        var res = await window.Dash.get('/api/referensi/pembimbing');
        pembimbingOptions = (res.success && res.data) || [];
        ['f-pembimbing', 'edit-pembimbing'].forEach(function(id) {
            var sel = document.getElementById(id);
            if (!sel) return;
            sel.innerHTML = '<option value="">-- Pilih Pembimbing --</option>' + pembimbingOptions.map(function(p) {
                return '<option value="' + esc(p.id) + '">' + esc(p.nama_lengkap || p.username) + '</option>';
            }).join('');
        });
    }
    var btnTambahInit = document.getElementById('btn-tambah');
    if (!canWrite) {
        if (btnTambahInit) btnTambahInit.remove();
    } else {
        if (btnTambahInit) btnTambahInit.classList.remove('hidden');
    }

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    async function load() {
        var q = '/api/admin/peserta?limit=10&page=' + state.page;
        if (state.search) q += '&search=' + encodeURIComponent(state.search);
        if (state.status) q += '&status=' + encodeURIComponent(state.status);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
        rows.forEach(function(r, i) {
            var tr = document.createElement('tr');
            var no = (state.page - 1) * 10 + i + 1;
            var instansi = r.universitas || r.nama_lembaga || '-';
            if (instansi !== '-' && state.instansiList.indexOf(instansi) === -1) state.instansiList.push(instansi);
            var periode = window.Dash.fmtDate(r.tanggal_mulai || r.periode_mulai) + ' – ' + window.Dash.fmtDate(r.tanggal_selesai || r.periode_selesai);
            var statusTxt = r.status === 'nonaktif' ? 'Tidak Aktif' : (r.status || '-');
            var aksi = '<span class="flex gap-1">' +
                '<button data-act="detail" data-id="' + r.id + '" title="Detail" class="rounded-md bg-blue-600 p-1.5 text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button>' +
                '<button data-act="edit" data-id="' + r.id + '" title="Edit" class="rounded-md bg-indigo-600 p-1.5 text-white hover:bg-indigo-700"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.862 4.487Zm0 0L19.5 7.125"/></svg></button>';
            var syncTxt = (r.identitas && r.identitas.status_sync) || 'menunggu';
            var syncLabel = syncTxt === 'berhasil' ? 'Terminal OK' : (syncTxt === 'gagal' ? 'Gagal' : 'Perlu sinkron');
            if (canWrite) {
                aksi += '<button data-act="verify" data-id="' + r.id + '" title="Verifikasi" class="rounded-md bg-amber-500 p-1.5 text-white hover:bg-amber-600"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4 12 5 5L20 6"/></svg></button>' +
                    '<button data-act="enroll" data-id="' + r.id + '" title="Kirim ulang wajah ke terminal" class="rounded-md bg-emerald-600 p-1.5 text-white hover:bg-emerald-700"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M12 4v12m0 0 4-4m-4 4-4-4"/></svg></button>' +
                    '<button data-act="hapus" data-id="' + r.id + '" title="Hapus" class="rounded-md bg-red-600 p-1.5 text-white hover:bg-red-700"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2m3 0-1 13a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1L6 7"/></svg></button>';
            }
            aksi += '</span>';
            tr.innerHTML = '<td class="py-2 pr-3">' + no + '</td>' +
                '<td class="py-2 pr-3">' + window.Dash.avatar(r.nama_lengkap, r.foto_profil) + '</td>' +
                '<td class="py-2 pr-3 font-medium">' + esc(r.nama_lengkap || '-') + '</td>' +
                '<td class="py-2 pr-3">' + esc(r.nim || '-') + '</td>' +
                '<td class="py-2 pr-3">' + esc(instansi) + '</td>' +
                '<td class="py-2 pr-3 text-xs">' + esc(periode) + '</td>' +
                '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + esc(statusTxt) + '</span></td>' +
                '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(syncTxt) + '">' + esc(syncLabel) + '</span></td>' +
                '<td class="py-2">' + aksi + '</td>';
            tbody.appendChild(tr);
        });
        var sel = document.getElementById('f-instansi');
        if (sel) {
            var cur = sel.value;
            sel.innerHTML = '<option value="">Semua Instansi</option>' + state.instansiList.map(function(x) { return '<option value="' + esc(x) + '">' + esc(x) + '</option>'; }).join('');
            sel.value = cur;
        }
        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
            state.pagination = json.pagination;
        }
        window.Dash.pager(state, load);
    }

    async function showDetail(id, reveal) {
        var url = '/api/admin/peserta/' + id + (reveal ? '?reveal_nik=1' : '');
        var json = await window.Dash.get(url);
        if (!json.success) {
            window.Absensi.toast(window.Absensi.errorMessage(json), 'error');
            return;
        }
        var r = json.data || {};
        var fotoProfil = r.foto_profil || (r.wajah && r.wajah.foto_wajah_depan);
        var html = window.Dash.detailHeader(r.nama_lengkap, fotoProfil, (r.status || '-') + ' • ' + (r.universitas || r.nama_lembaga || '-'));
        var rows = [
            { label: 'Nama', value: r.nama_lengkap },
            { label: 'NIM', value: r.nim },
            { label: 'NIK', value: r.nik || r.nik_masked },
            { label: 'TTL', value: [r.tempat_lahir, r.tanggal_lahir ? window.Dash.fmtDate(r.tanggal_lahir) : ''].filter(Boolean).join(', ') },
            { label: 'Alamat', value: r.alamat, wide: true },
            { label: 'Jurusan', value: r.jurusan },
            { label: 'Bidang', value: r.bidang || r.divisi },
            { label: 'Universitas', value: r.universitas },
            { label: 'Tgl Mulai', value: r.tanggal_mulai ? window.Dash.fmtDate(r.tanggal_mulai) : null },
            { label: 'Tgl Selesai', value: r.tanggal_selesai ? window.Dash.fmtDate(r.tanggal_selesai) : null },
            { label: 'Status', value: r.status },
            { label: 'Terminal', value: r.identitas ? (r.identitas.status_sync + (r.identitas.synced_at ? ' (' + window.Dash.fmtDateTime(r.identitas.synced_at) + ')' : '')) : 'menunggu' },
            { label: 'Username', value: r.user && r.user.username },
            { label: 'Email', value: r.user && r.user.email },
            { label: 'Status Akun', value: r.user ? (r.user.is_active ? 'Aktif' : 'Tidak Aktif') : '-' },
        ];
        html += window.Dash.detailGrid(rows);
        if (r.foto_ktp) {
            html += '<div class="mt-2 rounded-lg bg-slate-50 p-3"><p class="text-xs font-semibold text-slate-500">Foto KTP</p><div class="mt-1 overflow-hidden rounded-lg border border-slate-200"><img src="' + window.Absensi.fotoUrl(r.foto_ktp) + '" alt="foto KTP" class="h-40 w-full object-contain bg-white"></div></div>';
        }
        if (r.wajah || r.foto_profil) {
            var wf = [];
            var fotoDepan = r.foto_profil || (r.wajah && r.wajah.foto_wajah_depan);
            if (fotoDepan) wf.push('<div class="text-center"><p class="text-[10px] text-slate-400">Depan</p><img src="' + window.Absensi.fotoUrl(fotoDepan) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>');
            if (r.wajah.foto_wajah_kiri) wf.push('<div class="text-center"><p class="text-[10px] text-slate-400">Kiri</p><img src="' + window.Absensi.fotoUrl(r.wajah.foto_wajah_kiri) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>');
            if (r.wajah.foto_wajah_kanan) wf.push('<div class="text-center"><p class="text-[10px] text-slate-400">Kanan</p><img src="' + window.Absensi.fotoUrl(r.wajah.foto_wajah_kanan) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>');
            if (wf.length) html += '<div class="mt-2 rounded-lg bg-slate-50 p-3"><p class="text-xs font-semibold text-slate-500">Wajah (' + (r.wajah.has_embedding ? 'Ada embedding' : 'Tanpa embedding') + ')</p><div class="mt-1 grid grid-cols-3 gap-2">' + wf.join('') + '</div></div>';
        }
        if (canWrite && !reveal && r.nik_masked) {
            html += '<div class="mt-2"><button id="btn-reveal" data-id="' + r.id + '" class="rounded bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white">Tampilkan NIK penuh</button></div>';
        }
        document.getElementById('detail-body').innerHTML = html;
        openModal('modal-detail');
        var br = document.getElementById('btn-reveal');
        if (br) br.onclick = function() { showDetail(br.dataset.id, true); };
    }

    async function loadAgama() {
        var sel = document.getElementById('f-agama');
        if (!sel || sel.options.length > 1) return;
        try {
            var res = await window.Dash.get('/api/referensi/agama');
            if (res.success && res.data) {
                sel.innerHTML = '<option value="">-- Pilih Agama --</option>' + res.data.map(function(a) {
                    return '<option value="' + a.agama_id + '">' + a.nama_agama + '</option>';
                }).join('');
            }
        } catch (e) {}
    }

    function openModal(id) {
        var m = document.getElementById(id);
        if (m) {
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
    }

    var createdPesertaId = null;
    var wajahStream = null;
    var wajahDepan = null,
        wajahKiri = null,
        wajahKanan = null;
    var wizardDone = true;

    function setStep(n) {
        var s1 = document.getElementById('step-1');
        var s2 = document.getElementById('step-2');
        var d1 = document.getElementById('step-dot-1');
        var d2 = document.getElementById('step-dot-2');
        var title = document.getElementById('modal-title');
        if (s1) s1.classList.toggle('hidden', n !== 1);
        if (s2) s2.classList.toggle('hidden', n !== 2);
        if (d1) d1.className = 'rounded-full px-2.5 py-0.5 ' + (n === 1 ? 'bg-[#1e3a8a] text-white' : 'bg-slate-200 text-slate-500');
        if (d2) d2.className = 'rounded-full px-2.5 py-0.5 ' + (n === 2 ? 'bg-[#1e3a8a] text-white' : 'bg-slate-200 text-slate-500');
        if (title) title.textContent = n === 2 ? 'Tambah Peserta Magang — Langkah 2: Wajah' : 'Tambah Peserta Magang — Langkah 1: Data';
    }

    function closeModal(id) {
        if (id === 'modal-tambah' && !wizardDone) {
            window.Absensi.toast('Selesaikan ambil wajah dulu (Depan wajib).', 'error');
            return;
        }
        var m = document.getElementById(id);
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        if (id === 'modal-tambah') {
            stopKtp();
            stopWajah();
        }
    }

    function stopKtp() {
        stopAutoLoop();
        try {
            if (typeof ktpStream !== 'undefined' && ktpStream) {
                ktpStream.getTracks().forEach(function(t) { t.stop(); });
            }
        } catch (_) {}
        if (typeof ktpVideo !== 'undefined' && ktpVideo) ktpVideo.srcObject = null;
        ktpStream = null;
        ktpBusy = false;
        ktpLocked = false;
        ktpFirstScanDone = false;
        ktpCooldownUntil = 0;
        ktpStableCount = 0;
    }

    async function loadEditAgama(selectedId) {
        var sel = document.getElementById('edit-agama');
        if (!sel) return;
        try {
            var res = await window.Dash.get('/api/referensi/agama');
            if (res.success && res.data) {
                sel.innerHTML = '<option value="">-- Pilih Agama --</option>' + res.data.map(function(a) {
                    return '<option value="' + a.agama_id + '"' + (a.agama_id == selectedId ? ' selected' : '') + '>' + a.nama_agama + '</option>';
                }).join('');
            }
        } catch (e) {}
    }

    async function showEditModal(id) {
        var res = await window.Dash.get('/api/admin/peserta/' + id + '?reveal_nik=1');
        if (!res.success) {
            window.Absensi.toast('Gagal memuat data peserta', 'error');
            return;
        }
        var r = res.data;
        document.getElementById('edit-id').value = r.id;
        document.getElementById('edit-nama_lengkap').value = r.nama_lengkap || '';
        document.getElementById('edit-email').value = (r.user && r.user.email) || '';
        document.getElementById('edit-nim').value = r.nim || '';
        document.getElementById('edit-nik').value = r.nik || '';
        document.getElementById('edit-tempat_lahir').value = r.tempat_lahir || '';
        document.getElementById('edit-tanggal_lahir').value = r.tanggal_lahir || '';
        document.getElementById('edit-alamat').value = r.alamat || '';
        document.getElementById('edit-divisi').value = r.divisi || r.bidang_magang || '';
        document.getElementById('edit-jurusan').value = r.jurusan || '';
        document.getElementById('edit-bidang').value = r.bidang || '';
        document.getElementById('edit-universitas').value = r.universitas || '';
        document.getElementById('edit-jenis_kelamin').value = r.jenis_kelamin || 'L';
        document.getElementById('edit-tanggal_mulai').value = r.tanggal_mulai || '';
        document.getElementById('edit-tanggal_selesai').value = r.tanggal_selesai || '';

        await loadEditAgama(r.agama_id);
        await loadPembimbingOptions();
        var pembimbing = document.getElementById('edit-pembimbing');
        if (pembimbing) pembimbing.value = r.pembimbing_user_id || r.pembimbing_id || '';
        var pembimbingLembaga = document.getElementById('edit-pembimbing_lembaga');
        if (pembimbingLembaga) pembimbingLembaga.value = r.pembimbing_lembaga || '';
        openModal('modal-edit');
    }

    async function act(action, id) {
        if (action === 'detail') { showDetail(id, false); return; }
        if (action === 'edit') { showEditModal(id); return; }
        if (action === 'enroll') {
            if (!confirm('Kirim wajah peserta ini ke terminal Hikvision?')) return;
            var er = await fetch('/api/admin/peserta/' + id + '/enroll', { method: 'POST', headers: window.Absensi.headers(true) });
            var ej = await er.json();
            window.Absensi.toast(ej.success ? (ej.message || 'Terkirim.') : window.Absensi.errorMessage(ej), ej.success ? 'success' : 'error');
            load();
            return;
        }
        var url = '/api/admin/peserta/' + id + '/' + (action === 'verify' ? 'verify' : 'status');
        var opt = { method: 'PUT', headers: window.Absensi.headers(true) };
        if (action === 'verify') opt.body = JSON.stringify({});
        else opt.body = JSON.stringify({ status: 'selesai' });
        if (action === 'hapus') {
            if (!confirm('Hapus peserta ini beserta akunnya?')) return;
            url = '/api/admin/peserta/' + id;
            opt = { method: 'DELETE', headers: window.Absensi.headers() };
        }
        var res = await fetch(url, opt);
        var json = await res.json();
        window.Absensi.toast(json.success ? 'Berhasil.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        load();
    }

    document.getElementById('rows').addEventListener('click', function(e) {
        var b = e.target.closest('button[data-act]');
        if (b) act(b.dataset.act, b.dataset.id);
    });

    document.getElementById('f-apply').addEventListener('click', function() {
        state.search = document.getElementById('f-search').value.trim();
        state.status = document.getElementById('f-status').value;
        var fi = document.getElementById('f-instansi');
        if (fi && fi.value) state.search = (state.search ? state.search + ' ' : '') + fi.value;
        state.page = 1;
        load();
    });

    function wajahSay(t) { var el = document.getElementById('wajah-msg'); if (el) el.textContent = t; }

    function stopWajah() {
        try { if (wajahStream) wajahStream.getTracks().forEach(function(t) { t.stop(); }); } catch (_) {}
        var v = document.getElementById('wajah-video');
        if (v) v.srcObject = null;
        wajahStream = null;
    }

    function showWajahPrev(slot, blob) {
        var el = document.getElementById('wajah-prev-' + slot);
        if (el) {
            el.src = URL.createObjectURL(blob);
            el.classList.remove('hidden');
        }
    }

    function snapWajah(slot) {
        var v = document.getElementById('wajah-video');
        var c = document.getElementById('wajah-canvas');
        if (!wajahStream) { wajahSay('Nyalakan kamera dulu.'); return; }
        if (!v.videoWidth) { wajahSay('Tunggu gambar muncul.'); return; }
        c.width = 640;
        c.height = 480;
        var ctx = c.getContext('2d');
        ctx.save();
        ctx.translate(640, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(v, 0, 0, 640, 480);
        ctx.restore();
        c.toBlob(function(b) {
            if (slot === 'depan') wajahDepan = b;
            else if (slot === 'kiri') wajahKiri = b;
            else wajahKanan = b;
            showWajahPrev(slot, b);
            wajahSay('Foto ' + slot + ' diambil. Depan wajib, kiri/kanan dianjurkan.');
        }, 'image/jpeg', 0.9);
    }

    function bindWajahUpload(id, slot) {
        var inp = document.getElementById(id);
        if (!inp) return;
        inp.addEventListener('change', function() {
            var f = inp.files[0];
            if (!f) return;
            if (slot === 'depan') wajahDepan = f;
            else if (slot === 'kiri') wajahKiri = f;
            else wajahKanan = f;
            showWajahPrev(slot, f);
        });
    }


    var btnTambah = document.getElementById('btn-tambah');
    if (btnTambah) btnTambah.addEventListener('click', function() {
        createdPesertaId = null;
        wajahDepan = wajahKiri = wajahKanan = null;
        wizardDone = true;
        setStep(1);
        loadAgama();
        loadPembimbingOptions();
        var pembimbing = document.getElementById('f-pembimbing');
        if (pembimbing) pembimbing.value = '';
        var pembimbingLembaga = document.getElementById('f-pembimbing_lembaga');
        if (pembimbingLembaga) pembimbingLembaga.value = '';
        ['wajah-file-depan', 'wajah-file-kiri', 'wajah-file-kanan'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.value = '';
        });
        ['wajah-prev-depan', 'wajah-prev-kiri', 'wajah-prev-kanan'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.classList.add('hidden');
        });
        openModal('modal-tambah');
    });
    ['modal-close', 'modal-batal'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('click', function() { closeModal('modal-tambah'); });
    });
    ['edit-close', 'edit-batal'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('click', function() { closeModal('modal-edit'); });
    });
    var dc = document.getElementById('detail-close');
    if (dc) dc.addEventListener('click', function() { closeModal('modal-detail'); });

    var formEdit = document.getElementById('form-edit');
    if (formEdit) {
        formEdit.addEventListener('submit', async function(e) {
            e.preventDefault();
            var id = document.getElementById('edit-id').value;
            var formData = new FormData(formEdit);
            var payload = {};
            formData.forEach(function(v, k) {
                if (k !== 'edit_id') payload[k] = typeof v === 'string' ? v.trim() : v;
            });
            Object.keys(payload).forEach(function(k) {
                if (payload[k] === '') payload[k] = null;
            });

            var res = await fetch('/api/admin/peserta/' + id, {
                method: 'PUT',
                headers: window.Absensi.headers(true),
                body: JSON.stringify(payload),
            });
            var json = await res.json();
            if (json.success) {
                window.Absensi.toast('Data peserta berhasil diupdate', 'success');
                closeModal('modal-edit');
                load();
            } else {
                window.Absensi.toast(window.Absensi.errorMessage(json), 'error');
            }
        });
    }

    var form = document.getElementById('form-tambah');
    if (form) form.addEventListener('submit', async function(e) {
        e.preventDefault();
        var fd = new FormData(form);
        if (ktpBlob) fd.append('foto_ktp', ktpBlob, 'ktp.jpg');

        function hasPicked(name) {
            var inp = form.querySelector('[name="' + name + '"]');
            return inp && inp.files && inp.files.length > 0;
        }
        var hasFile = ktpBlob || hasPicked('foto_wajah_depan') || hasPicked('foto_wajah_kiri') || hasPicked('foto_wajah_kanan') ? true : false;
        var payload = {};
        if (!hasFile) {
            fd.forEach(function(v, k) { if (typeof v === 'string') payload[k] = v.trim(); });
            Object.keys(payload).forEach(function(k) { if (payload[k] === '') delete payload[k]; });
        }
        payload.notify_email = form.querySelector('input[name="notify_email"]').checked;
        payload.notify_whatsapp = form.querySelector('input[name="notify_whatsapp"]').checked;
        var nikCheck = hasFile ? (fd.get('nik') || '') : (payload.nik || '');
        if (nikCheck && !/^[0-9]{16}$/.test(String(nikCheck).trim())) {
            window.Absensi.toast('NIK harus 16 digit angka.', 'error');
            return;
        }
        var tglMulai = hasFile ? (fd.get('tanggal_mulai') || '') : (payload.tanggal_mulai || '');
        var tglSelesai = hasFile ? (fd.get('tanggal_selesai') || '') : (payload.tanggal_selesai || '');
        if (tglSelesai && tglMulai && tglSelesai < tglMulai) {
            window.Absensi.toast('Tanggal selesai minimal sama dengan tanggal mulai.', 'error');
            return;
        }
        try {
            var res, json;
            if (hasFile) {
                res = await fetch('/api/admin/peserta', {
                    method: 'POST',
                    headers: window.Absensi.headers(),
                    body: fd,
                });
            } else {
                res = await fetch('/api/admin/peserta', {
                    method: 'POST',
                    headers: window.Absensi.headers(true),
                    body: JSON.stringify(payload),
                });
            }
            json = await res.json();
            if (json.success) {
                createdPesertaId = (json.data && (json.data.peserta_id || json.data.id)) || null;
                if (!createdPesertaId) {
                    try {
                        var det = await window.Dash.get('/api/admin/peserta?limit=1&page=1&search=' + encodeURIComponent(fd.get('nim') || payload.nim || ''));
                        var first = (det.success && det.data && det.data[0]) || null;
                        createdPesertaId = first && first.id;
                    } catch (_) {}
                }
                window.Absensi.toast('Data tersimpan. Lanjut ambil wajah.', 'success');
                wizardDone = false;
                stopKtp();
                setStep(2);
            } else {
                var msg = window.Absensi.errorMessage(json);
                if (json.error && json.error.details) {
                    msg += ' ' + Object.values(json.error.details).flat().join(' ');
                }
                window.Absensi.toast(msg, 'error');
            }
        } catch (err) {
            window.Absensi.toast('Tidak dapat menghubungi server.', 'error');
        }
    });

    var ktpVideo = document.getElementById('ktp-video');
    var ktpCanvas = document.getElementById('ktp-canvas');
    var ktpPreview = document.getElementById('ktp-preview');
    var ktpMsg = document.getElementById('ktp-msg');
    var ktpConf = document.getElementById('ktp-conf');
    var ktpResult = document.getElementById('ktp-result');
    var ktpFile = document.getElementById('ktp-file');
    var ocrBadge = document.getElementById('ocr-badge');
    var ktpAuto = document.getElementById('ktp-auto');
    var ktpStream = null;
    var ktpBlob = null;
    var ktpBusy = false;
    var ktpCooldownUntil = 0;
    var ktpLocked = false;
    var ktpFirstScanDone = false;
    var ktpLastHash = 0;
    var ktpStableCount = 0;
    var ktpTimer = null;

    function ktpSay(t) { if (ktpMsg) ktpMsg.textContent = t; }

    function setBadge(txt, ok) {
        if (!ocrBadge) return;
        ocrBadge.textContent = txt;
        ocrBadge.className = 'ml-2 rounded-full px-2 py-0.5 text-xs font-semibold ' +
            (ok === true ? 'bg-emerald-100 text-emerald-700' : (ok === false ? 'bg-red-100 text-red-700' : 'bg-slate-200 text-slate-600'));
    }

    async function checkOcrStatus() {
        setBadge('OCR: mengecek...', null);
        for (var i = 0; i < 2; i++) {
            try {
                var json = await window.Dash.get('/api/admin/ocr-status');
                if (json.__status === 401 || json.__status === 403) {
                    setBadge('OCR: sesi habis — login ulang lalu klik Cek ulang', false);
                    return;
                }
                var d = (json.success && json.data) || {};
                if (d.online && d.ocr === 'easyocr') { setBadge('OCR: siap', true); return; }
                if (d.online && d.tesseract && d.tesseract.available) { setBadge('OCR: siap (V6)', true); return; }
                if (d.online) { setBadge('OCR: standby — aktif otomatis saat scan', null); return; }
                if (d.ocr === 'down' || d.error) { /* service mati, coba sekali lagi */ }
            } catch (e) {
                setBadge('OCR: tidak terjangkau — login ulang lalu klik Cek ulang', false);
                return;
            }
            await new Promise(function(r) { setTimeout(r, 1500); });
        }
        setBadge('OCR: mati — jalankan face-service.bat lalu klik Cek ulang', false);
    }

    setInterval(function() {
        if (ocrBadge && /mati|tidak terjangkau/.test(ocrBadge.textContent || '')) checkOcrStatus();
    }, 15000);

    function showFieldConf(fields) {
        if (!ktpConf || !fields) return;
        var parts = [];
        [
            ['nik', 'NIK'],
            ['nama_lengkap', 'Nama'],
            ['tempat_lahir', 'Tempat'],
            ['tanggal_lahir', 'TTL'],
            ['alamat', 'Alamat']
        ].forEach(function(pair) {
            var f = fields[pair[0]];
            if (f && f.value) parts.push(pair[1] + ' ' + Math.round((f.confidence || 0) * 100) + '%');
        });
        if (parts.length) {
            ktpConf.textContent = 'Tingkat baca: ' + parts.join(' · ');
            ktpConf.classList.remove('hidden');
        }
    }

    function markMissing(missing) {
        if (!form || !missing) return;
        ['nik', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'alamat'].forEach(function(n) {
            var el = form.querySelector('[name="' + n + '"]');
            if (el) el.classList.remove('border-red-400', 'bg-red-50');
        });
        (missing || []).forEach(function(n, i) {
            var el = form.querySelector('[name="' + n + '"]');
            if (el) {
                el.classList.add('border-red-400', 'bg-red-50');
                el.placeholder = 'tidak terbaca — isi manual';
                if (i === 0) { try { el.focus(); } catch (_) {} }
            }
        });
    }

    function setFormVal(name, val) {
        if (val === null || val === undefined || val === '') return;
        var el = form ? form.querySelector('[name="' + name + '"]') : null;
        if (el) el.value = val;
    }

    function clearKtpFields() {
        ['nik', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'alamat'].forEach(function(n) {
            var el = form ? form.querySelector('[name="' + n + '"]') : null;
            if (el) {
                el.value = '';
                el.classList.remove('border-red-400', 'bg-red-50');
            }
        });
        if (ktpConf) {
            ktpConf.textContent = '';
            ktpConf.classList.add('hidden');
        }
        if (ktpResult) {
            ktpResult.innerHTML = '';
            ktpResult.classList.add('hidden');
        }
    }

    function showKtpResult(d) {
        if (!ktpResult) return;
        var rows = [
            ['NIK', d.nik],
            ['Nama', d.nama_lengkap],
            ['TTL', [d.tempat_lahir, d.tanggal_lahir].filter(Boolean).join(', ')],
            ['Alamat', d.alamat],
            ['JK', d.jenis_kelamin],
            ['Agama', d.agama],
        ];
        var html = '<p class="mb-1 font-semibold text-emerald-700">Hasil scan KTP' + (d.engine ? ' (' + esc(d.engine) + ')' : '') + ':</p><dl class="grid grid-cols-2 gap-x-2 gap-y-0.5">';
        rows.forEach(function(r) {
            html += '<dt class="text-slate-500">' + r[0] + '</dt><dd class="font-medium">' + esc(r[1] || '<span class="text-red-500">isi manual</span>') + '</dd>';
        });
        html += '</dl>';
        var warns = (d.nik_validation && d.nik_validation.warnings) || [];
        if (warns.length) html += '<p class="mt-1 text-xs text-amber-600">Perlu konfirmasi: ' + esc(warns.join(' ')) + '</p>';
        else if (d.requires_confirmation) html += '<p class="mt-1 text-xs text-slate-500">Wajib konfirmasi manual sebelum simpan.</p>';
        ktpResult.innerHTML = html;
        ktpResult.classList.remove('hidden');
    }

    function showRawLines(lines) {
        if (!lines || !lines.length || !ktpMsg) return;
        var cur = ktpMsg.textContent || '';
        ktpMsg.textContent = cur + ' [Teks terbaca: ' + lines.slice(0, 8).join(' | ') + ']';
    }

    function resetKtp() {
        ktpBlob = null;
        ktpLocked = false;
        ktpFirstScanDone = false;
        ktpStableCount = 0;
        ktpCooldownUntil = 0;
        clearKtpFields();
        if (ktpFile) ktpFile.value = '';
        if (ktpPreview) {
            ktpPreview.src = '';
            ktpPreview.classList.add('hidden');
        }
    }

    async function sendKtp(blob, name, isAuto) {
        if (ktpBusy) return;
        ktpBusy = true;
        var fd = new FormData();
        fd.append('foto', blob, name || 'ktp.jpg');
        ktpSay(isAuto ? 'Auto-scan: membaca KTP...' : 'Membaca KTP... (awal bisa beberapa detik)');
        try {
            var res = await fetch('/api/admin/ocr-ktp', {
                method: 'POST',
                headers: window.Absensi.headers(),
                body: fd,
            });
            var json = await res.json();
            if (json.error && json.error.details) {
                json.error.message = window.Absensi.errorMessage(json) + ' ' + Object.values(json.error.details).flat().join(' ');
            }
            if (!json.success) {
                var code = json.error && json.error.code;
                var hint = window.Absensi.errorMessage(json, 'KTP tidak terbaca.');
                if (code === 'OCR_SERVICE_DOWN') hint += ' Pastikan face-service jalan (face-service.bat).';
                else if (code === 'OCR_NOT_INSTALLED') hint += ' Install: pip install -r requirements.txt.';
                else if (code === 'OCR_UNREADABLE' && /terlalu kecil|blur\/goyang|tidak terbaca/.test(hint)) hint += ' Dekatkan KTP penuhi kotak, tahan diam 2 detik, terang tanpa pantulan — atau Cek ulang face-service.';
                else hint += ' Paskan KTP dalam kotak, lurus & terang — atau isi manual.';
                ktpSay((isAuto ? 'Auto-scan gagal: ' : '') + hint);
                if (ktpResult) {
                    ktpResult.innerHTML = '';
                    ktpResult.classList.add('hidden');
                }
                if (json.data && json.data.raw_lines) showRawLines(json.data.raw_lines);
                else if (json.error && json.error.raw_lines) showRawLines(json.error.raw_lines);
                if (!isAuto) window.Absensi.toast(window.Absensi.errorMessage(json), 'error');
                return false;
            }
            var d = json.data || {};
            clearKtpFields();
            setFormVal('nik', d.nik);
            setFormVal('nama_lengkap', d.nama_lengkap);
            setFormVal('tempat_lahir', d.tempat_lahir);
            setFormVal('tanggal_lahir', d.tanggal_lahir);
            setFormVal('alamat', d.alamat);
            showFieldConf(d.fields);
            var miss = d.missing || ['nik', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'alamat'].filter(function(k) { return !d[k]; });
            markMissing(miss);
            var conf = d.confidence || d.ocr_confidence || '';
            stopAutoLoop();
            ktpLocked = true;
            if (ktpAuto) ktpAuto.checked = false;
            ktpCooldownUntil = Date.now() + 999999999;
            var missLabel = miss.length ? ' Kurang: ' + miss.join(', ') + ' — isi manual (kotak merah).' : ' Semua terbaca.';
            stopKtpCamera();
            ktpSay('KTP terbaca otomatis' + (conf ? ' (keyakinan ' + conf + ')' : '') + '.' + missLabel + ' Kamera mati — klik Ulangi untuk scan ulang.');
            showKtpResult(d);
            showRawLines(d.raw_lines);
            window.Absensi.toast(miss.length ? 'KTP terbaca sebagian. Lengkapi kotak merah manual.' : 'KTP terbaca penuh.', miss.length ? 'error' : 'success');
            return true;
        } catch (err) {
            ktpSay('Server OCR tidak tersambung. Jalankan face-service.bat — atau isi manual.');
            return false;
        } finally {
            ktpBusy = false;
        }
    }

    function stopKtpCamera() {
        stopAutoLoop();
        try {
            if (ktpStream) ktpStream.getTracks().forEach(function(t) { t.stop(); });
        } catch (_) {}
        if (ktpVideo) ktpVideo.srcObject = null;
        ktpStream = null;
    }

    function captureRoiBlob(cb) {
        if (!ktpStream || !ktpVideo.videoWidth) return;
        var vw = ktpVideo.videoWidth;
        var vh = ktpVideo.videoHeight;
        var guide = document.getElementById('ktp-guide-box');
        if (!guide) return;

        var rectVideo = ktpVideo.getBoundingClientRect();
        var rectGuide = guide.getBoundingClientRect();

        // Koreksi letterbox: video di-fit ke elemen (contain) sehingga ada bar hitam
        var scale = Math.min(rectVideo.width / vw, rectVideo.height / vh);
        var dispW = vw * scale;
        var dispH = vh * scale;
        var offX = rectVideo.left + (rectVideo.width - dispW) / 2;
        var offY = rectVideo.top + (rectVideo.height - dispH) / 2;

        var x = (rectGuide.left - offX) / scale;
        var y = (rectGuide.top - offY) / scale;
        var w = rectGuide.width / scale;
        var h = rectGuide.height / scale;
        x = Math.max(0, Math.round(x));
        y = Math.max(0, Math.round(y));
        w = Math.min(vw - x, Math.round(w));
        h = Math.min(vh - y, Math.round(h));
        if (w < 50 || h < 50) { ktpSay('Box di luar gambar. Paskan KTP dalam sudut.'); return; }

        ktpCanvas.width = w;
        ktpCanvas.height = h;
        ktpCanvas.getContext('2d').drawImage(ktpVideo, x, y, w, h, 0, 0, w, h);
        ktpCanvas.toBlob(cb, 'image/jpeg', 0.92);
    }

    function frameHash() {
        try {
            var c = document.createElement('canvas');
            c.width = 32;
            c.height = 32;
            var ctx = c.getContext('2d');
            ctx.drawImage(ktpVideo, 0, 0, 32, 32);
            var d = ctx.getImageData(0, 0, 32, 32).data;
            var sum = 0;
            for (var i = 0; i < d.length; i += 16) sum += d[i];
            return sum;
        } catch (e) { return 0; }
    }

    function doAutoCapture(tag) {
        captureRoiBlob(function(b) {
            if (!b) { ktpSay('Gagal ambil gambar. Coba lagi.'); return; }
            ktpBlob = b;
            ktpPreview.src = URL.createObjectURL(b);
            ktpPreview.classList.remove('hidden');
            sendKtp(b, tag || 'ktp-auto.jpg', true);
        });
    }

    function autoTick() {
        if (!ktpAuto || !ktpAuto.checked) return;
        if (ktpLocked) return;
        if (!ktpStream || !ktpVideo.videoWidth || ktpBusy) return;
        if (Date.now() < ktpCooldownUntil) return;
        if (!ktpFirstScanDone) {
            ktpFirstScanDone = true;
            ktpSay('Scan pertama otomatis...');
            doAutoCapture('ktp-auto.jpg');
            return;
        }
        var h = frameHash();
        if (Math.abs(h - ktpLastHash) < 600) ktpStableCount++;
        else ktpStableCount = 0;
        ktpLastHash = h;
        if (ktpStableCount < 2) {
            ktpSay('Arahkan & tahan KTP dalam kotak...');
            return;
        }
        ktpStableCount = 0;
        doAutoCapture('ktp-auto.jpg');
    }

    function startAutoLoop() {
        if (ktpTimer) return;
        ktpTimer = setInterval(autoTick, 2000);
    }

    function stopAutoLoop() {
        if (ktpTimer) {
            clearInterval(ktpTimer);
            ktpTimer = null;
        }
    }

    var btnKtpStart = document.getElementById('ktp-start');
    if (btnKtpStart) btnKtpStart.addEventListener('click', async function() {
        try {
            if (ktpStream && ktpStream.active) return;
            if (!window.isSecureContext) { ktpSay('Buka via http://localhost:8000/admin/peserta (jangan file://).'); return; }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { ktpSay('Browser tidak mendukung kamera.'); return; }
            try {
                ktpStream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
            } catch (e) {
                ktpStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            }
            ktpVideo.muted = true;
            ktpVideo.srcObject = ktpStream;
            try { await ktpVideo.play(); } catch (_) {}
            ktpSay('Kamera aktif. Paskan KTP dalam kotak — otomatis terbaca tiap 2 detik.');
            ktpLocked = false;
            ktpFirstScanDone = false;
            ktpStableCount = 0;
            ktpCooldownUntil = 0;
            if (ktpAuto) ktpAuto.checked = true;
            startAutoLoop();
        } catch (e) {
            ktpSay('Gagal akses kamera: ' + (e.name || '') + '. Cek izin kamera browser.');
        }
    });

    var btnKtpCap = document.getElementById('ktp-capture');
    if (btnKtpCap) btnKtpCap.addEventListener('click', function() {
        if (!ktpStream) { ktpSay('Nyalakan kamera dulu.'); return; }
        captureRoiBlob(function(b) {
            if (!b) { ktpSay('Gagal ambil gambar.'); return; }
            ktpBlob = b;
            ktpPreview.src = URL.createObjectURL(b);
            ktpPreview.classList.remove('hidden');
            sendKtp(b, 'ktp-webcam.jpg', false);
        });
    });

    var btnKtpRetake = document.getElementById('ktp-retake');
    if (btnKtpRetake) btnKtpRetake.addEventListener('click', async function() {
        resetKtp();
        if (ktpAuto) ktpAuto.checked = true;
        if (!ktpStream || !ktpStream.active) {
            try {
                if (!window.isSecureContext) { ktpSay('Buka via http://localhost:8000/admin/peserta (jangan file://).'); return; }
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { ktpSay('Browser tidak mendukung kamera.'); return; }
                try {
                    ktpStream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
                } catch (e) {
                    ktpStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                }
                ktpVideo.muted = true;
                ktpVideo.srcObject = ktpStream;
                try { await ktpVideo.play(); } catch (_) {}
            } catch (e) {
                ktpSay('Gagal akses kamera: ' + (e.name || '') + '. Cek izin kamera browser.');
                return;
            }
        }
        startAutoLoop();
        ktpSay('Ulangi: arahkan KTP lalu Scan, atau upload file.');
    });

    var btnKtpUpload = document.getElementById('ktp-upload-btn');
    if (btnKtpUpload && ktpFile) btnKtpUpload.addEventListener('click', function() { ktpFile.click(); });

    if (ktpFile) ktpFile.addEventListener('change', function() {
        var f = ktpFile.files[0];
        if (!f) return;
        if (!/^image\/(jpeg|png)$/.test(f.type || '')) {
            ktpSay('File KTP harus JPG/PNG.');
            ktpFile.value = '';
            return;
        }
        if (f.size > 8 * 1024 * 1024) {
            ktpSay('File KTP maksimal 8MB.');
            ktpFile.value = '';
            return;
        }
        stopAutoLoop();
        if (ktpAuto) ktpAuto.checked = false;
        ktpSay('File dipilih: ' + f.name + ' (' + Math.round(f.size / 1024) + ' KB). Membaca otomatis...');
        ktpBlob = f;
        ktpPreview.src = URL.createObjectURL(f);
        ktpPreview.classList.remove('hidden');
        sendKtp(f, f.name, false);
    });

    function bindWajahButtons() {
        var bs = document.getElementById('wajah-start');
        if (bs) bs.addEventListener('click', async function() {
            try {
                if (wajahStream && wajahStream.active) return;
                wajahStream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 640 } }, audio: false });
                var v = document.getElementById('wajah-video');
                v.muted = true;
                v.srcObject = wajahStream;
                try { await v.play(); } catch (_) {}
                wajahSay('Kamera aktif. Ambil Depan, Kiri, Kanan berurutan.');
            } catch (e) { wajahSay('Gagal akses kamera: ' + (e.name || '')); }
        });
        var bd = document.getElementById('wajah-depan');
        if (bd) bd.addEventListener('click', function() { snapWajah('depan'); });
        var bk = document.getElementById('wajah-kiri');
        if (bk) bk.addEventListener('click', function() { snapWajah('kiri'); });
        var bn = document.getElementById('wajah-kanan');
        if (bn) bn.addEventListener('click', function() { snapWajah('kanan'); });
        bindWajahUpload('wajah-file-depan', 'depan');
        bindWajahUpload('wajah-file-kiri', 'kiri');
        bindWajahUpload('wajah-file-kanan', 'kanan');
        var fin = document.getElementById('wajah-selesai');
        if (fin) fin.addEventListener('click', async function() {
            if (!createdPesertaId) { window.Absensi.toast('ID peserta hilang, ulangi dari awal.', 'error'); return; }
            if (!wajahDepan) { window.Absensi.toast('Foto depan wajib diambil/diunggah.', 'error'); return; }
            var up = new FormData();
            up.append('foto_wajah_depan', wajahDepan, wajahDepan.name || 'depan.jpg');
            if (wajahKiri) up.append('foto_wajah_kiri', wajahKiri, wajahKiri.name || 'kiri.jpg');
            if (wajahKanan) up.append('foto_wajah_kanan', wajahKanan, wajahKanan.name || 'kanan.jpg');
            try {
                var res = await fetch('/api/admin/peserta/' + createdPesertaId + '/wajah', {
                    method: 'POST',
                    headers: window.Absensi.headers(),
                    body: up,
                });
                var json = await res.json();
                if (!json.success) { window.Absensi.toast(window.Absensi.errorMessage(json), 'error'); return; }
                window.Absensi.toast('Wajah tersimpan' + (json.warning ? ' (tanpa embedding).' : '.'), json.warning ? 'error' : 'success');
                form.reset();
                resetKtp();
                createdPesertaId = null;
                wajahDepan = wajahKiri = wajahKanan = null;
                wizardDone = true;
                setStep(1);
                closeModal('modal-tambah');
                load();
            } catch (err) { window.Absensi.toast('Tidak dapat menghubungi server.', 'error'); }
        });
    }
    bindWajahButtons();

    var btnRecheck = document.getElementById('ocr-recheck');
    if (btnRecheck) btnRecheck.addEventListener('click', checkOcrStatus);

    load();
    checkOcrStatus();
})();