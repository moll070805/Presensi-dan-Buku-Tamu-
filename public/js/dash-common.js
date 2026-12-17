(function () {
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    window.Dash = {
        esc: esc,
        dateFmt: 'd M Y',
        tz: 'Asia/Jakarta',

        // ===== SHARED STATUS CONSTANTS =====
        STATUS_LABELS: {
            'hadir': 'Hadir',
            'terlambat': 'Terlambat',
            'izin': 'Izin',
            'sakit': 'Sakit',
            'alpa': 'Alpa',
            'belum_keluar': 'Belum Check-out',
            'pending': 'Menunggu',
            'disetujui': 'Disetujui',
            'ditolak': 'Ditolak',
        },

        STATUS_COLORS: {
            'hadir':       { bg: 'bg-emerald-100', text: 'text-emerald-700', dot: 'bg-emerald-500', label: 'Hadir' },
            'terlambat':   { bg: 'bg-amber-100',  text: 'text-amber-700',  dot: 'bg-amber-500',  label: 'Terlambat' },
            'izin':        { bg: 'bg-sky-100',    text: 'text-sky-700',    dot: 'bg-sky-500',    label: 'Izin' },
            'sakit':       { bg: 'bg-rose-100',   text: 'text-rose-700',   dot: 'bg-rose-500',   label: 'Sakit' },
            'alpa':        { bg: 'bg-red-100',    text: 'text-red-700',    dot: 'bg-red-500',    label: 'Alpa' },
            'belum_keluar':{ bg: 'bg-slate-100',  text: 'text-slate-700',  dot: 'bg-slate-400',  label: 'Belum Check-out' },
            'pending':     { bg: 'bg-amber-100',  text: 'text-amber-700',  dot: 'bg-amber-500',  label: 'Menunggu' },
            'disetujui':   { bg: 'bg-emerald-100', text: 'text-emerald-700', dot: 'bg-emerald-500', label: 'Disetujui' },
            'ditolak':     { bg: 'bg-red-100',    text: 'text-red-700',    dot: 'bg-red-500',    label: 'Ditolak' },
            'default':     { bg: 'bg-slate-100',  text: 'text-slate-700',  dot: 'bg-slate-400',  label: '-' },
        },

        ROLE_COLORS: {
            admin: 'bg-blue-600 text-white',
            kabid: 'bg-violet-500 text-white',
            pembimbing: 'bg-teal-500 text-white',
            petugas: 'bg-slate-500 text-white',
            peserta: 'bg-emerald-500 text-white',
        },

        // ===== INIT =====
        init: function () {
            try {
                var h = (window.Absensi && window.Absensi.headers) ? window.Absensi.headers() : {};
                fetch('/api/settings', { headers: h, cache: 'no-store' }).then(function (r) {
                    return r.json().catch(function () { return {}; });
                }).then(function (json) {
                    var s = (json.success && json.data) || {};
                    if (s['app.date_format']) window.Dash.dateFmt = s['app.date_format'];
                    if (s['app.timezone']) window.Dash.tz = s['app.timezone'];
                }).catch(function () {});
            } catch (e) {}
        },

        // ===== SHARED UTILITIES =====
        esc: esc,

        // Format date to Indonesian (DD MMMM YYYY)
        fmtDateIndo: function (v) {
            if (!v) return '-';
            var d = new Date(v);
            if (isNaN(d.getTime())) return '-';
            return d.toLocaleDateString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: 'long', year: 'numeric' });
        },

        // Format date short (DD/MM/YYYY)
        fmtDateShort: function (v) {
            if (!v) return '-';
            var d = new Date(v);
            if (isNaN(d.getTime())) return '-';
            return d.toLocaleDateString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: '2-digit', year: 'numeric' });
        },

        // Format date time (DD MMMM YYYY HH:mm)
        fmtDateTime: function (v) {
            if (!v) return '-';
            var d = new Date(v);
            if (isNaN(d.getTime())) return '-';
            return d.toLocaleString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        },

        // Format time only (HH:mm)
        fmtTime: function (v) {
            if (!v) return '-';
            var d = new Date(v);
            if (isNaN(d.getTime())) return '-';
            return d.toLocaleTimeString('id-ID', { timeZone: window.Dash.tz, hour: '2-digit', minute: '2-digit' });
        },

        // Format date (DD MMM YYYY)
        fmtDate: function (v) {
            return window.Dash.fmtDateIndo(v);
        },

        // Duration from waktu_in to waktu_out
        durasi: function (waktuIn, waktuOut) {
            if (!waktuIn || !waktuOut) return '-';
            var m = Math.round((new Date(waktuOut) - new Date(waktuIn)) / 60000);
            return Math.floor(m / 60) + ' jam ' + (m % 60) + ' mnt';
        },

        // Get status color object
        getStatusColor: function (status) {
            var s = String(status || '').toLowerCase().trim();
            return window.Dash.STATUS_COLORS[s] || window.Dash.STATUS_COLORS['default'];
        },

        // Render status badge (HTML string)
        renderStatusBadge: function (status, options) {
            options = options || {};
            var c = window.Dash.getStatusColor(status);
            var size = options.size || 'sm';
            var showDot = options.dot !== false;
            var label = window.Dash.STATUS_LABELS[status] || c.label || String(status || '-');
            var padding = size === 'sm' ? 'px-2 py-0.5' : 'px-2.5 py-1';
            var textSize = size === 'sm' ? 'text-xs' : 'text-sm';
            var dotHtml = showDot ? '<span class="h-2 w-2 rounded-full ' + c.dot + ' mr-1.5"></span>' : '';
            return '<span class="inline-flex items-center ' + padding + ' rounded-full ' + c.bg + ' ' + c.text + ' font-medium ' + textSize + '">' + dotHtml + label + '</span>';
        },

        // Render role badge
        roleBadge: function (role) {
            var colors = window.Dash.ROLE_COLORS;
            var r = String(role || '-');
            return '<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ' + (colors[r] || 'bg-slate-200 text-slate-600') + '">' + esc(r) + '</span>';
        },

        // Export to CSV (requires XLSX)
        exportCSV: function (filename, headers, rows) {
            if (typeof XLSX === 'undefined') {
                alert('Library XLSX tidak tersedia. Pastikan CDN termuat.');
                return;
            }
            var workbook = XLSX.utils.book_new();
            var sheet = XLSX.utils.aoa_to_sheet([headers].concat(rows));
            XLSX.utils.book_append_sheet(workbook, sheet, 'Laporan');
            XLSX.writeFile(workbook, filename.replace(/\.csv$/i, '.xlsx'));
        },

        // Get status label
        getStatusLabel: function (status) {
            return window.Dash.STATUS_LABELS[status] || String(status || '-');
        },

        // ===== EXISTING METHODS (kept for backward compatibility) =====
        badge: function (status) {
            var c = window.Dash.getStatusColor(status);
            return c.bg + ' ' + c.text;
        },

        fmtDateTime: function (v) {
            if (!v) return '-';
            var d = new Date(v);
            if (isNaN(d.getTime())) return '-';
            if (window.Dash.dateFmt === 'Y-m-d') return d.toLocaleString('sv-SE', { timeZone: window.Dash.tz, hour12: false }).slice(0, 16).replace('T', ' ');
            if (window.Dash.dateFmt === 'd/m/Y') return d.toLocaleString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            return d.toLocaleString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        },
        fmtTime: function (v) {
            if (!v) return '-';
            return new Date(v).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },
        fmtDate: function (v) {
            if (!v) return '-';
            var d = new Date(v);
            if (isNaN(d.getTime())) return '-';
            if (window.Dash.dateFmt === 'Y-m-d') return d.toLocaleDateString('sv-SE', { timeZone: window.Dash.tz });
            if (window.Dash.dateFmt === 'd/m/Y') return d.toLocaleDateString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: '2-digit', year: 'numeric' });
            return d.toLocaleDateString('id-ID', { timeZone: window.Dash.tz, day: '2-digit', month: 'short', year: 'numeric' });
        },
        durasi: function (waktuIn, waktuOut) {
            if (!waktuIn || !waktuOut) return '-';
            var m = Math.round((new Date(waktuOut) - new Date(waktuIn)) / 60000);
            return Math.floor(m / 60) + ' jam ' + (m % 60) + ' mnt';
        },
        namaPeserta: function (row) {
            if (row.peserta && row.peserta.nama_lengkap) return row.peserta.nama_lengkap;
            if (row.nama_lengkap) return row.nama_lengkap;
            return '-';
        },
        nimPeserta: function (row) {
            if (row.peserta && row.peserta.nim) return row.peserta.nim;
            if (row.nim) return row.nim;
            return '-';
        },
        fotoPeserta: function (row) {
            if (row.peserta && row.peserta.foto_profil) return row.peserta.foto_profil;
            if (row.foto_profil) return row.foto_profil;
            if (row.foto) return row.foto;
            return '';
        },
        avatar: function (name, foto, cls) {
            var c = cls || 'h-9 w-9';
            if (foto) {
                var src = (foto.indexOf('http') === 0 || foto.indexOf('/') === 0) ? foto : '/storage/' + String(foto).replace(/^public\//, '');
                return '<img src="' + esc(src) + '" alt="foto" class="' + c + ' rounded-full bg-slate-200 object-cover" onerror="this.style.display=\'none\'">';
            }
            var initial = (name || '?').charAt(0).toUpperCase();
            return '<span class="' + c + ' flex items-center justify-center rounded-full bg-[#0f2352] text-xs font-bold text-white">' + esc(initial) + '</span>';
        },
        isAlpa: function (row) {
            return String(row.catatan_masuk || row.catatan || '').indexOf('ALPA|') === 0;
        },
        isIzin: function (row) {
            return String(row.cataten_masuk || row.catatan || '').indexOf('IZIN|') === 0;
        },
        isSakit: function (row) {
            return String(row.catatan_masuk || row.catatan || '').indexOf('SAKIT|') === 0;
        },
        isTerlambat: function (row) {
            return row.is_terlambat === true || row.status === 'terlambat' || String(row.catatan_masuk || row.catatan || '').indexOf('Terlambat') === 0;
        },
        isPulangCepat: function (row) {
            return row.is_pulang_cepat === true || String(row.catatan_keluar || row.catatan || '').indexOf('Pulang cepat') !== -1;
        },
        detailHeader: function(name, foto, subtitle) {
            return '<div class="mb-4 flex items-center gap-3 rounded-xl bg-slate-50 p-3">'
                + window.Dash.avatar(name, foto, 'h-12 w-12')
                + '<div><p class="font-semibold text-slate-800">' + esc(name || '-') + '</p>'
                + '<p class="text-xs text-slate-500">' + esc(subtitle || '') + '</p></div></div>';
        },
        detailGrid: function(rows) {
            var html = '<dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">';
            rows.forEach(function(row) {
                if (row.wide) html += '<div class="col-span-2 rounded-lg bg-slate-50 px-3 py-2"><dt class="text-slate-500">' + row.label + '</dt><dd class="font-medium">' + esc(row.value || '-') + '</dd></div>';
                else html += '<div class="rounded-lg bg-slate-50 px-3 py-2"><dt class="text-slate-500">' + row.label + '</dt><dd class="font-medium">' + esc(row.value || '-') + '</dd></div>';
            });
            html += '</dl>';
            return html;
        },
        aksi3: function (id) {
            return '<button data-act="view" data-id="' + esc(id) + '" title="Detail" class="rounded-md bg-blue-600 p-1.5 text-white hover:bg-blue-700">'
                + '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button>'
                + '<button data-act="edit" data-id="' + esc(id) + '" title="Edit" class="rounded-md bg-amber-500 p-1.5 text-white hover:bg-amber-600">'
                + '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L20 8l-4-4L4 16v4ZM13.5 6.5l4 4"/></svg></button>'
                + '<button data-act="del" data-id="' + esc(id) + '" title="Hapus" class="rounded-md bg-red-600 p-1.5 text-white hover:bg-red-700">'
                + '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2m3 0-1 13a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1L6 7"/></svg></button>';
        },
        get: async function (url) {
            var res = await fetch(url, { headers: window.Absensi.headers(), cache: 'no-store' });
            var json = await res.json().catch(function () { return {}; });
            json.__status = res.status;
            json.__ok = res.ok;
            return json;
        },
        topbar: function (name) {
            var el = document.getElementById('topbar-username');
            if (el) el.textContent = name;
        },
        pager: function (state, onChange) {
            var prev = document.getElementById('prev');
            var next = document.getElementById('next');
            var info = document.getElementById('page-info');
            var nums = document.getElementById('page-numbers');
            var total = (state.pagination && state.pagination.total) || state.total || 0;
            var per = (state.pagination && state.pagination.per_page) || state.perPage || 10;
            if (info) {
                if (total > 0) {
                    var from = (state.page - 1) * per + 1;
                    var to = Math.min(state.page * per, total);
                    info.textContent = 'Menampilkan ' + from + '-' + to + ' dari ' + total + ' data';
                } else {
                    info.textContent = 'Halaman ' + state.page + ' dari ' + state.lastPage;
                }
            }
            if (nums) {
                nums.innerHTML = '';
                var start = Math.max(1, state.page - 2);
                var end = Math.min(state.lastPage, start + 4);
                start = Math.max(1, end - 4);
                for (var p = start; p <= end; p++) {
                    (function (pg) {
                        var b = document.createElement('button');
                        b.textContent = pg;
                        b.className = 'rounded-lg px-3 py-1.5 ' + (pg === state.page ? 'bg-[#2563eb] font-semibold text-white' : 'border border-slate-300 text-slate-600 hover:bg-slate-50');
                        b.onclick = function () { if (state.page !== pg) { state.page = pg; onChange(); } };
                        nums.appendChild(b);
                    })(p);
                }
            }
            if (prev) {
                prev.disabled = state.page <= 1;
                prev.className = 'rounded-lg border border-slate-300 px-4 py-1.5 text-sm ' + (state.page <= 1 ? 'cursor-not-allowed text-slate-300' : 'text-slate-600 hover:bg-slate-50');
                prev.onclick = function () { if (state.page > 1) { state.page--; onChange(); } };
            }
            if (next) {
                next.disabled = state.page >= state.lastPage;
                next.className = 'rounded-lg border border-slate-300 px-4 py-1.5 text-sm ' + (state.page >= state.lastPage ? 'cursor-not-allowed text-slate-300' : 'text-slate-600 hover:bg-slate-50');
                next.onclick = function () { if (state.page < state.lastPage) { state.page++; onChange(); } };
            }
        },
        toCSV: function (filename, headers, rows) {
            var workbook = XLSX.utils.book_new();
            var sheet = XLSX.utils.aoa_to_sheet([headers].concat(rows));
            XLSX.utils.book_append_sheet(workbook, sheet, 'Laporan');
            XLSX.writeFile(workbook, filename.replace(/\.csv$/i, '.xlsx'));
        },
        chart: function (id, config) {
            var el = document.getElementById(id);
            if (!el) return null;
            if (typeof Chart === 'undefined') {
                el.parentElement.innerHTML = '<p class="py-6 text-center text-sm text-slate-500">Grafik membutuhkan koneksi internet (Chart.js CDN).</p>';
                return null;
            }
            return new Chart(el.getContext('2d'), config);
        },
        last7Days: function () {
            var days = [];
            for (var i = 6; i >= 0; i--) {
                var d = new Date();
                d.setDate(d.getDate() - i);
                days.push(d.toISOString().slice(0, 10));
            }
            return days;
        },
    };
    window.Dash.init();
})();