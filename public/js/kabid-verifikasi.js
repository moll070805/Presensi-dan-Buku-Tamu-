(function () {
    var user = window.Absensi.guard(['kabid', 'admin', 'pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var canDecide = ['kabid', 'admin', 'pembimbing'].indexOf(user.role) !== -1;
    var state = { page: 1, lastPage: 1, search: '', jenis: '', verif: '', tab: 'menunggu', pagination: null };

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function parseCatatan(c) {
        var p = String(c || '').split('|');
        return { jenis: p[0] || '-', status: p[1] || 'Menunggu', ket: p[2] || '-' };
    }

    function openModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }

    function closeModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    async function load() {
        var q = '/api/admin/pengajuan/' + (state.jenis || 'izin') + '?limit=15&page=' + state.page + '&status=' + (state.verif || (state.tab === 'semua' ? 'semua' : state.tab));
        if (state.search) q += '&search=' + encodeURIComponent(state.search);
        if (state.tab !== 'semua' && !state.verif) q = q.replace('&status=semua', '');

        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);

        rows.forEach(function (r) {
            var c = parseCatatan(r.catatan);
            var tr = document.createElement('tr');
            var nama = window.Dash.namaPeserta(r);
            var foto = r.peserta?.foto_profil || r.foto_profil;
            var bidang = r.peserta?.bidang || r.peserta?.divisi || '-';
            var nim = r.peserta?.nim || r.nim || '-';
            var tanggal = window.Dash.fmtDate(r.waktu_in);
            var jenisLabel = c.jenis.charAt(0).toUpperCase() + c.jenis.slice(1);
            var status = c.status || 'Menunggu';
            var statusLower = status.toLowerCase();

            var aksi = '-';
            if (canDecide && statusLower === 'menunggu') {
                aksi = '<button data-act="setuju" data-id="' + r.id + '" class="mr-1 rounded bg-emerald-600 px-2 py-1 text-xs font-bold text-white">Setujui</button>'
                    + '<button data-act="tolak" data-id="' + r.id + '" class="rounded bg-red-600 px-2 py-1 text-xs font-bold text-white">Tolak</button>';
            }

            tr.innerHTML = '<td class="py-2 pr-3">' + window.Dash.avatar(nama, foto, 'h-8 w-8') + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + esc(nama) + '</td>'
                + '<td class="py-2 pr-3">' + esc(nim) + '</td>'
                + '<td class="py-2 pr-3">' + esc(bidang) + '</td>'
                + '<td class="py-2 pr-3">' + esc(tanggal) + '</td>'
                + '<td class="py-2 pr-3">' + esc(jenisLabel) + '</td>'
                + '<td class="py-2 pr-3">' + esc(c.ket) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(statusLower) + '">' + esc(status) + '</span></td>'
                + '<td class="py-2">' + aksi + '</td>';
            tbody.appendChild(tr);
        });

        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
            state.pagination = json.pagination;
        }
        window.Dash.pager(state, load);
        updateStats();
    }

    async function updateStats() {
        try {
            var json = await window.Dash.get('/api/admin/pengajuan/izin?limit=1&status=semua');
            var total = (json.success && json.pagination) ? json.pagination.total : 0;
            setStat('m-total', total);

            var pjMenunggu = await window.Dash.get('/api/admin/pengajuan/izin?limit=1&status=menunggu');
            var menunggu = (pjMenunggu.success && pjMenunggu.pagination) ? pjMenunggu.pagination.total : 0;
            var pjSakit = await window.Dash.get('/api/admin/pengajuan/sakit?limit=1&status=menunggu');
            menunggu += (pjSakit.success && pjSakit.pagination) ? pjSakit.pagination.total : 0;
            var pjAlpa = await window.Dash.get('/api/admin/pengajuan/alpa?limit=1&status=menunggu');
            menunggu += (pjAlpa.success && pjAlpa.pagination) ? pjAlpa.pagination.total : 0;
            setStat('m-menunggu', menunggu);

            var pjDisetujui = await window.Dash.get('/api/admin/pengajuan/izin?limit=1&status=disetujui');
            var disetujui = (pjDisetujui.success && pjDisetujui.pagination) ? pjDisetujui.pagination.total : 0;
            pjSakit = await window.Dash.get('/api/admin/pengajuan/sakit?limit=1&status=disetujui');
            disetujui += (pjSakit.success && pjSakit.pagination) ? pjSakit.pagination.total : 0;
            pjAlpa = await window.Dash.get('/api/admin/pengajuan/alpa?limit=1&status=disetujui');
            disetujui += (pjAlpa.success && pjAlpa.pagination) ? pjAlpa.pagination.total : 0;
            setStat('m-disetujui', disetujui);

            var pjDitolak = await window.Dash.get('/api/admin/pengajuan/izin?limit=1&status=ditolak');
            var ditolak = (pjDitolak.success && pjDitolak.pagination) ? pjDitolak.pagination.total : 0;
            pjSakit = await window.Dash.get('/api/admin/pengajuan/sakit?limit=1&status=ditolak');
            ditolak += (pjSakit.success && pjSakit.pagination) ? pjSakit.pagination.total : 0;
            pjAlpa = await window.Dash.get('/api/admin/pengajuan/alpa?limit=1&status=ditolak');
            ditolak += (pjAlpa.success && pjAlpa.pagination) ? pjAlpa.pagination.total : 0;
            setStat('m-ditolak', ditolak);
        } catch (e) {
            console.error('[kabid-verifikasi] updateStats error:', e);
        }
    }

    function setStat(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }

    async function showDetail(id) {
        var json = await window.Dash.get('/api/admin/presensi/laporan?limit=200');
        if (!json.success) {
            window.Absensi.toast('Gagal memuat data presensi', 'error');
            return;
        }
        var r = ((json.success && json.data) || []).find(function(x) { return x.id == id; });
        if (!r) {
            window.Absensi.toast('Data pengajuan tidak ditemukan', 'error');
            return;
        }
        var c = parseCatatan(r.catatan);
        var nama = window.Dash.namaPeserta(r);
        var foto = r.peserta?.foto_profil || r.foto_profil;
        var bidang = r.peserta?.bidang || r.peserta?.divisi || '-';
        var nim = r.peserta?.nim || r.nim || '-';
        var tanggal = window.Dash.fmtDate(r.waktu_in);
        var jenisLabel = c.jenis.charAt(0).toUpperCase() + c.jenis.slice(1);
        var status = c.status || 'Menunggu';
        var keterangan = c.ket;
        var statusLower = status.toLowerCase();

        var html = '<div class="mb-4 flex items-center gap-3 rounded-xl bg-slate-50 p-3">'
            + window.Dash.avatar(nama, foto, 'h-12 w-12')
            + '<div><p class="font-semibold text-slate-800">' + esc(nama) + '</p>'
            + '<p class="text-xs text-slate-500">' + esc(bidang) + ' • ' + esc(nim) + '</p></div></div>';

        var rows = [
            { label: 'Tanggal', value: tanggal },
            { label: 'Jenis', value: jenisLabel },
            { label: 'Keterangan', value: keterangan },
            { label: 'Status', value: '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(statusLower) + '">' + esc(status) + '</span>' },
        ];
        html += window.Dash.detailGrid(rows);

        if (r.foto_in || r.foto_out) {
            html += '<div class="mt-2 rounded-lg bg-slate-50 p-3"><p class="text-xs font-semibold text-slate-500">Bukti Foto</p><div class="mt-1 flex gap-2">';
            if (r.foto_in) html += '<div class="text-center"><p class="text-[10px] text-slate-400">Foto Masuk</p><img src="' + window.Absensi.fotoUrl(r.foto_in) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>';
            if (r.foto_out) html += '<div class="text-center"><p class="text-[10px] text-slate-400">Foto Pulang</p><img src="' + window.Absensi.fotoUrl(r.foto_out) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>';
            html += '</div></div>';
        }

        if (canDecide && statusLower === 'menunggu') {
            html += '<div class="mt-3 flex gap-2">'
                + '<button data-act="setuju" data-id="' + r.id + '" class="flex-1 rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Setujui</button>'
                + '<button data-act="tolak" data-id="' + r.id + '" class="flex-1 rounded bg-red-600 px-4 py-2 text-sm font-semibold text-white">Tolak</button></div>';
        }

        document.getElementById('detail-body').innerHTML = html;
        openModal('modal-detail');
    }

    document.getElementById('rows').addEventListener('click', function(e) {
        var b = e.target.closest('button[data-act]');
        if (b) {
            var act = b.dataset.act;
            if (act === 'detail') showDetail(b.dataset.id);
            else if (act === 'setuju' || act === 'tolak') handleDecision(b.dataset.id, act);
        }
    });

    document.getElementById('detail-close').addEventListener('click', function() { closeModal('modal-detail'); });

    async function handleDecision(id, act) {
        var isTolak = act === 'tolak';
        var msg = isTolak ? 'Tolak pengajuan ini? Alasan penolakan wajib diisi.' : 'Setujui pengajuan ini?';
        if (!confirm(msg)) return;

        var payload = { putusan: isTolak ? 'Ditolak' : 'Disetujui' };
        if (isTolak) {
            var alasan = prompt('Masukkan alasan penolakan (wajib):');
            if (!alasan || !alasan.trim()) {
                window.Absensi.toast('Alasan penolakan wajib diisi.', 'error');
                return;
            }
            payload.keterangan = alasan.trim();
        }

        var res = await fetch('/api/admin/pengajuan/' + id + '/putusan', {
            method: 'PUT', headers: window.Absensi.headers(true),
            body: JSON.stringify(payload),
        });
        var json = await res.json();
        window.Absensi.toast(json.success ? 'Putusan disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        if (json.success) {
            closeModal('modal-detail');
            load();
        }
    }

    document.getElementById('f-apply').addEventListener('click', function() {
        state.search = document.getElementById('f-search').value.trim();
        state.jenis = document.getElementById('f-jenis').value;
        state.verif = document.getElementById('f-verif').value;
        state.page = 1;
        load();
    });

    document.querySelectorAll('.tab-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            state.tab = btn.dataset.tab;
            state.verif = state.tab === 'semua' ? '' : state.tab;
            state.page = 1;
            document.querySelectorAll('.tab-btn').forEach(function(b) {
                var active = b.dataset.tab === state.tab;
                b.className = 'tab-btn pb-2 text-sm font-semibold ' + (active ? 'text-[#2563eb] border-b-2 border-[#2563eb]' : 'text-slate-500 border-b-2 border-transparent hover:text-slate-700');
            });
            load();
        });
    });

    load();
})();