(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    document.body.classList.add('dash-navy');
    window.Absensi.profile(user);
    var bn = document.getElementById('banner-name');
    if (bn) bn.textContent = user.nama_lengkap || user.nama || user.username;

    var PER_PAGE = 8;
    var rows = [];
    var view = [];
    var pager = { page: 1, lastPage: 1, perPage: PER_PAGE, total: 0 };
    var trendChart = null;

    function set(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }

    function showError(id, message) {
        var el = document.getElementById(id);
        if (el) {
            el.textContent = 'Error';
            el.title = message;
            el.style.color = '#dc2626';
        }
        console.error('[admin-dashboard] ' + id + ': ' + message);
    }

    function clearError(id) {
        var el = document.getElementById(id);
        if (el) {
            el.style.color = '';
        }
    }

    function oneDecimal(part, whole) {
        if (!whole) return 0;
        return Math.round((part / whole) * 1000) / 10;
    }

    function classify(r) {
        var s = String(r.status || '').toLowerCase();
        if (s === 'izin' || window.Dash.isIzin(r)) return 'izin';
        if (s === 'sakit' || window.Dash.isSakit(r)) return 'sakit';
        if (s === 'alpa' || window.Dash.isAlpa(r)) return 'alpa';
        if (s === 'terlambat' || window.Dash.isTerlambat(r)) return 'terlambat';
        if (s === 'keluar') return 'keluar';
        if (s === 'masuk') return 'hadir';
        return s || '-';
    }

    function divisiOf(r) {
        return (r.peserta && r.peserta.bidang_magang) || r.bidang_magang || '';
    }

    var now = new Date();
    set('m-periode', now.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }));
    set('today-date', now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));

    async function load() {
        try {
            var json = await window.Dash.get('/api/admin/dashboard');
            if (!json.success) {
                throw new Error(json.error?.message || 'API gagal: ' + (json.error?.code || 'UNKNOWN'));
            }
            var d = json.data || {};
            var st = d.presensi_today || {};
            var pesertaTotal = (d.peserta && d.peserta.aktif) || 0;
            var izin = st.izin || 0;
            var sakit = st.sakit || 0;
            var alpa = st.alpa || 0;
            var hadir = (st.masuk || 0) + (st.terlambat || 0);
            var pct = oneDecimal(hadir, pesertaTotal);

            set('m-users', d.users_total !== undefined ? d.users_total : '-');
            set('m-total', pesertaTotal);
            set('m-hadir', (st.masuk || 0) + (st.terlambat || 0));
            set('m-hadir-pct', oneDecimal(hadir, pesertaTotal) + '% dari total peserta');
            set('m-izinsakit', (st.izin || 0) + (st.sakit || 0));
            set('m-izin', st.izin || 0);
            set('m-sakit', st.sakit || 0);
            set('m-alpa', st.alpa || 0);
            set('m-terlambat', st.terlambat || 0);
            set('late-from', (st.masuk || 0) + (st.terlambat || 0));

            set('today-pct', oneDecimal((st.masuk || 0) + (st.terlambat || 0), pesertaTotal) + '%');
            set('lg-hadir', ((st.masuk || 0) + (st.terlambat || 0)) + ' peserta');
            set('lg-izin', ((st.izin || 0) + (st.sakit || 0)) + ' peserta');
            set('lg-alpa', (st.alpa || 0) + ' peserta');

            var base = pesertaTotal || 1;
            var barH = document.getElementById('bar-hadir');
            var barI = document.getElementById('bar-izin');
            var barA = document.getElementById('bar-alpa');
            if (barH) barH.style.width = (((st.masuk || 0) + (st.terlambat || 0)) / (pesertaTotal || 1) * 100) + '%';
            if (barI) barI.style.width = (((st.izin || 0) + (st.sakit || 0)) / (pesertaTotal || 1) * 100) + '%';
            if (barA) barA.style.width = ((st.alpa || 0) / (pesertaTotal || 1) * 100) + '%';

            // Clear any previous errors
            ['m-total', 'm-hadir', 'm-hadir-pct', 'm-izinsakit', 'm-izin', 'm-sakit', 'm-alpa', 'm-terlambat', 'late-from', 'today-pct', 'lg-hadir', 'lg-izin', 'lg-alpa'].forEach(clearError);
        } catch (e) {
            console.error('[admin-dashboard] load error:', e);
            ['m-total', 'm-hadir', 'm-hadir-pct', 'm-izinsakit', 'm-izin', 'm-sakit', 'm-alpa', 'm-terlambat'].forEach(function(id) { showError(id, e.message); });
            throw e;
        }
    }

    async function loadHik() {
        try {
            var cam = await window.Dash.get('/api/settings/camera-status');
            if (!cam.success || !cam.data) return;
            var dot = document.getElementById('hik-dot');
            var txt = document.getElementById('hik-status-text');
            var ip = document.getElementById('hik-ip');
            var nm = document.getElementById('hik-name');
            if (nm && cam.data.model) nm.textContent = cam.data.model;
            if (cam.data.connected) {
                if (dot) dot.style.background = '#22c55e';
                if (txt) { txt.textContent = 'Terhubung (' + (cam.data.latency_ms || '-') + 'ms)'; txt.style.color = '#16a34a'; }
                if (ip) ip.textContent = cam.data.ip + ':' + (cam.data.port || '80');
            } else {
                if (dot) dot.style.background = '#f43f5e';
                if (txt) { txt.textContent = 'Terputus' + (cam.data.reason ? ' (' + cam.data.reason + ')' : ''); txt.style.color = '#dc2626'; }
                if (ip) ip.textContent = cam.data.ip ? cam.data.ip + ':' + (cam.data.port || '80') : 'Belum dikonfigurasi';
            }
            if (cam.data.last_ok_at) {
                set('hik-sync', 'Cek OK terakhir: ' + window.Dash.fmtDateTime(cam.data.last_ok_at));
            }
        } catch (e) {
            console.error('[admin-dashboard] loadHik error:', e);
        }
    }

    function fillDivisiOptions() {
        var sel = document.getElementById('f-divisi');
        if (!sel) return;
        var seen = {};
        rows.forEach(function (r) {
            var div = divisiOf(r);
            if (div) seen[div] = 1;
        });
        var current = sel.value;
        sel.innerHTML = '<option value="">Semua divisi</option>';
        Object.keys(seen).sort().forEach(function (name) {
            var o = document.createElement('option');
            o.value = name;
            o.textContent = name;
            sel.appendChild(o);
        });
        if (seen[current]) sel.value = current;
    }

    function applyFilters() {
        var q = String((document.getElementById('search') || {}).value || '').trim().toLowerCase();
        var st = (document.getElementById('f-status') || {}).value || '';
        var dv = (document.getElementById('f-divisi') || {}).value || '';
        view = rows.filter(function (r) {
            var label = classify(r);
            if (st && label !== st) return false;
            if (dv && divisiOf(r).toLowerCase() !== dv.toLowerCase()) return false;
            if (q) {
                var hay = [window.Dash.namaPeserta(r), window.Dash.nimPeserta(r), divisiOf(r)].join(' ').toLowerCase();
                if (hay.indexOf(q) === -1) return false;
            }
            return true;
        });
    }

    function renderTable() {
        var tbody = document.getElementById('rows');
        if (!tbody) return;
        applyFilters();
        pager.total = view.length;
        pager.perPage = PER_PAGE;
        pager.lastPage = Math.max(1, Math.ceil(view.length / PER_PAGE));
        if (pager.page > pager.lastPage) pager.page = pager.lastPage;
        var start = (pager.page - 1) * PER_PAGE;
        var slice = view.slice(start, start + PER_PAGE);

        tbody.innerHTML = '';
        slice.forEach(function (r, i) {
            var label = classify(r);
            var tr = document.createElement('tr');
            tr.innerHTML = '<td>' + (start + i + 1) + '.</td>'
                + '<td><span class="adk-name">' + window.Dash.avatar(window.Dash.namaPeserta(r), window.Dash.fotoPeserta(r), 'adk-avatar')
                + '<span><b>' + window.Dash.esc(window.Dash.namaPeserta(r)) + '</b><small>' + window.Dash.esc(window.Dash.nimPeserta(r)) + '</small></span></span></td>'
                + '<td>' + window.Dash.esc(divisiOf(r) || '-') + '</td>'
                + '<td class="adk-time">' + window.Dash.esc(window.Dash.fmtTime(r.waktu_in)) + '</td>'
                + '<td class="adk-time' + (r.waktu_out ? '' : ' is-none') + '">' + window.Dash.esc(r.waktu_out ? window.Dash.fmtTime(r.waktu_out) : '—') + '</td>'
                + '<td><span class="adk-pill ' + window.Dash.badge(label) + '">' + window.Dash.esc(label) + '</span></td>';
            tbody.appendChild(tr);
        });
        if (!slice.length) {
            tbody.innerHTML = '<tr class="adk-empty"><td colspan="6">'
                + (rows.length ? 'Tidak ada peserta yang cocok dengan filter.' : 'Belum ada presensi hari ini.') + '</td></tr>';
        }
        window.Dash.pager(pager, renderTable);
    }

    async function loadRecent() {
        try {
            var json = await window.Dash.get('/api/admin/presensi/today?limit=100&page=1');
            if (!json.success) {
                throw new Error(json.error?.message || 'Gagal memuat presensi hari ini');
            }
            rows = (json.success && json.data) || [];
            if (!rows.length) {
                // FALLBACK: ambil riwayat 7 hari terakhir jika tidak ada presensi hari ini
                var endDate = new Date();
                var startDate = new Date();
                startDate.setDate(startDate.getDate() - 7);
                
                var endDateStr = formatDateForApi(endDate);
                var startDateStr = formatDateForApi(new Date(Date.now() - 7 * 24 * 60 * 60 * 1000));
                
                var hist = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + 
                    startDateStr + '&end_date=' + formatDateForApi(new Date()) + '&limit=100');
                rows = (hist.success && hist.data) || [];
            }
            fillDivisiOptions();
            renderTable();
        } catch (e) {
            console.error('[admin-dashboard] loadRecent error:', e);
            var tbody = document.getElementById('rows');
            if (tbody) tbody.innerHTML = '<tr class="adk-empty"><td colspan="6">Gagal memuat data: ' + e.message + '</td></tr>';
        }
    }

    function exportRows() {
        if (!view.length) return;
        var body = view.map(function (r, i) {
            return [
                i + 1,
                window.Dash.namaPeserta(r),
                window.Dash.nimPeserta(r),
                divisiOf(r) || '-',
                r.waktu_in ? window.Dash.fmtDateTime(r.waktu_in) : '-',
                r.waktu_out ? window.Dash.fmtDateTime(r.waktu_out) : '-',
                classify(r),
            ];
        });
        window.Dash.toCSV('absensi-terbaru-' + new Date().toISOString().slice(0, 10) + '.csv',
            ['No', 'Peserta magang', 'NIM', 'Divisi', 'Jam masuk', 'Jam pulang', 'Status'], body);
    }

    async function loadLog() {
        try {
            var json = await window.Dash.get('/api/admin/sightings?limit=8');
            if (!json.success) throw new Error(json.error?.message || 'Gagal memuat log');
            var tbody = document.getElementById('rows-log');
            if (!tbody) return;
            tbody.innerHTML = '';
            ((json.success && json.data) || []).forEach(function (r, i) {
                var tr = document.createElement('tr');
                tr.innerHTML = '<td>' + (i + 1) + '</td>'
                    + '<td class="adk-time">' + window.Dash.esc(window.Dash.fmtDateTime(r.occurred_at)) + '</td>'
                    + '<td>' + window.Dash.esc(r.result || r.error_message || '-') + '</td>'
                    + '<td>' + window.Dash.esc(r.employee_no || '-') + '</td>';
                tbody.appendChild(tr);
            });
            if (!tbody.children.length) tbody.innerHTML = '<tr class="adk-empty"><td colspan="4">Belum ada aktivitas.</td></tr>';
        } catch (e) {
            console.error('[admin-dashboard] loadLog error:', e);
            var tbody = document.getElementById('rows-log');
            if (tbody) tbody.innerHTML = '<tr class="adk-empty"><td colspan="4">Gagal memuat log: ' + e.message + '</td></tr>';
        }
    }

    function formatDateForApi(date) {
        var d = new Date(date.toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
        var year = d.getFullYear();
        var month = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    function lastNDays(n) {
        var days = [];
        for (var i = n - 1; i >= 0; i--) {
            var d = new Date();
            d.setDate(d.getDate() - i);
            var dJakarta = new Date(d.toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
            var year = dJakarta.getFullYear();
            var month = String(dJakarta.getMonth() + 1).padStart(2, '0');
            var day = String(dJakarta.getDate()).padStart(2, '0');
            days.push(year + '-' + month + '-' + day);
        }
        return days;
    }

    async function loadTrend() {
        try {
            var sel = document.getElementById('trend-range');
            var n = sel ? parseInt(sel.value, 10) || 7 : 7;
            set('trend-note', 'Memuat data...');
            var days = lastNDays(n);
            var startDate = days[0];
            var endDate = days[days.length - 1];

            // Single request for date range
            var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + startDate + '&end_date=' + endDate + '&limit=1000');
            if (!json.success) {
                throw new Error(json.error?.message || 'Gagal memuat data tren');
            }

            var list = (json.success && json.data) || [];
            
            // Group by date
            var byDate = {};
            days.forEach(function(d) {
                byDate[d] = {hadir: 0, lambat: 0, izin: 0, sakit: 0, alpa: 0};
            });

            list.forEach(function(r) {
                // Parse date from waktu_in using native Date in Asia/Jakarta timezone
                var d = new Date(r.waktu_in);
                var dJakarta = new Date(d.toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
                var year = dJakarta.getFullYear();
                var month = String(dJakarta.getMonth() + 1).padStart(2, '0');
                var day = String(dJakarta.getDate()).padStart(2, '0');
                var d = year + '-' + month + '-' + day;
                if (!byDate[d]) return;
                var catatan = r.catatan || '';
                var status = r.status || '';
                if (String(catatan).indexOf('IZIN|') === 0) byDate[d].izin++;
                else if (String(catatan).indexOf('SAKIT|') === 0) byDate[d].sakit++;
                else if (String(catatan).indexOf('ALPA|') === 0) byDate[d].alpa++;
                else if (status === 'terlambat' || String(catatan).indexOf('Terlambat') === 0) byDate[d].lambat++;
                else if (status === 'masuk' || status === 'keluar' || status === 'terlambat') byDate[d].hadir++;
            });

            var hadir = [], lambat = [], izin = [], sakit = [], alpa = [];
            days.forEach(function(d) {
                var v = byDate[d] || {hadir:0, lambat:0, izin:0, sakit:0, alpa:0};
                hadir.push(v.hadir);
                lambat.push(v.lambat);
                izin.push(v.izin);
                sakit.push(v.sakit);
                alpa.push(v.alpa);
            });

            var labels = days.map(function(d) {
                var dObj = new Date(d + 'T00:00:00');
                return new Date(d.toLocaleString('en-US', { timeZone: 'Asia/Jakarta' })).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            });
            var avg = days.length ? Math.round(hadir.reduce(function (a, b) { return a + b; }, 0) / days.length) : 0;
            set('trend-note', 'Rata-rata ' + avg + ' peserta/hari · ' + labels[0] + ' – ' + labels[labels.length - 1]);

            if (trendChart) { trendChart.destroy(); trendChart = null; }
            var canvas = document.getElementById('chart-weekly');
            if (!canvas || typeof Chart === 'undefined') {
                window.Dash.chart('chart-weekly', { type: 'line', data: { labels: labels, datasets: [{ label: 'Hadir', data: hadir }] } });
                return;
            }

            var fill = canvas.getContext('2d').createLinearGradient(0, 0, 0, 260);
            fill.addColorStop(0, 'rgba(37, 99, 235, .18)');
            fill.addColorStop(1, 'rgba(37, 99, 235, 0)');

            trendChart = window.Dash.chart('chart-weekly', {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Hadir',
                        data: hadir,
                        borderColor: '#2563eb',
                        backgroundColor: fill,
                        fill: 'origin',
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointBackgroundColor: '#2563eb',
                        pointBorderColor: '#ffffff',
                        pointHoverRadius: 5,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0b1a3a',
                            borderColor: 'rgba(148, 163, 184, .3)',
                            borderWidth: 1,
                            titleColor: '#e6edf7',
                            bodyColor: '#c3d5f2',
                            footerColor: '#8ea6cf',
                            callbacks: {
                                label: function (item) { return 'Hadir: ' + item.parsed.y + ' peserta'; },
                                afterBody: function (items) {
                                    var i = items[0].dataIndex;
                                    return ['Terlambat: ' + lambat[i], 'Izin: ' + izin[i], 'Sakit: ' + sakit[i], 'Alpa: ' + alpa[i]];
                                },
                                footer: function () { return 'Rata-rata ' + avg + ' peserta/hari'; },
                            },
                        },
                    },
                    scales: {
                        x: { grid: { color: 'rgba(15, 23, 42, .08)' }, ticks: { color: '#64748b', maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                        y: { beginAtZero: true, grid: { color: 'rgba(15, 23, 42, .08)' }, ticks: { color: '#64748b', precision: 0 } },
                    },
                },
            });
        } catch (e) {
            console.error('[admin-dashboard] loadTrend error:', e);
            set('trend-note', 'Gagal memuat tren: ' + e.message);
        }
    }

    ['search', 'f-status', 'f-divisi'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener(id === 'search' ? 'input' : 'change', function () {
            pager.page = 1;
            renderTable();
        });
    });

    var btnExport = document.getElementById('btn-export');
    if (btnExport) btnExport.addEventListener('click', exportRows);

    var selTrend = document.getElementById('trend-range');
    if (selTrend) selTrend.addEventListener('change', loadTrend);

    var btnHik = document.getElementById('hik-refresh');
    if (btnHik) btnHik.addEventListener('click', loadHik);

    load();
    loadHik();
    loadRecent();
    loadLog();
    loadTrend();
    setInterval(loadHik, 60000);
})();
