(function () {
    var user = window.Absensi.guard(['kabid', 'admin']);
    if (!user) return;
    window.Absensi.profile(user);
    var bn = document.getElementById('banner-name');
    if (bn) bn.textContent = user.nama_lengkap || user.nama || user.username;

    function set(id, v) {
        var el = document.getElementById(id);
        if (el) el.textContent = v;
    }

    var trendDays = 30;
    var trendChart = null;
    var donutChart = null;

    async function load() {
        try {
            var json = await window.Dash.get('/api/admin/dashboard');
            if (!json.success) throw new Error(json.error?.message || 'API gagal');
            var d = json.data;
            set('m-total', (d.peserta && d.peserta.total) || 0);
            var hadir = (d.presensi_today && d.presensi_today.masuk) || 0;
            var terlambat = (d.presensi_today && d.presensi_today.terlambat) || 0;
            set('m-hadir', hadir);
            set('m-terlambat', terlambat);

            var counts = { izin: 0, sakit: 0, alpa: 0 };
            var t = new Date().toISOString().slice(0, 10);
            for (var k in counts) {
                var pj = await window.Dash.get('/api/admin/pengajuan/' + k + '?limit=1&start_date=' + t + '&end_date=' + t);
                if (pj.success && pj.pagination) counts[k] = pj.pagination.total;
            }
            set('m-izin', counts.izin);
            set('m-sakit', counts.sakit);
            set('m-alpa', counts.alpa);

            ['m-total', 'm-hadir', 'm-terlambat', 'm-izin', 'm-sakit', 'm-alpa'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.style.color = '';
            });

            renderDonut(hadir, terlambat, counts.izin, counts.sakit, counts.alpa);
        } catch (e) {
            console.error('[kabid-dashboard] load error:', e);
            ['m-total', 'm-hadir', 'm-terlambat', 'm-izin', 'm-sakit', 'm-alpa'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) { el.textContent = 'Error'; el.style.color = '#dc2626'; el.title = e.message; }
            });
        }
    }

    function renderDonut(hadir, terlambat, izin, sakit, alpa) {
        var ctx = document.getElementById('chart-donut');
        if (!ctx || typeof Chart === 'undefined') return;
        if (donutChart) donutChart.destroy();

        var data = [hadir, terlambat, izin, sakit, alpa];
        var labels = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'];
        var colors = ['#16a34a', '#f59e0b', '#0ea5e9', '#f43f5e', '#ef4444'];

        donutChart = new Chart(ctx, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 0 }] },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '65%',
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function(c) { return labels[c.dataIndex] + ': ' + c.raw; } } }
                }
            }
        });

        var legend = document.getElementById('donut-legend');
        if (legend) {
            var total = data.reduce(function(a, b) { return a + b; }, 0);
            legend.innerHTML = labels.map(function(l, i) {
                var pct = total ? Math.round((data[i] / total) * 100) : 0;
                return '<div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background:' + colors[i] + '"></span><span class="font-medium">' + l + '</span><span class="text-slate-500 ml-auto">' + data[i] + ' (' + pct + '%)</span></div>';
            }).join('');
        }
    }

    async function loadTrend() {
        try {
            var days = [];
            var labels = [];
            var now = new Date();
            for (var i = trendDays - 1; i >= 0; i--) {
                var d = new Date(now);
                d.setDate(d.getDate() - i);
                var iso = d.toISOString().slice(0, 10);
                days.push(iso);
                labels.push(d.toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short' }));
            }

            var hadirArr = [];
            var izinArr = [];
            var sakitArr = [];
            var alpaArr = [];

            for (var i = 0; i < days.length; i++) {
                var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + days[i] + '&end_date=' + days[i] + '&limit=1');
                if (!json.success) throw new Error('Gagal memuat laporan ' + days[i]);
                hadirArr.push(json.success && json.pagination ? json.pagination.total : 0);

                var pj = await window.Dash.get('/api/admin/pengajuan/izin?limit=1&start_date=' + days[i] + '&end_date=' + days[i]);
                if (!pj.success) throw new Error('Gagal memuat izin ' + days[i]);
                izinArr.push(pj.success && pj.pagination ? pj.pagination.total : 0);

                var pj2 = await window.Dash.get('/api/admin/pengajuan/sakit?limit=1&start_date=' + days[i] + '&end_date=' + days[i]);
                if (!pj2.success) throw new Error('Gagal memuat sakit ' + days[i]);
                sakitArr.push(pj2.success && pj2.pagination ? pj2.pagination.total : 0);

                var pj3 = await window.Dash.get('/api/admin/pengajuan/alpa?limit=1&start_date=' + days[i] + '&end_date=' + days[i]);
                if (!pj3.success) throw new Error('Gagal memuat alpa ' + days[i]);
                alpaArr.push(pj3.success && pj3.pagination ? pj3.pagination.total : 0);
            }

            var ctx = document.getElementById('chart-weekly');
            if (!ctx || typeof Chart === 'undefined') return;
            if (trendChart) trendChart.destroy();

            trendChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Hadir', data: hadirArr, backgroundColor: '#16a34a' },
                        { label: 'Izin', data: izinArr, backgroundColor: '#0ea5e9' },
                        { label: 'Sakit', data: sakitArr, backgroundColor: '#f43f5e' },
                        { label: 'Alpa', data: alpaArr, backgroundColor: '#ef4444' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } },
                        x: { ticks: { maxRotation: 45, minRotation: 45 } }
                    },
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        } catch (e) {
            console.error('[kabid-dashboard] loadTrend error:', e);
            var canvas = document.getElementById('chart-weekly');
            if (canvas) canvas.parentNode.innerHTML = '<p class="text-red-500 text-center p-4">Gagal memuat grafik: ' + e.message + '</p>';
        }
    }

    async function loadRecent() {
        try {
            var json = await window.Dash.get('/api/admin/presensi/today?limit=10');
            if (!json.success) throw new Error(json.error?.message || 'Gagal memuat presensi');
            var tbody = document.getElementById('rows');
            if (!tbody) return;
            tbody.innerHTML = '';
            ((json.success && json.data) || []).forEach(function (r) {
                var tr = document.createElement('tr');
                var foto = r.peserta?.foto_profil || r.foto_profil;
                var nama = window.Dash.namaPeserta(r);
                tr.innerHTML = '<td class="py-2 pr-3">' + window.Dash.avatar(nama, foto, 'h-8 w-8') + '</td>'
                    + '<td class="py-2 pr-3 font-medium">' + window.Dash.esc(nama) + '</td>'
                    + '<td class="py-2 pr-3">' + window.Dash.fmtTime(r.waktu_in) + '</td>'
                    + '<td class="py-2 pr-3">' + (r.waktu_out ? window.Dash.fmtTime(r.waktu_out) : '<span class="text-slate-400">-</span>') + '</td>'
                    + '<td class="py-2"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + window.Dash.badge(r.status) + '">' + window.Dash.getStatusLabel(r.status) + '</span></td>';
                tbody.appendChild(tr);
            });
            if (!json.data?.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-slate-500">Belum ada presensi hari ini</td></tr>';
            }
        } catch (e) {
            console.error('[kabid-dashboard] loadRecent error:', e);
            var tbody = document.getElementById('rows');
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-red-500">Gagal memuat: ' + e.message + '</td></tr>';
        }
    }

    async function loadPengajuan() {
        try {
            var box = document.getElementById('pengajuan-box');
            if (!box) return;
            box.innerHTML = '';
            var all = [];
            for (var k of ['izin', 'sakit', 'alpa']) {
                var json = await window.Dash.get('/api/admin/pengajuan/' + k + '?limit=5&status=menunggu');
                if (!json.success) throw new Error('Gagal memuat ' + k);
                ((json.success && json.data) || []).forEach(function (r) { r._jenis = k; all.push(r); });
            }
            if (!all.length) { box.innerHTML = '<p class="text-slate-500">Tidak ada pengajuan menunggu.</p>'; return; }
            all.slice(0, 6).forEach(function (r) {
                var c = parseCatatan(r.catatan);
                var d = document.createElement('div');
                d.className = 'flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2';
                d.innerHTML = '<span class="text-xs"><b>' + window.Dash.esc(window.Dash.namaPeserta(r)) + '</b> • ' + r._jenis + ' • ' + window.Dash.fmtDate(r.waktu_in) + '</span>'
                    + '<span class="flex gap-1">'
                    + '<button data-act="setuju" data-id="' + r.id + '" class="rounded bg-emerald-600 px-2 py-1 text-xs font-bold text-white">Setujui</button>'
                    + '<button data-act="tolak" data-id="' + r.id + '" class="rounded bg-red-600 px-2 py-1 text-xs font-bold text-white">Tolak</button></span>';
                box.appendChild(d);
            });
        } catch (e) {
            console.error('[kabid-dashboard] loadPengajuan error:', e);
            var box = document.getElementById('pengajuan-box');
            if (box) box.innerHTML = '<p class="text-red-500">Gagal memuat pengajuan: ' + e.message + '</p>';
        }
    }

    function parseCatatan(c) {
        var p = String(c || '').split('|');
        return { jenis: p[0] || '-', status: p[1] || 'Menunggu', ket: p[2] || '-' };
    }

    document.addEventListener('click', async function (e) {
        var b = e.target.closest('button[data-act]');
        if (!b) return;
        var act = b.getAttribute('data-act');
        if (act !== 'setuju' && act !== 'tolak') return;
        var res = await fetch('/api/admin/pengajuan/' + b.getAttribute('data-id') + '/putusan', {
            method: 'PUT', headers: window.Absensi.headers(true),
            body: JSON.stringify({ putusan: act === 'setuju' ? 'Disetujui' : 'Ditolak' }),
        });
        var json = await res.json();
        window.Absensi.toast(json.success ? 'Putusan disimpan.' : window.Absensi.errorMessage(json), json.success ? 'success' : 'error');
        loadPengajuan();
        load();
    });

    document.getElementById('trend-7')?.addEventListener('click', function() { setTrend(7); });
    document.getElementById('trend-14')?.addEventListener('click', function() { setTrend(14); });
    document.getElementById('trend-30')?.addEventListener('click', function() { setTrend(30); });

    function setTrend(days) {
        trendDays = days;
        document.querySelectorAll('.trend-btn').forEach(function(btn) {
            var isActive = btn.id === 'trend-' + days;
            btn.className = 'trend-btn px-3 py-1 text-xs rounded-lg ' + (isActive ? 'bg-[#2563eb] text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-50');
        });
        loadTrend();
    }

    load();
    loadRecent();
    loadPengajuan();
    loadTrend();
})();