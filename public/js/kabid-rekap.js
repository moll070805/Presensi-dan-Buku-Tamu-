(function () {
    var user = window.Absensi.guard(['kabid', 'admin']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var state = { page: 1, lastPage: 1, start: '', end: '', lembaga: '', peserta: '', search: '', pagination: null, lembagaList: [], pesertaList: [], perPage: 10 };
    var cache = [];
    var pesertaDropdownOpen = false;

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
        var start = state.start || new Date().toISOString().slice(0, 10);
        var end = state.end || start;
        var today = new Date().toISOString().slice(0, 10);
        if (new Date(start) > new Date(today)) start = today;
        if (new Date(end) > new Date(today)) end = today;
        state.start = start; state.end = end;
        document.getElementById('f-start').value = start;
        document.getElementById('f-end').value = end;

        var q = '/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&limit=500&page=1';
        if (state.lembaga) q += '&instansi=' + encodeURIComponent(state.lembaga);
        if (state.peserta) q += '&peserta_id=' + encodeURIComponent(state.peserta);

        var json = await window.Dash.get(q);
        cache = (json.success && json.data) || [];

        computeStats(cache);
        renderTable(cache);
        await populateDropdowns();
    }

    function computeStats(rows) {
        var pesertaMap = {};
        rows.forEach(function(r) {
            var pid = r.peserta_id || r.peserta?.peserta_id;
            if (!pid) return;
            if (!pesertaMap[pid]) {
                pesertaMap[pid] = { nama: window.Dash.namaPeserta(r), nim: r.peserta?.nim || r.nim, bidang: r.peserta?.bidang_magang || r.peserta?.bidang || r.peserta?.divisi || '-', instansi: r.peserta?.nama_lembaga || r.peserta?.universitas || '-', foto: r.peserta?.foto_profil || r.foto_profil, stats: { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 } };
            }
            var s = (r.status || '').toLowerCase();
            if (s === 'masuk' || s === 'hadir') pesertaMap[pid].stats.hadir++;
            else if (s === 'terlambat') pesertaMap[pid].stats.terlambat++;
            else if (s === 'izin') pesertaMap[pid].stats.izin++;
            else if (s === 'sakit') pesertaMap[pid].stats.sakit++;
            else if (s === 'alpa') pesertaMap[pid].stats.alpa++;
        });

        var totalPeserta = Object.keys(pesertaMap).length;
        setStat('m-total', totalPeserta);

        var workDays = countWorkDays(state.start, state.end);
        setStat('m-hari-kerja', workDays);

        var totalHadir = 0, totalTerlambat = 0, totalRecords = rows.length;
        Object.values(pesertaMap).forEach(function(p) {
            totalHadir += p.stats.hadir + p.stats.terlambat;
            totalTerlambat += p.stats.terlambat;
        });
        var pctHadir = totalRecords ? Math.round((totalHadir / totalRecords) * 100) : 0;
        var pctTepat = totalHadir ? Math.round(((totalHadir - totalTerlambat) / totalHadir) * 100) : 0;
        setStat('m-pct-hadir', pctHadir + '%');
        setStat('m-pct-tepat', pctTepat + '%');
    }

    function countWorkDays(start, end) {
        var count = 0;
        var cur = new Date(start);
        var endDate = new Date(end);
        while (cur <= endDate) {
            var day = cur.getDay();
            if (day !== 0 && day !== 6) count++;
            cur.setDate(cur.getDate() + 1);
        }
        return count;
    }

    function setStat(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }

    function getPaginatedList(list) {
        var start = (state.page - 1) * state.perPage;
        var end = start + state.perPage;
        state.lastPage = Math.ceil(list.length / state.perPage) || 1;
        state.pagination = { total: list.length, per_page: state.perPage, current_page: state.page, last_page: state.lastPage };
        return list.slice(start, end);
    }

    function renderTable(rows) {
        var pesertaMap = {};
        rows.forEach(function(r) {
            var pid = r.peserta_id || r.peserta?.peserta_id;
            if (!pid) return;
            if (!pesertaMap[pid]) {
                pesertaMap[pid] = { nama: window.Dash.namaPeserta(r), nim: r.peserta?.nim || r.nim, bidang: r.peserta?.bidang_magang || r.peserta?.bidang || r.peserta?.divisi || '-', instansi: r.peserta?.nama_lembaga || r.peserta?.universitas || '-', foto: r.peserta?.foto_profil || r.foto_profil, stats: { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 }, id: pid };
            }
            var s = (r.status || '').toLowerCase();
            if (s === 'masuk' || s === 'hadir') pesertaMap[pid].stats.hadir++;
            else if (s === 'terlambat') pesertaMap[pid].stats.terlambat++;
            else if (s === 'izin') pesertaMap[pid].stats.izin++;
            else if (s === 'sakit') pesertaMap[pid].stats.sakit++;
            else if (s === 'alpa') pesertaMap[pid].stats.alpa++;
        });

        var search = state.search.toLowerCase();
        var list = Object.values(pesertaMap).filter(function(p) {
            return p.nama.toLowerCase().includes(search) || p.nim.toLowerCase().includes(search);
        });

        var paginated = getPaginatedList(list);

        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        document.getElementById('empty').classList.toggle('hidden', list.length > 0);

        paginated.forEach(function(p, i) {
            var totalHadir = p.stats.hadir + p.stats.terlambat;
            var totalAll = p.stats.hadir + p.stats.terlambat + p.stats.izin + p.stats.sakit + p.stats.alpa;
            var pct = totalAll ? Math.round((totalHadir / totalAll) * 100) : 0;
            var pctClass = pct >= 80 ? 'green' : (pct >= 60 ? 'amber' : 'red');
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2.5 pr-3">' + window.Dash.avatar(p.nama, p.foto, 'h-8 w-8') + '</td>'
                + '<td class="py-2.5 pr-3 font-medium">' + esc(p.nama) + '</td>'
                + '<td class="py-2.5 pr-3">' + esc(p.nim) + '</td>'
                + '<td class="py-2.5 pr-3">' + esc(p.bidang) + '</td>'
                + '<td class="py-2.5 pr-3 text-center">' + p.stats.hadir + '</td>'
                + '<td class="py-2.5 pr-3 text-center">' + p.stats.terlambat + '</td>'
                + '<td class="py-2.5 pr-3 text-center">' + p.stats.izin + '</td>'
                + '<td class="py-2.5 pr-3 text-center">' + p.stats.sakit + '</td>'
                + '<td class="py-2.5 pr-3 text-center">' + p.stats.alpa + '</td>'
                + '<td class="py-2.5 pr-3"><div class="w-full bg-slate-200 rounded-full h-2"><div class="h-2 rounded-full ' + window.Dash.badge(pctClass) + '" style="width:' + pct + '%"></div></div><span class="text-xs ml-1">' + pct + '%</span></td>'
                + '<td class="py-2.5"><button data-act="detail" data-id="' + p.id + '" class="rounded-md bg-blue-600 p-1.5 text-white hover:bg-blue-700" title="Detail"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button></td>';
            tbody.appendChild(tr);
        });

        renderPager();
    }

    function renderPager() {
        var info = document.getElementById('page-info');
        if (info && state.pagination) {
            var from = (state.page - 1) * state.perPage + 1;
            var to = Math.min(state.page * state.perPage, state.pagination.total);
            info.textContent = 'Menampilkan ' + from + '–' + to + ' dari ' + state.pagination.total + ' data';
        }

        var nums = document.getElementById('page-numbers');
        if (nums) {
            nums.innerHTML = '';
            var startPage = Math.max(1, state.page - 2);
            var endPage = Math.min(state.lastPage, startPage + 4);
            startPage = Math.max(1, endPage - 4);
            for (var p = startPage; p <= endPage; p++) {
                var btn = document.createElement('button');
                btn.textContent = p;
                btn.className = 'rounded-lg px-3 py-1.5 text-sm ' + (p === state.page ? 'bg-[#2563eb] font-semibold text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-50');
                btn.disabled = p === state.page;
                btn.onclick = function() { if (state.page !== p) { state.page = p; renderTable(cache); } };
                nums.appendChild(btn);
            }
        }

        var prev = document.getElementById('prev');
        if (prev) {
            prev.disabled = state.page <= 1;
            prev.onclick = function() { if (state.page > 1) { state.page--; renderTable(cache); } };
        }

        var next = document.getElementById('next');
        if (next) {
            next.disabled = state.page >= state.lastPage;
            next.onclick = function() { if (state.page < state.lastPage) { state.page++; renderTable(cache); } };
        }
    }

    async function populateDropdowns() {
        try {
            var json = await window.Dash.get('/api/admin/peserta?limit=500&page=1');
            var rows = (json.success && json.data) || [];

            var lembagaSet = new Set();
            var pesertaMap = new Map();
            rows.forEach(function(r) {
                var inst = r.nama_lembaga || r.universitas;
                if (inst) lembagaSet.add(inst);
                var pid = r.peserta_id || r.id;
                var nama = r.nama_lengkap || r.nama;
                var nim = r.nim || r.nim;
                if (pid && nama) pesertaMap.set(pid, { nama: nama, nim: nim, lembaga: inst || '' });
            });
            state.lembagaList = Array.from(lembagaSet).sort();
            state.pesertaList = Array.from(pesertaMap.entries()).map(function(e) { return { id: e[0], nama: e[1].nama, nim: e[1].nim, lembaga: e[1].lembaga }; }).sort(function(a, b) { return a.nama.localeCompare(b.nama); });

            var sl = document.getElementById('f-lembaga');
            if (sl) {
                var cur = sl.value;
                sl.innerHTML = '<option value="">Semua Lembaga</option>' + state.lembagaList.map(function(x) { return '<option value="' + esc(x) + '">' + esc(x) + '</option>'; }).join('');
                sl.value = cur;
            }
            renderPesertaDropdown();
        } catch (e) {
            console.error('[kabid-rekap] populateDropdowns error:', e);
        }
    }

    function renderPesertaDropdown() {
        var search = document.getElementById('f-peserta-search').value.toLowerCase();
        var lembaga = document.getElementById('f-lembaga').value;
        var filtered = state.pesertaList.filter(function(p) {
            var matchSearch = p.nama.toLowerCase().includes(search) || p.nim.toLowerCase().includes(search);
            var matchLembaga = !lembaga || p.lembaga === lembaga;
            return matchSearch && matchLembaga;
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
        dropdown.classList.toggle('hidden', filtered.length === 0 || !pesertaDropdownOpen);
    }

    async function showDetail(pesertaId) {
        var start = state.start, end = state.end;
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&peserta_id=' + pesertaId + '&limit=200');
        if (!json.success) {
            window.Absensi.toast('Gagal memuat data peserta', 'error');
            return;
        }
        var rows = (json.success && json.data) || [];
        if (!rows.length) {
            window.Absensi.toast('Tidak ada data presensi', 'error');
            return;
        }
        var r = rows[0];
        var nama = window.Dash.namaPeserta(r);
        var foto = r.peserta?.foto_profil || r.foto_profil;
        var bidang = r.peserta?.bidang_magang || r.peserta?.bidang || r.peserta?.divisi || '-';
        var nim = r.peserta?.nim || r.nim || '-';
        var instansi = r.peserta?.nama_lembaga || r.peserta?.universitas || '-';

        var stats = { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 };
        rows.forEach(function(x) {
            var s = (x.status || '').toLowerCase();
            if (s === 'masuk' || s === 'hadir') stats.hadir++;
            else if (s === 'terlambat') stats.terlambat++;
            else if (s === 'izin') stats.izin++;
            else if (s === 'sakit') stats.sakit++;
            else if (s === 'alpa') stats.alpa++;
        });

        var html = '<div class="mb-4 flex items-center gap-3 rounded-xl bg-slate-50 p-3">'
            + window.Dash.avatar(nama, foto, 'h-12 w-12')
            + '<div><p class="font-semibold text-slate-800">' + esc(nama) + '</p>'
            + '<p class="text-xs text-slate-500">' + esc(bidang) + ' • ' + esc(nim) + ' • ' + esc(instansi) + '</p></div></div>';

        var detailRows = [
            { label: 'Periode', value: window.Dash.fmtDate(start) + ' – ' + window.Dash.fmtDate(end) },
            { label: 'Hadir', value: stats.hadir },
            { label: 'Terlambat', value: stats.terlambat },
            { label: 'Izin', value: stats.izin },
            { label: 'Sakit', value: stats.sakit },
            { label: 'Tanpa Keterangan', value: stats.alpa },
        ];
        html += window.Dash.detailGrid(detailRows);

        html += '<div class="mt-2 rounded-lg bg-slate-50 p-3"><p class="text-xs font-semibold text-slate-500">Riwayat Presensi</p>';
        var tbodyHtml = '<table class="w-full text-xs mt-2"><thead><tr class="border-b text-left text-slate-500"><th class="py-1 pr-2">Tanggal</th><th class="py-1 pr-2">Masuk</th><th class="py-1 pr-2">Pulang</th><th class="py-1 pr-2">Status</th><th class="py-1">Keterangan</th></tr></thead><tbody class="divide-y divide-slate-100">';
        rows.forEach(function(x) {
            var st = (x.status || '').toLowerCase();
            tbodyHtml += '<tr><td class="py-1 pr-2">' + window.Dash.fmtDate(x.waktu_in) + '</td>'
                + '<td class="py-1 pr-2">' + window.Dash.fmtTime(x.waktu_in) + '</td>'
                + '<td class="py-1 pr-2">' + (x.waktu_out ? window.Dash.fmtTime(x.waktu_out) : '-') + '</td>'
                + '<td class="py-1 pr-2"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold ' + window.Dash.badge(st) + '">' + window.Dash.getStatusLabel(x.status) + '</span></td>'
                + '<td class="py-1">' + esc(x.catatan || '-') + '</td></tr>';
        });
        tbodyHtml += '</tbody></table>';
        html += tbodyHtml + '</div>';

        document.getElementById('detail-body').innerHTML = html;
        openModal('modal-detail');
    }

    document.getElementById('rows').addEventListener('click', function(e) {
        var b = e.target.closest('button[data-act]');
        if (b && b.dataset.act === 'detail') showDetail(b.dataset.id);
    });

    document.getElementById('detail-close').addEventListener('click', function() { closeModal('modal-detail'); });

    document.getElementById('f-apply').addEventListener('click', function() {
        state.start = document.getElementById('f-start').value;
        state.end = document.getElementById('f-end').value;
        state.lembaga = document.getElementById('f-lembaga').value;
        state.peserta = document.getElementById('f-peserta').value;
        state.page = 1;
        load();
    });

    document.getElementById('f-search-table').addEventListener('input', function(e) {
        state.search = e.target.value.trim();
        state.page = 1;
        renderTable(cache);
    });

    document.getElementById('f-lembaga').addEventListener('change', function() {
        renderPesertaDropdown();
    });

    var searchInput = document.getElementById('f-peserta-search');
    searchInput.addEventListener('focus', function() {
        pesertaDropdownOpen = true;
        renderPesertaDropdown();
    });
    searchInput.addEventListener('input', function() {
        pesertaDropdownOpen = true;
        renderPesertaDropdown();
    });
    searchInput.addEventListener('blur', function() {
        setTimeout(function() { pesertaDropdownOpen = false; renderPesertaDropdown(); }, 150);
    });

    document.getElementById('peserta-dropdown')?.addEventListener('click', function(e) {
        var btn = e.target.closest('button[data-id]');
        if (btn) {
            var id = btn.dataset.id;
            var p = state.pesertaList.find(function(x) { return x.id == id; });
            if (p) {
                searchInput.value = p.nama + ' (' + p.nim + ')';
                document.getElementById('f-peserta').value = id;
                renderPesertaDropdown();
            }
        }
    });

    document.getElementById('btn-pdf').addEventListener('click', function() {
        var start = state.start, end = state.end;
        var url = '/api/admin/presensi/laporan/pdf?start_date=' + start + '&end_date=' + end;
        if (state.lembaga) url += '&instansi=' + encodeURIComponent(state.lembaga);
        if (state.peserta) url += '&peserta_id=' + encodeURIComponent(state.peserta);
        window.open(url, '_blank');
    });

    document.getElementById('btn-excel').addEventListener('click', function() {
        var pesertaMap = {};
        cache.forEach(function(r) {
            var pid = r.peserta_id || r.peserta?.peserta_id;
            if (!pid) return;
            if (!pesertaMap[pid]) {
                pesertaMap[pid] = { nama: window.Dash.namaPeserta(r), nim: r.peserta?.nim || r.nim, bidang: r.peserta?.bidang_magang || r.peserta?.bidang || r.peserta?.divisi || '-', instansi: r.peserta?.nama_lembaga || r.peserta?.universitas || '-', stats: { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0 } };
            }
            var s = (r.status || '').toLowerCase();
            if (s === 'masuk' || s === 'hadir') pesertaMap[pid].stats.hadir++;
            else if (s === 'terlambat') pesertaMap[pid].stats.terlambat++;
            else if (s === 'izin') pesertaMap[pid].stats.izin++;
            else if (s === 'sakit') pesertaMap[pid].stats.sakit++;
            else if (s === 'alpa') pesertaMap[pid].stats.alpa++;
        });

        var search = state.search.toLowerCase();
        var rows = Object.values(pesertaMap).filter(function(p) {
            return p.nama.toLowerCase().includes(search) || p.nim.toLowerCase().includes(search);
        });

        var headers = ['Nama', 'NIM', 'Bidang', 'Lembaga', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Tanpa Ket.', '% Kehadiran'];
        var data = rows.map(function(p) {
            var totalHadir = p.stats.hadir + p.stats.terlambat;
            var totalAll = p.stats.hadir + p.stats.terlambat + p.stats.izin + p.stats.sakit + p.stats.alpa;
            var pct = totalAll ? Math.round((totalHadir / totalAll) * 100) + '%' : '0%';
            return [p.nama, p.nim, p.bidang, p.instansi, p.stats.hadir, p.stats.terlambat, p.stats.izin, p.stats.sakit, p.stats.alpa, pct];
        });
        window.Dash.toCSV('rekapitulasi-kabid.csv', headers, data);
        window.Absensi.toast('File Excel (CSV) diunduh.', 'success');
    });

    load();
})();