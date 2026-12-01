(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Absensi.profile(user);

    var state = { page: 1, lastPage: 1, status: '', instansi: '', cache: [], all: [], pagination: null, pushLate: false };

    (function pushFlag() {
        try {
            var h = (window.Absensi && window.Absensi.headers) ? window.Absensi.headers() : {};
            fetch('/api/settings', { headers: h, cache: 'no-store' }).then(function (r) {
                return r.json().catch(function () { return {}; });
            }).then(function (json) {
                var s = (json.success && json.data) || {};
                state.pushLate = s['notif.push_terlambat'] === '1';
                render();
            }).catch(function () {});
        } catch (e) {}
    })();

    function range() {
        var t = new Date().toISOString().slice(0, 10);
        var s = document.getElementById('f-start').value || t;
        var e = document.getElementById('f-end').value || t;
        document.getElementById('f-start').value = s;
        document.getElementById('f-end').value = e;
        return { start: s, end: e };
    }

    function statusLabel(r) {
        var cat = String(r.catatan || '');
        if (cat.indexOf('IZIN|') === 0) return 'Izin';
        if (cat.indexOf('SAKIT|') === 0) return 'Sakit';
        if (cat.indexOf('ALPA|') === 0) return 'Alpa';
        if (r.status === 'masuk') return 'Hadir';
        if (r.status === 'terlambat') return 'Terlambat';
        if (r.status === 'keluar') return 'Keluar';
        return r.status || '-';
    }

    async function fetchAll() {
        var r = range();
        var q = '/api/admin/presensi/laporan?start_date=' + r.start + '&end_date=' + r.end;
        if (state.status) q += '&status=' + encodeURIComponent(state.status);
        if (state.instansi) q += '&instansi=' + encodeURIComponent(state.instansi);
        // Semua baris rentang tanggal diambil (dibatasi 500 per permintaan API), karena
        // daftar ini ditampilkan pada satu halaman tanpa berpindah halaman.
        var rows = [];
        for (var page = 1; page <= 40; page++) {
            var json = await window.Dash.get(q + '&limit=500&page=' + page);
            var data = (json.success && json.data) || [];
            rows = rows.concat(data);
            var total = Number((json.pagination && json.pagination.total) || rows.length);
            if (data.length === 0 || rows.length >= total) break;
        }
        state.all = rows;
    }

    // Nomor urut dimulai lagi dari 1 setiap ganti tanggal, mengikuti urutan baris yang tampil
    // (waktu_in terbaru lebih dulu) dan mengikuti tanggal yang ditampilkan kolom Tanggal.
    function nomorPerHari() {
        var hitung = {};
        return state.all.map(function (r) {
            var hari = window.Dash.fmtDate(r.waktu_in);
            hitung[hari] = (hitung[hari] || 0) + 1;
            return hitung[hari];
        });
    }

    function render() {
        var nomor = nomorPerHari();
        var slice = state.all;
        state.cache = slice;
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var instSet = {};
        state.all.forEach(function (x) {
            var ins = (x.peserta && (x.peserta.universitas || x.peserta.nama_lembaga)) || '';
            if (ins) instSet[ins] = 1;
        });
        var sel = document.getElementById('f-instansi');
        if (sel) {
            var cur = state.instansi;
            sel.innerHTML = '<option value="">Semua Instansi</option>' + Object.keys(instSet).map(function (x) { return '<option value="' + window.Dash.esc(x) + '">' + window.Dash.esc(x) + '</option>'; }).join('');
            sel.value = cur;
        }
        slice.forEach(function (r, i) {
            var no = nomor[i];
            var tr = document.createElement('tr');
            if (state.pushLate && r.status === 'terlambat') tr.className = 'bg-amber-50 ring-1 ring-amber-200';
            tr.innerHTML = '<td class="py-2 pr-3">' + no + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.avatar(window.Dash.namaPeserta(r), window.Dash.fotoPeserta(r)) + '</td>'
                + '<td class="py-2 pr-3 font-medium">' + window.Dash.esc(window.Dash.namaPeserta(r)) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.esc(window.Dash.nimPeserta(r)) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtDate(r.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(r.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(r.waktu_out) + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(statusLabel(r)) + '">' + window.Dash.esc(statusLabel(r)) + '</span></td>'
                + '<td class="py-2">' + window.Dash.esc((r.catatan_masuk || r.catatan || '-') + (r.catatan_keluar ? ' | ' + r.catatan_keluar : '')) + '</td>';
            tbody.appendChild(tr);
        });
        document.getElementById('empty').classList.toggle('hidden', slice.length > 0);
        var info = document.getElementById('page-info');
        if (info) info.textContent = 'Total ' + slice.length + ' baris tampil di halaman ini';
    }

    async function load() {
        await fetchAll();
        state.page = 1;
        render();
    }

    document.getElementById('f-apply').addEventListener('click', function () {
        state.status = document.getElementById('f-status').value;
        state.instansi = document.getElementById('f-instansi').value;
        load();
    });

    document.getElementById('btn-export').addEventListener('click', function () {
        var r = range();
        var nomor = nomorPerHari();
        window.Dash.toCSV('presensi-' + r.start + '-' + r.end + '.csv',
            ['No', 'Nama', 'NIM', 'Tanggal', 'Check-in', 'Check-out', 'Status', 'Keterangan'],
            state.all.map(function (x, i) {
                return [nomor[i], window.Dash.namaPeserta(x), window.Dash.nimPeserta(x), window.Dash.fmtDate(x.waktu_in), x.waktu_in || '', x.waktu_out || '', statusLabel(x), x.catatan || ''];
            }));
        window.Absensi.toast('File Export (CSV) diunduh.', 'success');
    });

    load();
})();
