(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;

    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var state = {
        page: 1,
        lastPage: 1,
        perPage: 10,
        total: 0,
        search: '',
        status: '',
        instansi: '',
        pagination: null,
        instansiList: []
    };

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDate(date) {
        return date ? window.Dash.fmtDate(date) : '-';
    }

    function dateForApi(date) {
        var parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).formatToParts(date);

        var values = {};

        parts.forEach(function (part) {
            values[part.type] = part.value;
        });

        return values.year + '-' + values.month + '-' + values.day;
    }

    function statusLabel(status) {
        var labels = {
            aktif: 'Aktif',
            nonaktif: 'Tidak Aktif',
            selesai: 'Selesai',
            masuk: 'Hadir',
            hadir: 'Hadir',
            keluar: 'Sudah Pulang',
            terlambat: 'Terlambat',
            izin: 'Izin',
            sakit: 'Sakit',
            alpa: 'Tanpa Keterangan'
        };

        return labels[String(status || '').toLowerCase()]
            || status || '-';
    }

    function badge(status, label) {
        return '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold '
            + esc(window.Dash.badge(status)) + '">'
            + esc(label || statusLabel(status))
            + '</span>';
    }

    function openModal(id) {
        var modal = document.getElementById(id);

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeModal(id) {
        var modal = document.getElementById(id);

        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function showTableMessage(message) {
        var tbody = document.getElementById('rows');

        if (tbody) {
            tbody.innerHTML =
                '<tr><td colspan="9" class="py-6 text-center text-slate-500">'
                + esc(message) + '</td></tr>';
        }
    }

    function updateInstansi(rows) {
        rows.forEach(function (r) {
            var name = r.universitas || r.nama_lembaga || '';

            if (
                typeof name === 'string' &&
                name &&
                state.instansiList.indexOf(name) === -1
            ) {
                state.instansiList.push(name);
            }
        });

        var sel = document.getElementById('f-instansi');

        if (!sel) return;

        var current = state.instansi;

        sel.innerHTML = '<option value="">Semua Instansi</option>';

        state.instansiList.sort().forEach(function (name) {
            var option = document.createElement('option');

            option.value = name;
            option.textContent = name;

            sel.appendChild(option);
        });

        sel.value = current;
    }

    async function load() {
        try {
            showTableMessage('Memuat data peserta...');

            var q = '/api/admin/peserta?limit=10&page=' + state.page;

            if (state.search) {
                q += '&search=' + encodeURIComponent(state.search);
            }

            if (state.status) {
                q += '&status=' + encodeURIComponent(state.status);
            }

            if (state.instansi) {
                q += '&instansi=' + encodeURIComponent(state.instansi);
            }

            var json = await window.Dash.get(q);

            if (!json.success) {
                throw new Error(
                    json.error?.message || 'Gagal memuat data peserta'
                );
            }

            if (!Array.isArray(json.data)) {
                throw new Error('Format data peserta tidak sesuai');
            }

            var rows = json.data;
            var tbody = document.getElementById('rows');
            var empty = document.getElementById('empty');

            tbody.innerHTML = '';

            if (empty) {
                empty.classList.toggle('hidden', rows.length > 0);
            }

            updateInstansi(rows);

            rows.forEach(function (r, i) {
                var tr = document.createElement('tr');

                var no = (state.page - 1) * 10 + i + 1;

                var instansi =
                    r.universitas || r.nama_lembaga || '-';

                var periode =
                    formatDate(r.tanggal_mulai || r.periode_mulai)
                    + ' – '
                    + formatDate(r.tanggal_selesai || r.periode_selesai);

                var syncTxt =
                    r.identitas?.status_sync || 'menunggu';

                var syncLabel = syncTxt === 'berhasil'
                    ? 'Terminal OK'
                    : syncTxt === 'gagal'
                        ? 'Gagal'
                        : 'Perlu sinkron';

                var aksi = `
                    <button
                        data-act="detail"
                        data-id="${esc(r.id)}"
                        title="Lihat Detail"
                        class="rounded-md bg-blue-600 p-1.5 text-white hover:bg-blue-700">
                        <svg class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                `;

                tr.innerHTML = `
                    <td class="py-3 pr-3">${no}</td>

                    <td class="py-3 pr-3">
                        ${window.Dash.avatar(
                            r.nama_lengkap,
                            r.foto_profil
                        )}
                    </td>

                    <td class="py-3 pr-3 font-medium">
                        ${esc(r.nama_lengkap || '-')}
                    </td>

                    <td class="py-3 pr-3">
                        ${esc(r.nim || '-')}
                    </td>

                    <td class="py-3 pr-3">
                        ${esc(instansi)}
                    </td>

                    <td class="py-3 pr-3 text-xs">
                        ${esc(periode)}
                    </td>

                    <td class="py-3 pr-3">
                        ${badge(r.status)}
                    </td>

                    <td class="py-3 pr-3">
                        ${badge(syncTxt, syncLabel)}
                    </td>

                    <td class="py-3">
                        ${aksi}
                    </td>
                `;

                tbody.appendChild(tr);
            });

            state.pagination = json.pagination || {};

            state.page = Number(
                state.pagination.current_page || 1
            );

            state.lastPage = Number(
                state.pagination.last_page || 1
            );

            state.perPage = Number(
                state.pagination.per_page || 10
            );

            state.total = Number(
                state.pagination.total ?? rows.length
            );

            window.Dash.pager(state, load);

        } catch (error) {
            console.error('[kabid-peserta] load:', error);

            var empty = document.getElementById('empty');

            if (empty) {
                empty.classList.add('hidden');
            }

            showTableMessage(
                'Gagal memuat data: ' + error.message
            );
        }
    }

    function detailItem(label, value) {
        return `
            <div class="rounded-lg border border-slate-200 p-3">
                <div class="text-xs text-slate-500">
                    ${esc(label)}
                </div>
                <div class="mt-1 font-medium text-slate-800">
                    ${esc(value || '-')}
                </div>
            </div>
        `;
    }

    async function showDetail(id) {
        var body = document.getElementById('detail-body');

        if (!body) return;

        body.textContent = 'Memuat detail peserta...';

        openModal('modal-detail');

        try {
            var res = await window.Dash.get(
                '/api/admin/peserta/' + encodeURIComponent(id)
            );

            if (!res.success || !res.data) {
                throw new Error(
                    res.error?.message || 'Gagal memuat detail peserta'
                );
            }

            var r = res.data;

            var html = `
                <div class="mb-4 flex items-center gap-3
                    rounded-xl bg-slate-50 p-4">

                    ${window.Dash.avatar(
                        r.nama_lengkap,
                        r.foto_profil
                    )}

                    <div>
                        <p class="font-semibold text-slate-800">
                            ${esc(r.nama_lengkap)}
                        </p>

                        <p class="text-xs text-slate-500">
                            ${esc(r.universitas || r.nama_lembaga || '-')}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            `;

            html += detailItem('NIM/ID', r.nim);
            html += detailItem('NIK (Disamarkan)', r.nik_masked);
            html += detailItem('Jurusan', r.jurusan);

            html += detailItem(
                'Bidang Magang',
                r.bidang_magang || r.bidang || r.divisi
            );

            html += detailItem(
                'Asal Instansi',
                r.universitas || r.nama_lembaga
            );

            html += detailItem(
                'Periode Magang',
                formatDate(r.tanggal_mulai || r.periode_mulai)
                + ' – '
                + formatDate(r.tanggal_selesai || r.periode_selesai)
            );

            html += detailItem(
                'Status',
                statusLabel(r.status)
            );

            html += detailItem(
                'Terminal',
                r.identitas?.status_sync === 'berhasil'
                    ? 'Terminal OK'
                    : r.identitas?.status_sync || '-'
            );

            html += detailItem(
                'Pembimbing Dinas',
                r.pembimbing?.nama_lengkap
            );

            html += detailItem(
                'Pembimbing Lembaga',
                r.pembimbing_lembaga
            );

            html += '</div>';

            html += `
                <div id="detail-attendance"
                    class="mt-4 rounded-xl border
                    border-slate-200 bg-slate-50 p-4">

                    <p class="font-semibold text-slate-700">
                        Informasi Kehadiran
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Memuat data kehadiran...
                    </p>
                </div>
            `;

            body.innerHTML = html;

            await loadAttendance(id);

        } catch (error) {
            console.error('[kabid-peserta] detail:', error);

            body.textContent =
                'Gagal memuat detail: ' + error.message;
        }
    }

    async function loadAttendance(id) {
        var container =
            document.getElementById('detail-attendance');

        if (!container) return;

        try {
            var now = new Date();

            var today = dateForApi(now);

            var start = dateForApi(
                new Date(now.getTime() - 6 * 86400000)
            );

            var url =
                '/api/admin/presensi/laporan'
                + '?start_date=' + encodeURIComponent(start)
                + '&end_date=' + encodeURIComponent(today)
                + '&peserta_id=' + encodeURIComponent(id)
                + '&limit=100&page=1';

            var json = await window.Dash.get(url);

            if (!json.success || !Array.isArray(json.data)) {
                throw new Error(
                    json.error?.message || 'Gagal memuat kehadiran'
                );
            }

            var records = json.data.filter(function (r) {
                return String(r.peserta_id) === String(id);
            });

            var pagination = json.pagination || {};
            var lastPage = Number(pagination.last_page || 1);

            for (var page = 2; page <= lastPage; page++) {
                var next = await window.Dash.get(
                    url.replace('&page=1', '&page=' + page)
                );

                if (!next.success || !Array.isArray(next.data)) {
                    throw new Error('Riwayat kehadiran tidak lengkap');
                }

                records = records.concat(
                    next.data.filter(function (r) {
                        return String(r.peserta_id) === String(id);
                    })
                );
            }

            var stats = {
                hadir: 0,
                terlambat: 0,
                izin: 0,
                sakit: 0,
                alpa: 0
            };

            var counted = new Set();

            records.forEach(function (r) {
                var key = String(r.id || JSON.stringify([
                    r.peserta_id,
                    r.waktu_in,
                    r.status
                ]));

                if (counted.has(key)) return;
                counted.add(key);

                var s = String(r.status || '').toLowerCase();

                var catatan = String(
                    r.catatan_masuk || r.catatan || ''
                ).toUpperCase();

                if (s === 'izin' || catatan.startsWith('IZIN|')) {
                    stats.izin++;
                } else if (
                    s === 'sakit' || catatan.startsWith('SAKIT|')
                ) {
                    stats.sakit++;
                } else if (
                    s === 'alpa' || catatan.startsWith('ALPA|')
                ) {
                    stats.alpa++;
                } else if (
                    s === 'terlambat' ||
                    catatan.startsWith('TERLAMBAT')
                ) {
                    stats.hadir++;
                    stats.terlambat++;
                } else if (
                    ['masuk', 'keluar', 'hadir'].includes(s)
                ) {
                    stats.hadir++;
                }
            });

            var todayRecord = records.find(function (r) {
                if (!r.waktu_in) return false;

                var date = new Date(r.waktu_in);

                if (Number.isNaN(date.getTime())) return false;

                return dateForApi(date) === today;
            });

            var todayHtml = todayRecord
                ? `
                    <div class="grid grid-cols-2 gap-2 text-sm">

                        <div>Jam Masuk</div>
                        <div class="font-medium">
                            ${esc(window.Dash.fmtTime(
                                todayRecord.waktu_in
                            ))}
                        </div>

                        <div>Jam Pulang</div>
                        <div class="font-medium">
                            ${todayRecord.waktu_out
                                ? esc(window.Dash.fmtTime(
                                    todayRecord.waktu_out
                                ))
                                : '-'}
                        </div>

                        <div>Status</div>
                        <div>${badge(todayRecord.status)}</div>
                    </div>
                `
                : `
                    <p class="text-sm text-slate-500">
                        Belum ada data presensi hari ini.
                    </p>
                `;

            container.innerHTML = `
                <h4 class="mb-3 font-semibold text-slate-700">
                    Kehadiran Hari Ini
                </h4>

                ${todayHtml}

                <div class="mt-4 border-t border-slate-200 pt-4">

                    <h4 class="font-semibold text-slate-700">
                        Ringkasan 7 Hari Terakhir
                    </h4>

                    <p class="mb-3 text-xs text-slate-500">
                        ${esc(start)} sampai ${esc(today)}
                    </p>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">

                        <div class="rounded-lg bg-green-100 p-3 text-center">
                            <p class="text-xs text-green-700">Hadir</p>
                            <p class="text-xl font-bold text-green-700">
                                ${stats.hadir}
                            </p>
                        </div>

                        <div class="rounded-lg bg-orange-100 p-3 text-center">
                            <p class="text-xs text-orange-700">Terlambat</p>
                            <p class="text-xl font-bold text-orange-700">
                                ${stats.terlambat}
                            </p>
                        </div>

                        <div class="rounded-lg bg-blue-100 p-3 text-center">
                            <p class="text-xs text-blue-700">Izin</p>
                            <p class="text-xl font-bold text-blue-700">
                                ${stats.izin}
                            </p>
                        </div>

                        <div class="rounded-lg bg-yellow-100 p-3 text-center">
                            <p class="text-xs text-yellow-700">Sakit</p>
                            <p class="text-xl font-bold text-yellow-700">
                                ${stats.sakit}
                            </p>
                        </div>

                        <div class="rounded-lg bg-red-100 p-3 text-center">
                            <p class="text-xs text-red-700">Alpa Tercatat</p>
                            <p class="text-xl font-bold text-red-700">
                                ${stats.alpa}
                            </p>
                        </div>

                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        Hadir mencakup peserta terlambat.
                        Ringkasan berdasarkan presensi tercatat.
                    </p>

                    ${records.length === 0
                        ? '<p class="mt-2 text-xs text-slate-500">Tidak ada riwayat pada periode ini.</p>'
                        : ''}
                </div>
            `;

        } catch (error) {
            console.error('[kabid-peserta] attendance:', error);

            container.textContent =
                'Gagal memuat kehadiran: ' + error.message;
        }
    }

    var tableRows = document.getElementById('rows');

    if (tableRows) {
        tableRows.addEventListener('click', function (e) {
            var button = e.target.closest('button[data-act="detail"]');

            if (button) {
                showDetail(button.dataset.id);
            }
        });
    }

    var closeButton = document.getElementById('detail-close');

    if (closeButton) {
        closeButton.addEventListener('click', function () {
            closeModal('modal-detail');
        });
    }

    function applyFilters() {
        state.search =
            document.getElementById('f-search')?.value.trim() || '';

        state.status =
            document.getElementById('f-status')?.value || '';

        state.instansi =
            document.getElementById('f-instansi')?.value || '';

        state.page = 1;

        load();
    }

    var applyButton = document.getElementById('f-apply');

    if (applyButton) {
        applyButton.addEventListener('click', applyFilters);
    }

    var searchInput = document.getElementById('f-search');

    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyFilters();
            }
        });
    }

    load();

})();