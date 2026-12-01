(function () {
    var user = window.Absensi.guard(['pembimbing']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (pembimbing)');

    async function load(search) {
        var q = '/api/admin/peserta?limit=50&page=1';
        if (search) q += '&search=' + encodeURIComponent(search);
        var json = await window.Dash.get(q);
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        var rows = (json.success && json.data) || [];
        document.getElementById('empty').classList.toggle('hidden', rows.length > 0);
        rows.forEach(function (r) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + (r.nama_lengkap || '-') + '</td>'
                + '<td class="py-2 pr-3">' + (r.nim || '-') + '</td>'
                + '<td class="py-2 pr-3">' + (r.jurusan || '-') + '</td>'
                + '<td class="py-2 pr-3">' + (r.bidang || r.divisi || '-') + '</td>'
                + '<td class="py-2 pr-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + (r.status || '-') + '</span></td>'
                + '<td class="py-2"><button data-id="' + r.id + '" class="rounded-lg border border-[#1e3a8a] px-3 py-1 text-xs font-semibold text-[#1e3a8a]">Lihat Detail</button></td>';
            tbody.appendChild(tr);
        });
    }

    async function detail(id) {
        var res = await window.Dash.get('/api/admin/peserta/' + encodeURIComponent(id));
        var box = document.getElementById('d-profile');
        if (!res.success) {
            if (box) box.innerHTML = '<p class="text-red-600">' + window.Dash.esc(window.Absensi.errorMessage(res, 'Gagal memuat data peserta.')) + '</p>';
            window.Absensi.toast(window.Absensi.errorMessage(res), 'error');
            return;
        }
        var r = res.data || {};
        var fotoProfil = r.foto_profil || (r.wajah && r.wajah.foto_wajah_depan);
        var html = window.Dash.detailHeader(r.nama_lengkap, fotoProfil, (r.status || '-') + ' • ' + (r.universitas || r.nama_lembaga || '-'));
        var rows = [
            { label: 'Nama', value: r.nama_lengkap },
            { label: 'NIM', value: r.nim },
            { label: 'NIK', value: r.nik_masked || r.nik },
            { label: 'Jenis Kelamin', value: r.jenis_kelamin },
            { label: 'Agama', value: r.agama },
            { label: 'TTL', value: [r.tempat_lahir, r.tanggal_lahir ? window.Dash.fmtDate(r.tanggal_lahir) : ''].filter(Boolean).join(', ') },
            { label: 'Alamat', value: r.alamat, wide: true },
            { label: 'Jurusan', value: r.jurusan },
            { label: 'Bidang', value: r.bidang || r.divisi },
            { label: 'Universitas', value: r.universitas },
            { label: 'Tgl Mulai', value: r.tanggal_mulai ? window.Dash.fmtDate(r.tanggal_mulai) : null },
            { label: 'Tgl Selesai', value: r.tanggal_selesai ? window.Dash.fmtDate(r.tanggal_selesai) : null },
            { label: 'Status', value: r.status },
            { label: 'Pembimbing Dinas', value: r.pembimbing_dinas && r.pembimbing_dinas.nama },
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
        if (box) box.innerHTML = html;

        var end = new Date().toISOString().slice(0, 10);
        var d = new Date();
        d.setDate(d.getDate() - 6);
        var start = d.toISOString().slice(0, 10);
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + start + '&end_date=' + end + '&limit=50&peserta_id=' + encodeURIComponent(id));
        var rows2 = (json.success && json.data) || [];
        var tbody = document.getElementById('d-rows');
        tbody.innerHTML = '';
        rows2.forEach(function (row) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3">' + window.Dash.fmtDate(row.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(row.waktu_in) + '</td>'
                + '<td class="py-2 pr-3">' + window.Dash.fmtTime(row.waktu_out) + '</td>'
                + '<td class="py-2"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(row.status) + '">' + (row.status || '-') + '</span></td>';
            tbody.appendChild(tr);
        });
        document.getElementById('list-view').classList.add('hidden');
        document.getElementById('detail-view').classList.remove('hidden');
    }

    document.getElementById('rows').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-id]');
        if (b) detail(b.dataset.id);
    });

    document.getElementById('btn-back').addEventListener('click', function () {
        document.getElementById('detail-view').classList.add('hidden');
        document.getElementById('list-view').classList.remove('hidden');
    });

    document.getElementById('f-apply').addEventListener('click', function () {
        load(document.getElementById('f-search').value.trim());
    });

    load('');
})();
