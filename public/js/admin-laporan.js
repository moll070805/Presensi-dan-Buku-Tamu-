(function () {
    var user = window.Absensi.guard(['admin', 'pembimbing', 'kabid']);
    if (!user) return;
    window.Dash.topbar(user.username + ' (' + user.role + ')');

    var chart = null;
    var cache = [];

    var MAX_PULANG_CEPAT = 2;

    var BADGE = {
        'Sangat Baik': 'bg-emerald-100 text-emerald-700',
        'Baik': 'bg-blue-100 text-blue-700',
        'Perlu Review': 'bg-amber-100 text-amber-700'
    };

    function predikat(p) {
        var perlu = { label: 'Perlu Review', kelas: BADGE['Perlu Review'] };
        if (!p.total) return perlu;
        if (p.alpa > 0 || p.lambat >= 3) return perlu;
        if (p.lambat <= 1 && p.pulangCepat <= MAX_PULANG_CEPAT) {
            return { label: 'Sangat Baik', kelas: BADGE['Sangat Baik'] };
        }
        return { label: 'Baik', kelas: BADGE['Baik'] };
    }

    function range() {
        var end = new Date().toISOString().slice(0, 10);
        var d = new Date();
        d.setDate(d.getDate() - 29);
        var s = document.getElementById('f-start').value || d.toISOString().slice(0, 10);
        var e = document.getElementById('f-end').value || end;
        return { start: s, end: e };
    }

    async function load() {
        var r = range();
        var json = await window.Dash.get('/api/admin/presensi/laporan?start_date=' + r.start + '&end_date=' + r.end + '&limit=500&page=1');
        var rows = (json.success && json.data) || [];
        var holidays = (json.success && json.holidays) || [];
        cache = rows;
        var holidayList = document.getElementById('holiday-list');
        holidayList.innerHTML = holidays.length ? holidays.map(function (h) { return '<div>' + h.tanggal + ' (' + h.hari + ') — ' + window.Dash.esc(h.jenis) + ' — ' + window.Dash.esc(h.keterangan) + '</div>'; }).join('') : 'Tidak ada hari libur.';
        var attendanceRows = rows;

        var daySet = {};
        rows.forEach(function (x) { if (x.waktu_in) daySet[x.waktu_in.slice(0, 10)] = 1; });
        var libur = rows.filter(function (x) { return x.status === 'LIBUR'; }).length;
        var total = rows.length - libur;
        var lambat = attendanceRows.filter(function (x) { return window.Dash.isTerlambat(x); }).length;
        var alpa = rows.filter(function (x) { return window.Dash.isAlpa(x); }).length;
        var izin = rows.filter(function (x) { return window.Dash.isIzin(x); }).length;
        var sakit = rows.filter(function (x) { return window.Dash.isSakit(x); }).length;
        var hadir = total - lambat - alpa - izin - sakit;
        document.getElementById('c-hari').textContent = Object.keys(daySet).length;
        document.getElementById('c-total').textContent = total;
        document.getElementById('c-lambat').textContent = lambat;
        document.getElementById('c-rata').textContent = total ? Math.round((hadir / total) * 100) + '%' : '-';

        var byPeserta = {};
        rows.forEach(function (x) {
            var key = x.status === 'LIBUR' ? 'libur-' + x.waktu_in.slice(0, 10) : ((x.peserta && x.peserta.id) || x.peserta_id || '?');
            if (!byPeserta[key]) byPeserta[key] = { nama: window.Dash.namaPeserta(x), nim: window.Dash.nimPeserta(x), hadir: 0, lambat: 0, pulangCepat: 0, izin: 0, sakit: 0, alpa: 0, libur: holidays.length, total: 0 };
            if (x.status === 'LIBUR') {
                byPeserta[key].libur++;
                return;
            }
            byPeserta[key].total++;
            if (window.Dash.isAlpa(x)) byPeserta[key].alpa++;
            else if (window.Dash.isIzin(x)) byPeserta[key].izin++;
            else if (window.Dash.isSakit(x)) byPeserta[key].sakit++;
            else if (window.Dash.isTerlambat(x)) byPeserta[key].lambat++;
            else byPeserta[key].hadir++;
            if (window.Dash.isPulangCepat(x)) byPeserta[key].pulangCepat++;
        });
        var tbody = document.getElementById('rows');
        tbody.innerHTML = '';
        Object.keys(byPeserta).forEach(function (k) {
            var p = byPeserta[k];
            var pred = predikat(p);
            var tr = document.createElement('tr');
            tr.innerHTML = '<td class="py-2 pr-3 font-medium">' + p.nama + '</td><td class="py-2 pr-3">' + p.nim + '</td>'
                + '<td class="py-2 pr-3">' + p.hadir + '</td><td class="py-2 pr-3">' + p.lambat + '</td><td class="py-2 pr-3">' + p.pulangCepat + '</td><td class="py-2 pr-3">' + p.izin + '</td><td class="py-2 pr-3">' + p.sakit + '</td><td class="py-2 pr-3">' + p.alpa + '</td><td class="py-2 pr-3">' + p.libur + '</td><td class="py-2 pr-3">' + p.total + '</td>'
                + '<td class="py-2"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + pred.kelas + '">' + pred.label + '</span></td>';
            tbody.appendChild(tr);
        });
    }

    var NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    var SEGmen = [
        { key: 'hadir', label: 'Hadir', warna: '#16a34a' },
        { key: 'terlambat', label: 'Terlambat', warna: '#f59e0b' },
        { key: 'izin', label: 'Izin', warna: '#2563eb' },
        { key: 'sakit', label: 'Sakit', warna: '#8b5cf6' },
        { key: 'alpa', label: 'Alpa', warna: '#dc2626' },
    ];

    var LIBUR = { key: 'libur', label: 'Hari Libur', warna: '#94a3b8' };

    function tanggalLokal(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function enamBulanTerakhir() {
        var kini = new Date();
        var hasil = [];
        for (var i = 5; i >= 0; i--) {
            var d = new Date(kini.getFullYear(), kini.getMonth() - i, 1);
            hasil.push({
                ym: d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'),
                label: NAMA_BULAN[d.getMonth()] + ' ' + d.getFullYear(),
            });
        }

        return hasil;
    }

    var pluginTotalBatang = {
        id: 'totalBatang',
        afterDatasetsDraw: function (c) {
            var meta = c.getDatasetMeta(0);
            var ctx = c.ctx;
            ctx.save();
            ctx.font = '600 11px system-ui, -apple-system, sans-serif';
            ctx.fillStyle = '#334155';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            c.data.labels.forEach(function (_, i) {
                var total = jumlahPresensi(c.data.datasets, i);
                if (!total || !meta.data[i]) return;
                ctx.fillText(String(total), meta.data[i].x, c.scales.y.getPixelForValue(total) - 6);
            });
            ctx.restore();
        },
    };

    function jumlahPresensi(datasets, i) {
        return datasets.reduce(function (a, ds) {
            return a + (ds.stack === 'kehadiran' ? (ds.data[i] || 0) : 0);
        }, 0);
    }

    async function loadGrafikBulanan() {
        var bulan = enamBulanTerakhir();
        var url = '/api/admin/presensi/laporan?start_date=' + bulan[0].ym + '-01'
            + '&end_date=' + tanggalLokal(new Date()) + '&limit=1000&page=1';
        var json = await window.Dash.get(url);
        if (!json.success) return;

        var rows = json.data || [];
        var holidays = json.holidays || [];
        var isi = {};

        bulan.forEach(function (b) {
            isi[b.ym] = { hadir: 0, terlambat: 0, izin: 0, sakit: 0, alpa: 0, libur: 0 };
        });

        rows.forEach(function (x) {
            var ym = (x.waktu_in || '').slice(0, 7);
            if (!isi[ym]) return;
            if (x.status === 'LIBUR') isi[ym].libur++;
            else if (window.Dash.isAlpa(x)) isi[ym].alpa++;
            else if (window.Dash.isIzin(x)) isi[ym].izin++;
            else if (window.Dash.isSakit(x)) isi[ym].sakit++;
            else if (window.Dash.isTerlambat(x)) isi[ym].terlambat++;
            else isi[ym].hadir++;
        });

        holidays.forEach(function (h) {
            var ym = (h.tanggal || '').slice(0, 7);
            if (isi[ym]) isi[ym].libur++;
        });

        var semua = SEGmen.concat([LIBUR]);
        var nilai = {};
        semua.forEach(function (s) {
            nilai[s.key] = bulan.map(function (b) { return isi[b.ym][s.key]; });
        });

        var bulanPresensi = bulan.filter(function (b) {
            return SEGmen.some(function (s) { return isi[b.ym][s.key] > 0; });
        }).length;

        var puncak = bulan.map(function (_, i) {
            var atas = -1;
            SEGmen.forEach(function (s, si) {
                if (nilai[s.key][i] > 0) atas = si;
            });

            return atas;
        });

        if (chart) chart.destroy();
        chart = window.Dash.chart('chart-monthly', {
            type: 'bar',
            plugins: [pluginTotalBatang],
            data: {
                labels: bulan.map(function (b) { return b.label; }),
                datasets: SEGmen.map(function (s, si) {
                    return {
                        label: s.label,
                        data: nilai[s.key],
                        backgroundColor: s.warna,
                        stack: 'kehadiran',
                        borderRadius: bulan.map(function (_, i) { return puncak[i] === si ? 7 : 0; }),
                        borderSkipped: false,
                        maxBarThickness: 46,
                    };
                }).concat([{
                    label: LIBUR.label,
                    data: nilai[LIBUR.key],
                    backgroundColor: LIBUR.warna,
                    stack: 'libur',
                    borderRadius: 7,
                    borderSkipped: false,
                    maxBarThickness: 14,
                }]),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 450 },
                layout: { padding: { top: 20 } },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true, pointStyle: 'rectRounded',
                            boxWidth: 10, boxHeight: 10, padding: 16,
                            color: '#475569', font: { size: 12 },
                        },
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15,23,42,.92)',
                        padding: 12, cornerRadius: 10, boxPadding: 4, usePointStyle: true,
                        titleFont: { size: 13, weight: '600' },
                        bodyFont: { size: 12 },
                        footerFont: { size: 11, weight: '600' },
                        footerColor: '#cbd5e1',
                        filter: function (item) { return item.parsed.y > 0; },
                        callbacks: {
                            label: function (item) {
                                if (item.dataset.stack === 'libur') {
                                    return '  ' + item.dataset.label + ': ' + item.parsed.y + ' tanggal';
                                }
                                var total = jumlahPresensi(item.chart.data.datasets, item.dataIndex);
                                var pct = total ? Math.round((item.parsed.y / total) * 100) : 0;

                                return '  ' + item.dataset.label + ': ' + item.parsed.y + ' (' + pct + '%)';
                            },
                            footer: function (items) {
                                if (!items.length) return '';
                                var i = items[0].dataIndex;
                                var libur = nilai[LIBUR.key][i] || 0;
                                var presensi = jumlahPresensi(items[0].chart.data.datasets, i);

                                return 'Presensi ' + presensi + ' baris • hari libur ' + libur + ' tanggal';
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#334155', font: { size: 12, weight: '600' }, padding: 6 },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        grace: '10%',
                        grid: { color: 'rgba(148,163,184,.22)', drawTicks: false },
                        border: { display: false },
                        ticks: { precision: 0, color: '#64748b', padding: 8, font: { size: 11 } },
                        title: { display: true, text: 'Jumlah presensi', color: '#64748b', font: { size: 11 } },
                    },
                },
            },
        });

        var ket = document.getElementById('chart-monthly-ket');
        if (ket) {
            ket.textContent = bulanPresensi
                ? bulanPresensi + ' dari 6 bulan punya presensi'
                : 'belum ada data presensi';
        }
    }

    document.getElementById('f-apply').addEventListener('click', load);
    document.getElementById('btn-print').addEventListener('click', function () { window.print(); });
    document.getElementById('btn-export').addEventListener('click', function () {
        window.Dash.toCSV('laporan-presensi.csv',
            ['Nama', 'NIM', 'Masuk', 'Keluar', 'Status', 'Keterangan'],
            cache.map(function (r) { return [window.Dash.namaPeserta(r), window.Dash.nimPeserta(r), r.waktu_in || '', r.waktu_out || '', r.status || '', r.catatan || '']; }));
        window.Absensi.toast('File Excel (CSV) diunduh.', 'success');
    });

    load();
    loadGrafikBulanan();
})();
