(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Absensi.profile(user);

    var BULAN_NAMA = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var now = new Date();
    var bulanNow = now.getMonth() + 1;
    var tahunNow = now.getFullYear();

    var state = {
        mode: 'bulan',
        pesertaId: null,
        peserta: null,
        pesertaList: [],
        bulan: bulanNow,
        tanggal: now.toISOString().slice(0, 10),
        tahunDisplay: tahunNow,
        pembuat: null,
        rows: [],
        summary: {},
        holidays: [],
    };

    var elPeserta = document.getElementById('f-peserta');
    var elMode = document.getElementById('f-mode');
    var elBulan = document.getElementById('f-bulan');
    var elTanggal = document.getElementById('f-tanggal');
    var elLblBulan = document.getElementById('lbl-bulan');
    var elLblTanggal = document.getElementById('lbl-tanggal');
    var elBtnTampilkan = document.getElementById('f-tampilkan');
    var elBtnPdf = document.getElementById('btn-print');
    var elBtnExcel = document.getElementById('btn-excel');
    var elError = document.getElementById('filter-error');
    var elPrintArea = document.getElementById('print-area');
    var elViewEmpty = document.getElementById('view-empty');
    var elPrintEmpty = document.getElementById('print-empty');
    var elRingkasan = document.getElementById('print-ringkasan');

    function showError(msg) {
        if (!msg) { elError.classList.add('hidden'); elError.textContent = ''; return; }
        elError.textContent = msg;
        elError.classList.remove('hidden');
    }

    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function fotoUrl(v) {
        return window.Absensi && window.Absensi.fotoUrl ? window.Absensi.fotoUrl(v) : (v || '');
    }

    function formatTanggal(iso) {
        if (!iso) return '-';
        var d = new Date(iso + 'T00:00:00');
        if (isNaN(d)) return '-';
        return String(d.getDate()).padStart(2, '0') + '/' +
            String(d.getMonth() + 1).padStart(2, '0') + '/' + d.getFullYear();
    }

    function formatTanggalIndo(iso) {
        if (!iso) return '-';
        var d = new Date(iso + 'T00:00:00');
        if (isNaN(d)) return '-';
        return String(d.getDate()).padStart(2, '0') + ' ' +
            BULAN_NAMA[d.getMonth()] + ' ' + d.getFullYear();
    }

    function formatWaktu(iso) {
        if (!iso) return '-';
        var d = new Date(iso);
        if (isNaN(d)) return '-';
        return String(d.getHours()).padStart(2, '0') + ':' +
            String(d.getMinutes()).padStart(2, '0');
    }

    function statusLabel(row) {
        var ctm = String(row.catatan_masuk || row.catatan || '');
        if (ctm.indexOf('IZIN|') === 0) return 'Izin';
        if (ctm.indexOf('SAKIT|') === 0) return 'Sakit';
        if (ctm.indexOf('ALPA|') === 0) return 'Alpa';
        if (row.is_terlambat === true || row.status === 'terlambat' || ctm.indexOf('Terlambat') === 0) return 'Terlambat';
        if (row.status === 'masuk' || row.status === 'keluar') {
            if (row.waktu_out == null) return 'Belum Check-out';
            return 'Hadir';
        }
        if (row.status === 'IZIN') return 'Izin';
        if (row.status === 'SAKIT') return 'Sakit';
        if (row.status === 'ALPA') return 'Alpa';
        return '-';
    }

    function statusValue(row) {
        var ctm = String(row.catatan_masuk || row.catatan || '');
        if (ctm.indexOf('IZIN|') === 0) return 'izin';
        if (ctm.indexOf('SAKIT|') === 0) return 'sakit';
        if (ctm.indexOf('ALPA|') === 0) return 'alpa';
        if (row.is_terlambat === true || row.status === 'terlambat' || ctm.indexOf('Terlambat') === 0) return 'terlambat';
        if (row.status === 'masuk' || row.status === 'keluar') {
            if (row.waktu_out == null) return 'hadir';
            return 'hadir';
        }
        if (row.status === 'IZIN') return 'izin';
        if (row.status === 'SAKIT') return 'sakit';
        if (row.status === 'ALPA') return 'alpa';
        return 'hadir';
    }

    function isLibur(tgl) {
        if (!tgl) return false;
        var d = new Date(tgl + 'T00:00:00');
        if (isNaN(d)) return false;
        var hari = d.getDay(); // 0=Minggu, 6=Sabtu
        if (hari === 0 || hari === 6) return true;
        // Cek hari libur dari state.holidays
        var libur = state.holidays.find(function (h) {
            return h.tanggal === tgl;
        });
        return !!libur;
    }

    function keteranganLabel(row) {
        var ctm = String(row.catatan_masuk || row.catatan || '');
        if (ctm) {
            var parts = ctm.split('|');
            var jenis = parts[0];
            var st = parts[1];
            var k = parts[2];
            var mapJenis = { IZIN: 'Izin', SAKIT: 'Sakit', ALPA: 'Tidak hadir tanpa keterangan' };
            var mapSt = { Menunggu: 'menunggu persetujuan', Disetujui: 'disetujui', Ditolak: 'ditolak' };
            var ket = mapJenis[jenis] || jenis;
            if (st && mapSt[st]) ket += ' (' + mapSt[st] + ')';
            if (k && k !== '-') ket += ': ' + k;
            return ket || '-';
        }
        var status = statusLabel(row);
        if (status === 'Hadir') return 'Hadir tepat waktu';
        if (status === 'Terlambat') return 'Terlambat masuk';
        if (status === 'Belum Check-out') return 'Belum melakukan check-out';
        if (status === 'Izin') return 'Izin';
        if (status === 'Sakit') return 'Sakit';
        if (status === 'Alpa') return 'Tidak hadir tanpa keterangan';
        return '-';
    }

    function pembimbingLabel() {
        var p = state.peserta && state.peserta.pembimbing ? state.peserta.pembimbing : null;
        if (!p) return '-';
        return p.nama_lengkap || p.username || '-';
    }

    function pembimbingNip() {
        var p = state.peserta && state.peserta.pembimbing ? state.peserta.pembimbing : null;
        if (!p || !p.pegawai) return '-';
        return p.pegawai.nip || '-';
    }

    function formatNamaBulan(b) { return BULAN_NAMA[b - 1]; }

    function generateBulanOptions() {
        var opts = '';
        for (var b = 1; b <= 12; b++) {
            opts += '<option value="' + b + '" ' + (b === state.bulan ? 'selected' : '') + '>' + formatNamaBulan(b) + '</option>';
        }
        return opts;
    }

    async function loadPeserta() {
        console.log('[loadPeserta] mulai memuat daftar peserta');
        try {
            var json = await window.Dash.get('/api/admin/peserta?limit=1000&page=1');
            console.log('[loadPeserta] response=', json);
            var items = (json.success && json.data) || [];
            state.pesertaList = items;
            elPeserta.innerHTML = '<option value="">-- Pilih Peserta Magang --</option>' +
                items.map(function (p) {
                    return '<option value="' + escapeHtml(p.id || p.peserta_id) + '">' +
                        escapeHtml(p.nama_lengkap || p.nama || '-') + ' (' + escapeHtml(p.nim || '-') + ')' +
                        '</option>';
                }).join('');
            console.log('[loadPeserta] jumlah peserta=', items.length);
        } catch (e) {
            console.error('[loadPeserta] error=', e);
            showError('Gagal memuat daftar peserta.');
        }
    }

    async function loadPembuat() {
        try {
            var json = await window.Dash.get('/api/auth/me');
            if (json.success && json.data) {
                state.pembuat = json.data;
                var nip = '-';
                if (state.pembuat.pegawai && state.pembuat.pegawai.nip) nip = state.pembuat.pegawai.nip;
                document.getElementById('ttd-pembuat-nama') && (document.getElementById('ttd-pembuat-nama').textContent = state.pembuat.nama_lengkap || state.pembuat.username || '-');
            }
        } catch (e) {}
    }

    function setModeUI() {
        var isBulan = state.mode === 'bulan';
        elLblBulan.classList.toggle('hidden', !isBulan);
        elBulan.classList.toggle('hidden', !isBulan);
        elLblTanggal.classList.toggle('hidden', isBulan);
        elTanggal.classList.toggle('hidden', isBulan);
    }

    async function loadData() {
        console.log('[loadData] mulai, pesertaId=', state.pesertaId, 'mode=', state.mode, 'bulan=', state.bulan, 'tanggal=', state.tanggal);
        if (!state.pesertaId) {
            showError('Pilih peserta magang terlebih dahulu.');
            elViewEmpty.classList.remove('hidden');
            elPrintArea.classList.add('hidden');
            elBtnPdf.disabled = true;
            elBtnExcel.disabled = true;
            return;
        }
        showError();
        elViewEmpty.classList.add('hidden');
        elBtnPdf.disabled = true;
        elBtnExcel.disabled = true;

        var url;
        var metaKey = null;
        if (state.mode === 'bulan') {
            url = '/api/admin/presensi/laporan?peserta_id=' + state.pesertaId +
                '&bulan=' + state.bulan;
            metaKey = 'bulan';
        } else {
            url = '/api/admin/presensi/laporan?tanggal=' + state.tanggal +
                '&peserta_id=' + state.pesertaId;
            metaKey = 'tanggal';
        }

        console.log('[loadData] URL=', url);

        try {
            var json = await window.Dash.get(url);
            console.log('[loadData] response=', json);
            if (!json.success) {
                showError(json.error && json.error.message ? json.error.message : 'Gagal memuat laporan.');
                elPrintArea.classList.add('hidden');
                return;
            }

            state.rows = json.data || [];
            state.summary = json.summary || {};
            state.holidays = json.holidays || [];
            var meta = json.meta || {};

            // Ambil objek peserta lengkap dari list untuk identitas.
            var pesObj = null;
            if (state.pesertaList.length) {
                pesObj = state.pesertaList.find(function (p) {
                    return (p.id || p.peserta_id) == state.pesertaId;
                }) || null;
            }
            if (meta.peserta) {
                state.peserta = meta.peserta;
            } else if (pesObj) {
                state.peserta = pesObj;
            }

            if (state.peserta) {
                var pemb = pembimbingLabel();
                document.getElementById('ttd-pembimbing-nama').textContent = pemb;
                var nip = pembimbingNip();
                document.getElementById('ttd-pembimbing-nip').textContent = nip === '-' ? 'NIP. Belum tersedia' : 'NIP. ' + nip;
                if (pemb === '-') {
                    document.getElementById('ttd-pembimbing-nama').textContent = 'Belum ditetapkan';
                    document.getElementById('ttd-pembimbing-nip').textContent = 'NIP. -';
                }
            }

            // Periode tampilan
            if (state.mode === 'bulan') {
                state.tahunDisplay = meta.tahun || tahunNow;
                document.getElementById('print-subtitle').textContent = 'Peserta Magang Bidang ' + (state.peserta ? (state.peserta.bidang_magang || '-') : '-');
                document.getElementById('print-periode').textContent = formatNamaBulan(state.bulan) + ' ' + state.tahunDisplay;
            } else {
                document.getElementById('print-subtitle').textContent = 'Peserta Magang Bidang ' + (state.peserta ? (state.peserta.bidang_magang || '-') : '-');
                document.getElementById('print-periode').textContent = formatTanggalIndo(state.tanggal);
            }

            renderTabel();
            renderRingkasan();

            elPrintArea.classList.remove('hidden');
            elBtnPdf.disabled = false;
            elBtnExcel.disabled = false;
            console.log('[loadData] selesai, rows=', state.rows.length);
        } catch (e) {
            console.error('[loadData] error=', e);
            showError('Gagal memuat laporan: ' + (e.message || 'terjadi kesalahan'));
            elPrintArea.classList.add('hidden');
        }
    }

    function statusBadgeClass(status) {
        var s = String(status || '').toLowerCase();
        var map = {
            hadir: 'bg-emerald-100 text-emerald-700',
            terlambat: 'bg-amber-100 text-amber-700',
            izin: 'bg-sky-100 text-sky-700',
            sakit: 'bg-rose-100 text-rose-700',
            alpa: 'bg-red-100 text-red-700',
            'belum check-out': 'bg-slate-100 text-slate-600'
        };
        return map[s] || 'bg-slate-100 text-slate-600';
    }

    function renderTabel() {
        var tbody = document.getElementById('print-rows');
        tbody.innerHTML = '';
        if (!state.rows.length) {
            elPrintEmpty.classList.remove('hidden');
            elRingkasan.classList.add('hidden');
            return;
        }
        elPrintEmpty.classList.add('hidden');
        elRingkasan.classList.remove('hidden');

        state.rows.forEach(function (row, i) {
            var tr = document.createElement('tr');
            var statusVal = statusValue(row);
            var statusLbl = statusLabel(row);
            var libur = isLibur(row.tanggal);
            var hasRecord = row.id && row.sumber !== 'alpa';
            var canEdit = hasRecord || (row.peserta_id && row.tanggal);
            var disabledAttr = (!canEdit || libur) ? 'disabled' : '';
            var disabledCls = (!canEdit || libur) ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : '';
            var statusHtml = '<select class="status-edit text-xs border border-slate-300 rounded px-1 py-0.5 focus:ring-1 focus:ring-[#1e3a8a] ' + disabledCls + '" ' +
                'data-id="' + escapeHtml(row.id || '') + '" ' +
                'data-peserta-id="' + escapeHtml(row.peserta_id || '') + '" ' +
                'data-tanggal="' + escapeHtml(row.tanggal || '') + '" ' +
                disabledAttr +
                '>' +
                '<option value="hadir" ' + (statusVal === 'hadir' ? 'selected' : '') + '>Hadir</option>' +
                '<option value="terlambat" ' + (statusVal === 'terlambat' ? 'selected' : '') + '>Terlambat</option>' +
                '<option value="izin" ' + (statusVal === 'izin' ? 'selected' : '') + '>Izin</option>' +
                '<option value="sakit" ' + (statusVal === 'sakit' ? 'selected' : '') + '>Sakit</option>' +
                '<option value="alpa" ' + (statusVal === 'alpa' ? 'selected' : '') + '>Alpa</option>' +
                '</select>' +
                (libur ? '<span class="text-[10px] text-slate-400 block mt-0.5">Libur</span>' : '');

            tr.innerHTML =
                '<td class="py-1.5 px-2 border-b border-black/30 text-center text-xs">' + (i + 1) + '</td>' +
                '<td class="py-1.5 px-2 border-b border-black/30 text-xs">' + escapeHtml(state.peserta ? (state.peserta.nama_lengkap || state.peserta.nama || '-') : '-') + '</td>' +
                '<td class="py-1.5 px-2 border-b border-black/30 text-xs">' + escapeHtml(formatTanggal(row.tanggal)) + '</td>' +
                '<td class="py-1.5 px-2 border-b border-black/30 text-xs">' + escapeHtml(formatWaktu(row.waktu_in)) + '</td>' +
                '<td class="py-1.5 px-2 border-b border-black/30 text-xs">' + escapeHtml(formatWaktu(row.waktu_out)) + '</td>' +
                '<td class="py-1.5 px-2 border-b border-black/30 text-xs">' + statusHtml + '</td>' +
                '<td class="py-1.5 px-2 border-b border-black/30 text-xs">' + escapeHtml(keteranganLabel(row)) + '</td>';
            tbody.appendChild(tr);
        });

        // Event listener edit status
        tbody.querySelectorAll('select.status-edit').forEach(function (sel) {
            sel.addEventListener('change', function () {
                var id = sel.getAttribute('data-id');
                var pesertaId = sel.getAttribute('data-peserta-id');
                var tanggal = sel.getAttribute('data-tanggal');
                var newStatus = sel.value;
                updateStatus(id, newStatus, sel, pesertaId, tanggal);
            });
        });
    }

    async function updateStatus(id, newStatus, selEl, pesertaId, tanggal) {
        var original = selEl.value;
        selEl.setAttribute('data-original', original);
        // Cek apakah baris ini adalah hari libur (Sabtu/Minggu/libur)
        var row = state.rows.find(function (r) { return String(r.id || '') === String(id); });
        if (row && isLibur(row.tanggal)) {
            showError('Tidak dapat mengubah status pada hari Sabtu, Minggu, atau hari libur.');
            selEl.value = original;
            return;
        }
        // Tidak ada id presensi dan tidak ada identitas peserta+tanggal untuk koreksi
        if (!id && (!pesertaId || !tanggal)) {
            showError('Tidak dapat mengubah status pada baris yang tidak memiliki data presensi.');
            selEl.value = original;
            return;
        }
        try {
            var formData = new URLSearchParams();
            formData.append('status', newStatus);
            if (pesertaId) formData.append('peserta_id', pesertaId);
            if (tanggal) formData.append('tanggal', tanggal);
            var urlId = id || '0';
            var res = await fetch('/api/admin/presensi/' + urlId + '/status', {
                method: 'PUT',
                headers: window.Absensi.headers(),
                body: formData,
            });
            var json = await res.json().catch(function () { return {}; });
            if (!res.ok || !json.success) {
                showError(json.error && json.error.message ? json.error.message : 'Gagal mengubah status.');
                selEl.value = original;
                return;
            }
            window.Absensi.toast('Status berhasil diubah.', 'success');
            // Refresh data untuk menampilkan ulang rekapitulasi.
            loadData();
        } catch (e) {
            showError('Gagal mengubah status: ' + (e.message || 'terjadi kesalahan'));
            selEl.value = original;
        }
    }

    function renderRingkasan() {
        var s = state.summary;
        var hadir = s.hadir !== undefined ? s.hadir : state.rows.filter(function (r) { return statusLabel(r) === 'Hadir'; }).length;
        var sakit = s.sakit !== undefined ? s.sakit : state.rows.filter(function (r) { return statusLabel(r) === 'Sakit'; }).length;
        var izin = s.izin !== undefined ? s.izin : state.rows.filter(function (r) { return statusLabel(r) === 'Izin'; }).length;
        var alpa = s.alpa !== undefined ? s.alpa : state.rows.filter(function (r) { return statusLabel(r) === 'Alpa'; }).length;
        document.getElementById('rekap-jumlah-kehadiran').textContent = hadir;
        document.getElementById('rekap-sakit').textContent = sakit;
        document.getElementById('rekap-izin').textContent = izin;
        document.getElementById('rekap-alpa').textContent = alpa;
    }

    function tanggalCetak() {
        var d = new Date();
        return String(d.getDate()).padStart(2, '0') + ' ' +
            BULAN_NAMA[d.getMonth()] + ' ' + d.getFullYear();
    }

    function sanitizeFilename(s) {
        return String(s || '').replace(/[^a-zA-Z0-9 _-]/g, '_').replace(/\s+/g, '_');
    }

    async function unduhPdf() {
        console.log('[unduhPdf] dipanggil, pesertaId=', state.pesertaId, 'disabled=', elBtnPdf.disabled);
        if (elBtnPdf.disabled) {
            showError('Pilih peserta dan tampilkan data terlebih dahulu.');
            return;
        }
        if (!state.pesertaId) {
            showError('Pilih peserta magang, bulan, dan tahun terlebih dahulu.');
            return;
        }
        showError();
        var url = '/api/admin/presensi/laporan/pdf?peserta_id=' + state.pesertaId +
            '&bulan=' + state.bulan;
        if (state.tahunDisplay) url += '&tahun=' + state.tahunDisplay;

        try {
            var res = await fetch(url, { headers: window.Absensi.headers() });
            var ct = res.headers.get('content-type') || '';
            if (!res.ok || ct.indexOf('application/json') !== -1) {
                var json = await res.json().catch(function () { return {}; });
                showError((json.error && json.error.message) || 'Gagal mengunduh PDF: server merespons dengan status ' + res.status + '.');
                return;
            }
            var blob = await res.blob();
            var urlBlob = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = urlBlob;
            var cd = res.headers.get('content-disposition') || '';
            var fname = 'Rekapitulasi_Presensi.pdf';
            var m = cd.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
            if (m) fname = m[1].replace(/['"]/g, '');
            a.download = fname;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(urlBlob);
        } catch (e) {
            showError('Gagal mengunduh PDF: ' + (e.message || 'terjadi kesalahan'));
        }
    }

    function unduhExcel() {
        if (!state.rows.length) {
            showError('Tidak ada data untuk diekspor ke Excel.');
            return;
        }
        var pes = state.peserta || {};
        var namaFile = 'Rekapitulasi_Presensi_' + sanitizeFilename(pes.nama_lengkap || pes.nama || 'peserta') +
            '_' + (state.mode === 'bulan' ? (formatNamaBulan(state.bulan) + '_' + state.tahunDisplay) : formatTanggal(state.tanggal).replace(/\//g, '-')) + '.xlsx';

        var headers = ['No', 'Nama', 'Tanggal', 'Masuk', 'Keluar', 'Status', 'Keterangan'];
        var rows = state.rows.map(function (r, i) {
            return [
                i + 1,
                pes.nama_lengkap || pes.nama || '-',
                formatTanggal(r.tanggal),
                formatWaktu(r.waktu_in),
                formatWaktu(r.waktu_out),
                statusLabel(r),
                keteranganLabel(r)
            ];
        });

        var wb = XLSX.utils.book_new();
        var ws = XLSX.utils.aoa_to_sheet([headers].concat(rows));
        var widths = [6, 30, 14, 10, 10, 16, 34];
        ws['!cols'] = widths.map(function (w) { return { wch: w }; });
        XLSX.utils.book_append_sheet(wb, ws, 'Rekapitulasi');

        var identRows = [
            ['IDENTITAS PESERTA', ''],
            ['Nama Peserta', pes.nama_lengkap || pes.nama || '-'],
            ['NIM/NISN', pes.nim || '-'],
            ['Lembaga Pendidikan', pes.nama_lembaga || '-'],
            ['Jurusan', pes.program_studi || pes.jurusan || '-'],
            ['Pembimbing', pembimbingLabel()],
            ['Periode', (state.mode === 'bulan' ? (formatNamaBulan(state.bulan) + ' ' + state.tahunDisplay) : formatTanggalIndo(state.tanggal))],
            [''],
            ['REKAPITULASI KEHADIRAN', ''],
            ['Jumlah Kehadiran', document.getElementById('rekap-jumlah-kehadiran').textContent],
            ['Sakit', document.getElementById('rekap-sakit').textContent],
            ['Izin', document.getElementById('rekap-izin').textContent],
            ['Alpa', document.getElementById('rekap-alpa').textContent],
            [''],
            ['TANDA TANGAN', ''],
            ['Kepala Bidang', 'Fesrianevalda, ST,M.Cs (NIP. 198302172006041004)'],
            ['Pembimbing', pembimbingLabel()],
            ['Tanggal Cetak', tanggalCetak()]
        ];
        var ws2 = XLSX.utils.aoa_to_sheet(identRows);
        ws2['!cols'] = [{ wch: 34 }, { wch: 60 }];
        XLSX.utils.book_append_sheet(wb, ws2, 'Identitas');

        XLSX.writeFile(wb, namaFile);
        window.Absensi.toast('File Excel (XLSX) diunduh.', 'success');
    }

    elPeserta.addEventListener('change', function () {
        var v = elPeserta.value;
        state.pesertaId = v ? parseInt(v, 10) : null;
        state.peserta = null;
        elPrintArea.classList.add('hidden');
        elViewEmpty.classList.remove('hidden');
        elBtnPdf.disabled = true;
        elBtnExcel.disabled = true;
        showError();
    });

    elMode.addEventListener('change', function () {
        state.mode = elMode.value;
        setModeUI();
        elPrintArea.classList.add('hidden');
        elViewEmpty.classList.remove('hidden');
        elBtnPdf.disabled = true;
        elBtnExcel.disabled = true;
        showError();
    });

    elBulan.addEventListener('change', function () { state.bulan = parseInt(elBulan.value, 10); });
    elTanggal.addEventListener('change', function () { state.tanggal = elTanggal.value; });

    elBtnTampilkan.addEventListener('click', loadData);
    elBtnPdf.addEventListener('click', unduhPdf);
    elBtnExcel.addEventListener('click', unduhExcel);

    // Inisialisasi
    elBulan.innerHTML = generateBulanOptions();
    setModeUI();
    document.getElementById('ttd-tanggal-cetak').textContent = tanggalCetak();
    loadPeserta();
    loadPembuat();
    elViewEmpty.classList.remove('hidden');
    elPrintArea.classList.add('hidden');
})();
