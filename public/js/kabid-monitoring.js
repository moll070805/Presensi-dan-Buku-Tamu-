(function () {
    var user = window.Absensi.guard(['kabid', 'admin']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var state = { page: 1, lastPage: 1, date: '', peserta: '', status: '', pagination: null, pesertaList: [], pesertaDropdownOpen: false };

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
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
        var d = state.date || new Date().toISOString().slice(0, 10);
        document.getElementById('f-date').value = d;
        var q = '/api/admin/presensi/laporan?start_date=' + d + '&end_date=' + d + '&limit=15&page=' + state.page;
        if (state.peserta) q += '&peserta_id=' + encodeURIComponent(state.peserta);
        if (state.status) q += '&status=' + encodeURIComponent(state.status);

        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);

        rows.forEach(function (r, i) {
            var tr = document.createElement('tr');
            var no = (state.page - 1) * 15 + i + 1;
            var nama = window.Dash.namaPeserta(r);
            var foto = r.peserta?.foto_profil || r.foto_profil;
            var bidang = r.peserta?.bidang || r.peserta?.divisi || '-';
            var tanggal = window.Dash.fmtDate(r.waktu_in);
            var jamMasuk = window.Dash.fmtTime(r.waktu_in);
            var jamPulang = r.waktu_out ? window.Dash.fmtTime(r.waktu_out) : '<span class="text-slate-400">-</span>';
            var status = r.status || '-';
            tr.innerHTML = '<td class="py-2 pr-3">' + no + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.avatar(nama, foto, 'h-8 w-8') + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + esc(nama) + '</td>'
                + '<td class="py-2 pr-3">' + esc(r.peserta?.nim || r.nim || '-') + '</td>'
                + '<td class="py-2 pr-3">' + esc(bidang) + '</td>'
                + '<td class="py-2 pr-3">' + esc(tanggal) + '</td>'
                + '<td class="py-2 pr-3">' + jamMasuk + '</td>'
                + '<td class="py-2 pr-3">' + jamPulang + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(status) + '">' + window.Dash.getStatusLabel(status) + '</span></td>'
                + '<td class="py-2"><button data-act="detail" data-id="' + r.id + '" class="rounded-md bg-blue-600 p-1.5 text-white hover:bg-blue-700" title="Detail"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button></td>';
            tbody.appendChild(tr);
        });

        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
            state.pagination = json.pagination;
        }
        window.Dash.pager(state, load);
        
        // Load stats from separate call to get all data for the day
        loadStats(d);
    }

    async function loadStats(date) {
        try {
            var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + date + '&end_date=' + date + '&limit=500&page=1');
            var rows = (json.success && json.data) || [];
            var stats = { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 };
            rows.forEach(function(r) {
                var s = (r.status || '').toLowerCase();
                if (s === 'masuk' || s === 'hadir') stats.hadir++;
                else if (s === 'terlambat') stats.terlambat++;
                else if (s === 'izin') stats.izin++;
                else if (s === 'sakit') stats.sakit++;
                else if (s === 'alpa') stats.alpa++;
            });
            var totalPeserta = new Set(rows.map(function(r) { return r.peserta_id || r.peserta?.peserta_id; })).size;
            setStat('m-total', totalPeserta);
            setStat('m-hadir', stats.hadir);
            setStat('m-terlambat', stats.terlambat);
            setStat('m-izin', stats.izin);
            setStat('m-sakit', stats.sakit);
            setStat('m-alpa', stats.alpa);
        } catch (e) {
            console.error('[kabid-monitoring] loadStats error:', e);
        }
    }

    function setStat(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }

    async function showDetail(id) {
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + (state.date || new Date().toISOString().slice(0, 10)) + '&end_date=' + (state.date || new Date().toISOString().slice(0, 10)) + '&limit=100');
        if (!json.success) {
            window.Absensi.toast('Gagal memuat data presensi', 'error');
            return;
        }
        var r = ((json.success && json.data) || []).find(function(x) { return x.id == id; });
        if (!r) {
            window.Absensi.toast('Data presensi tidak ditemukan', 'error');
            return;
        }
        var nama = window.Dash.namaPeserta(r);
        var foto = r.peserta?.foto_profil || r.foto_profil;
        var bidang = r.peserta?.bidang || r.peserta?.divisi || '-';
        var nim = r.peserta?.nim || r.nim || '-';
        var status = r.status || '-';
        var tanggal = window.Dash.fmtDate(r.waktu_in);
        var jamMasuk = window.Dash.fmtTime(r.waktu_in);
        var jamPulang = r.waktu_out ? window.Dash.fmtTime(r.waktu_out) : 'Belum check-out';
        var keterlambatan = r.terlambat_menit ? r.terlambat_menit + ' menit' : '-';
        var keterangan = r.catatan || '-';

        var html = '<div class="mb-4 flex items-center gap-3 rounded-xl bg-slate-50 p-3">'
            + window.Dash.avatar(nama, foto, 'h-12 w-12')
            + '<div><p class="font-semibold text-slate-800">' + esc(nama) + '</p>'
            + '<p class="text-xs text-slate-500">' + esc(bidang) + ' • ' + esc(nim) + '</p></div></div>';

        var rows = [
            { label: 'Tanggal', value: tanggal },
            { label: 'Jam Masuk', value: jamMasuk },
            { label: 'Jam Pulang', value: jamPulang },
            { label: 'Status', value: '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(status) + '">' + window.Dash.getStatusLabel(status) + '</span>' },
            { label: 'Keterlambatan', value: keterlambatan },
            { label: 'Keterangan', value: keterangan },
        ];
        html += window.Dash.detailGrid(rows);

        if (r.foto_in || r.foto_out) {
            html += '<div class="mt-2 rounded-lg bg-slate-50 p-3"><p class="text-xs font-semibold text-slate-500">Bukti Foto</p><div class="mt-1 flex gap-2">';
            if (r.foto_in) html += '<div class="text-center"><p class="text-[10px] text-slate-400">Foto Masuk</p><img src="' + window.Absensi.fotoUrl(r.foto_in) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>';
            if (r.foto_out) html += '<div class="text-center"><p class="text-[10px] text-slate-400">Foto Pulang</p><img src="' + window.Absensi.fotoUrl(r.foto_out) + '" class="h-28 w-full rounded-lg border border-slate-200 object-cover"></div>';
            html += '</div></div>';
        }

        document.getElementById('detail-body').innerHTML = html;
        openModal('modal-detail');
    }

    document.getElementById('rows').addEventListener('click', function(e) {
        var b = e.target.closest('button[data-act]');
        if (b && b.dataset.act === 'detail') showDetail(b.dataset.id);
    });

    document.getElementById('detail-close').addEventListener('click', function() { closeModal('modal-detail'); });

    async function populatePesertaDropdown() {
        try {
            var json = await window.Dash.get('/api/admin/peserta?limit=500&page=1');
            var rows = (json.success && json.data) || [];

            var pesertaMap = new Map();
            rows.forEach(function(r) {
                var pid = r.peserta_id || r.id;
                var nama = r.nama_lengkap || r.nama;
                var nim = r.nim;
                if (pid && nama) pesertaMap.set(pid, { nama: nama, nim: nim });
            });
            state.pesertaList = Array.from(pesertaMap.entries()).map(function(e) { return { id: e[0], nama: e[1].nama, nim: e[1].nim }; }).sort(function(a, b) { return a.nama.localeCompare(b.nama); });
            renderPesertaDropdown();
        } catch (e) {
            console.error('[kabid-monitoring] populatePesertaDropdown error:', e);
        }
    }

    function renderPesertaDropdown() {
        var search = document.getElementById('f-peserta-search').value.toLowerCase();
        var filtered = state.pesertaList.filter(function(p) {
            return p.nama.toLowerCase().includes(search) || p.nim.toLowerCase().includes(search);
        });

        var searchInput = document.getElementById('f-peserta-search');
        var dropdown = document.getElementById('peserta-dropdown');
        if (!dropdown) {
            dropdown = document.createElement('div');
            dropdown.id = 'peserta-dropdown';
            dropdown.className = 'absolute z-10 w-full mt-1 rounded-lg border border-slate-300 bg-white shadow-lg max-h-60 overflow-y-auto hidden';
            searchInput.parentNode.style.position = 'relative';
            searchInput.parentNode.appendChild(dropdown);
        }
        dropdown.innerHTML = filtered.map(function(p) {
            return '<button type="button" data-id="' + esc(p.id) + '" class="w-full px-3 py-2 text-left hover:bg-slate-100 text-sm"><span class="font-medium">' + esc(p.nama) + '</span> <span class="text-slate-500 text-xs">(' + esc(p.nim) + ')</span></button>';
        }).join('') || '<div class="px-3 py-2 text-sm text-slate-500">Tidak ada peserta</div>';
        dropdown.classList.toggle('hidden', filtered.length === 0 || !state.pesertaDropdownOpen);
    }

    document.getElementById('f-apply').addEventListener('click', function() {
        state.date = document.getElementById('f-date').value || new Date().toISOString().slice(0, 10);
        state.peserta = document.getElementById('f-search').value;
        state.status = document.getElementById('f-status').value;
        state.page = 1;
        load();
    });

    var searchInput = document.getElementById('f-peserta-search');
    searchInput.addEventListener('focus', function() {
        state.pesertaDropdownOpen = true;
        renderPesertaDropdown();
    });
    searchInput.addEventListener('input', function() {
        state.pesertaDropdownOpen = true;
        renderPesertaDropdown();
    });
    searchInput.addEventListener('blur', function() {
        setTimeout(function() { state.pesertaDropdownOpen = false; renderPesertaDropdown(); }, 150);
    });

    document.getElementById('peserta-dropdown')?.addEventListener('click', function(e) {
        var btn = e.target.closest('button[data-id]');
        if (btn) {
            var id = btn.dataset.id;
            var p = state.pesertaList.find(function(x) { return x.id == id; });
            if (p) {
                searchInput.value = p.nama + ' (' + p.nim + ')';
                document.getElementById('f-search').value = id;
                renderPesertaDropdown();
            }
        }
    });

    document.getElementById('f-date').value = new Date().toISOString().slice(0, 10);
    populatePesertaDropdown().then(load);
})();