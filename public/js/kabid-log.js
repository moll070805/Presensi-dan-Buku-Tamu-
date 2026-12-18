(function () {
    var user = window.Absensi.guard(['kabid', 'admin']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var state = { page: 1, lastPage: 1, start: '', end: '', peserta: '', act: '', pagination: null, pesertaList: [], pesertaDropdownOpen: false };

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
        var q = '/api/admin/sightings?limit=15&page=' + state.page;
        if (state.start && state.end) q += '&start_date=' + state.start + '&end_date=' + state.end;
        if (state.peserta) q += '&employee_no=' + encodeURIComponent(state.peserta);
        if (state.act) q += '&result=' + encodeURIComponent(state.act);

        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);

        rows.forEach(function (r, i) {
            var no = (state.page - 1) * 15 + i + 1;

            var nama = r.peserta?.nama_lengkap || r.employee_no || '-';
            var foto = r.peserta?.foto_profil;
            var role = r.peserta?.user?.role || 'peserta';
            var aktivitas = r.result || '-';
            var deskripsi = r.error_message || (r.camera_id ? 'Kamera: ' + r.camera_id + (r.serial_no ? ' (' + r.serial_no + ')' : '') : '-');
            var status = r.result || '-';
            var waktu = r.occurred_at ? new Date(r.occurred_at) : null;
            var tanggal = waktu ? window.Dash.fmtDate(waktu) : '-';
            var jam = waktu ? window.Dash.fmtTime(waktu) : '-';

            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3">' + no + '</td>'
                + '<td class="py-2 pr-3">' + esc(tanggal) + '</td>'
                + '<td class="py-2 pr-3">' + esc(jam) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.avatar(nama, foto, 'h-8 w-8') + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + esc(nama) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold ' + window.Dash.ROLE_COLORS[role] + '">' + esc(role) + '</span></td>'
                + '<td class="py-2 pr-3">' + esc(aktivitas) + '</td>'
                + '<td class="py-2 pr-3 text-slate-500">' + esc(deskripsi) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(status) + '">' + window.Dash.esc(status) + '</span></td>'
                + '<td class="py-2"><button data-act="detail" data-id="' + r.id + '" class="rounded-md bg-blue-600 p-1.5 text-white hover:bg-blue-700" title="Detail"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button></td>';
            tbody.appendChild(tr);
        });

        if (json.pagination) {
            state.lastPage = json.pagination.last_page || 1;
            state.page = json.pagination.current_page || 1;
            state.pagination = json.pagination;
        }
        window.Dash.pager(state, load);
        updateStats(json);
    }

    function updateStats(json) {
        var rows = (json.success && json.data) || [];
        var today = new Date().toISOString().slice(0, 10);
        var total = json.pagination ? json.pagination.total : rows.length;
        var todayCount = rows.filter(function(r) { return r.occurred_at && r.occurred_at.startsWith(today); }).length;
        var loginCount = rows.filter(function(r) { return r.result === 'masuk' || r.result === 'terlambat'; }).length;
        var presensiCount = rows.filter(function(r) { return r.result === 'masuk' || r.result === 'terlambat' || r.result === 'keluar'; }).length;

        setStat('m-total', total);
        setStat('m-today', todayCount);
        setStat('m-login', loginCount);
        setStat('m-presensi', presensiCount);
    }

    function setStat(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }

    async function showDetail(id) {
        var json = await window.Dash.get('/api/admin/sightings?limit=200');
        if (!json.success) {
            window.Absensi.toast('Gagal memuat data aktivitas', 'error');
            return;
        }
        var r = ((json.success && json.data) || []).find(function(x) { return x.id == id; });
        if (!r) {
            window.Absensi.toast('Data aktivitas tidak ditemukan', 'error');
            return;
        }
        var nama = r.peserta?.nama_lengkap || r.employee_no || '-';
        var foto = r.peserta?.foto_profil;
        var role = r.peserta?.user?.role || 'peserta';
        var aktivitas = r.result || '-';
        var deskripsi = r.error_message || (r.camera_id ? 'Kamera: ' + r.camera_id + (r.serial_no ? ' (' + r.serial_no + ')' : '') : '-');
        var status = r.result || '-';
        var waktu = r.occurred_at ? new Date(r.occurred_at) : null;
        var tanggal = waktu ? window.Dash.fmtDate(waktu) : '-';
        var jam = waktu ? window.Dash.fmtTime(waktu) : '-';
        var nim = r.peserta?.nim || r.employee_no || '-';

        var html = '<div class="mb-4 flex items-center gap-3 rounded-xl bg-slate-50 p-3">'
            + window.Dash.avatar(nama, foto, 'h-12 w-12')
            + '<div><p class="font-semibold text-slate-800">' + esc(nama) + '</p>'
            + '<p class="text-xs text-slate-500">NIM: ' + esc(nim) + ' • Role: ' + esc(role) + '</p></div></div>';

        var rows = [
            { label: 'Tanggal', value: tanggal },
            { label: 'Waktu', value: jam },
            { label: 'Aktivitas', value: '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(status) + '">' + esc(aktivitas) + '</span>' },
            { label: 'Deskripsi', value: deskripsi, wide: true },
            { label: 'Status', value: '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(status) + '">' + window.Dash.esc(status) + '</span>' },
        ];
        html += window.Dash.detailGrid(rows);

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
            console.error('[kabid-log] populatePesertaDropdown error:', e);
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
        state.start = document.getElementById('f-start').value;
        state.end = document.getElementById('f-end').value;
        state.peserta = document.getElementById('f-search').value;
        state.act = document.getElementById('f-act').value;
        state.page = 1;
        load();
    });

    document.getElementById('f-reset').addEventListener('click', function() {
        document.getElementById('f-start').value = '';
        document.getElementById('f-end').value = '';
        document.getElementById('f-peserta-search').value = '';
        document.getElementById('f-search').value = '';
        document.getElementById('f-act').value = '';
        state.start = ''; state.end = ''; state.peserta = ''; state.act = ''; state.page = 1;
        load();
    });

    document.getElementById('btn-refresh').addEventListener('click', load);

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

    var today = new Date().toISOString().slice(0, 10);
    var weekAgo = new Date(); weekAgo.setDate(weekAgo.getDate() - 7);
    document.getElementById('f-start').value = weekAgo.toISOString().slice(0, 10);
    document.getElementById('f-end').value = today;

    populatePesertaDropdown().then(load);
})();