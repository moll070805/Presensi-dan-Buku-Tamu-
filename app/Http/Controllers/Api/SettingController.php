<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PesertaMagang;
use App\Models\Presensi;
use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SettingController extends Controller
{
    protected $settings;

    public function __construct(SettingService $settings)
    {
        $this->settings = $settings;
    }

    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => $this->settings->all(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.app.name' => 'sometimes|string|max:100',
            'settings.app.instansi' => 'sometimes|nullable|string|max:150',
            'settings.app.alamat' => 'sometimes|nullable|string|max:255',
            'settings.app.timezone' => 'sometimes|string|max:50',
            'settings.app.date_format' => 'sometimes|string|max:20',
            'settings.app.log_retention_days' => 'sometimes|string|max:10',
            'settings.hik.sync_interval' => 'sometimes|string|max:10',
            'settings.hik.auto_sync' => 'sometimes|in:0,1,true,false',
            'settings.backup.auto' => 'sometimes|in:0,1,true,false',
            'settings.security.require_face' => 'sometimes|in:0,1,true,false',
            'settings.kerja.jam_masuk' => 'sometimes|date_format:H:i',
            'settings.kerja.jam_pulang' => 'sometimes|date_format:H:i',
            'settings.kerja.toleransi_menit' => 'sometimes|integer|min:0|max:120',
            'settings.absen.masuk_awal' => 'sometimes|date_format:H:i',
            'settings.absen.masuk_akhir' => 'sometimes|date_format:H:i',
            'settings.absen.terlambat_akhir' => 'sometimes|date_format:H:i',
            'settings.absen.checkout_awal' => 'sometimes|date_format:H:i',
            'settings.absen.checkout_akhir' => 'sometimes|date_format:H:i',
            'settings.hik.ip' => 'sometimes|nullable|string|max:50',
            'settings.hik.port' => 'sometimes|nullable|string|max:10',
            'settings.hik.model' => 'sometimes|nullable|string|max:50',
            'settings.hik.username' => 'sometimes|nullable|string|max:50',
            'settings.hik.last_ok_at' => 'sometimes|nullable|string|max:25',
            'settings.notif.email_harian' => 'sometimes|in:0,1,true,false',
            'settings.notif.push_terlambat' => 'sometimes|in:0,1,true,false',
            'settings.notif.pengingat_otomatis' => 'sometimes|in:0,1,true,false',
        ]);

        $saved = $this->settings->update($request->input('settings', []));

        return response()->json([
            'success' => true,
            'data' => $saved,
            'message' => 'Pengaturan berhasil disimpan',
        ]);
    }

    public function uploadLogo(Request $request)
    {
        $request->validate(['logo' => 'required|image|max:2048|mimes:jpg,jpeg,png']);
        $path = $request->file('logo')->store('logo', 'public');
        $this->settings->update(['app.logo' => $path]);

        return response()->json(['success' => true, 'data' => ['path' => $path], 'message' => 'Logo disimpan']);
    }

    public function downloadBackup()
    {
        try {
            $tables = ['settings', 'users', 'peserta', 'presensi', 'camera_absensi', 'hikvision_events'];
            $dump = ['exported_at' => now()->toDateTimeString(), 'tables' => []];
            foreach ($tables as $t) {
                try {
                    $dump['tables'][$t] = DB::table($t)->limit(5000)->get();
                } catch (\Throwable $e) {
                    $dump['tables'][$t] = ['error' => 'tidak tersedia: '.$e->getMessage()];
                }
            }
            try {
                $dump['tables']['tamu'] = DB::connection('mysql_tamu')->table('tamu')->limit(5000)->get();
                $dump['tables']['kunjungan'] = DB::connection('mysql_tamu')->table('kunjungan')->limit(5000)->get();
            } catch (\Throwable $e) {
            }
            $this->settings->update(['backup.last_at' => now()->toDateTimeString()]);

            return response()->json(['success' => true, 'data' => $dump])
                ->header('Content-Disposition', 'attachment; filename="backup-absensi-'.now()->format('Ymd_His').'.json"');
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'BACKUP_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function reminder()
    {
        $all = $this->settings->all();
        if (($all['notif.pengingat_otomatis'] ?? '0') !== '1') {
            return response()->json(['success' => true, 'data' => ['active' => false]]);
        }
        $j = $this->settings->jamKerja();
        $now = Carbon::now()->setTimezone($all['app.timezone'] ?: 'Asia/Jakarta');
        $batas = Carbon::parse($now->format('Y-m-d').' '.$j['jam_masuk'])->addMinutes($j['toleransi_menit']);
        if ($now->lt($batas)) {
            return response()->json(['success' => true, 'data' => ['active' => false]]);
        }
        $total = PesertaMagang::where('status', 'aktif')->count();
        $masuk = Presensi::whereDate('waktu_in', $now->format('Y-m-d'))->distinct('peserta_id')->count('peserta_id');
        $belum = max(0, $total - $masuk);

        return response()->json(['success' => true, 'data' => [
            'active' => $belum > 0,
            'belum_absen' => $belum,
            'batas' => $batas->format('H:i'),
            'message' => $belum > 0 ? $belum.' peserta belum absen (batas '.$batas->format('H:i').')' : 'Semua peserta sudah absen',
        ]]);
    }

    public function cameraStatus()
    {
        $all = $this->settings->all();
        $ip = trim((string) ($all['hik.ip'] ?? ''));
        if ($ip === '') {
            return response()->json([
                'success' => true,
                'data' => [
                    'connected' => false,
                    'ip' => '',
                    'port' => $all['hik.port'] ?? '80',
                    'model' => $all['hik.model'] ?? '',
                    'reason' => 'IP belum diisi',
                    'source' => 'none',
                    'latency_ms' => null,
                    'last_ok_at' => $all['hik.last_ok_at'] ?? '',
                ],
            ]);
        }

        $probe = Cache::remember('hik_status_probe', 15, function () use ($all, $ip) {
            $start = microtime(true);
            $url = 'http://'.$ip.'/ISAPI/System/deviceInfo?format=json';
            try {
                $res = Http::connectTimeout(3)->timeout(3)
                    ->withDigestAuth($all['hik.username'] ?: 'admin', (string) env('HIK_PASS', ''))
                    ->get($url);
                $ok = $res->status() >= 200 && $res->status() < 300;
                $reason = $ok ? 'OK' : 'HTTP '.$res->status();
            } catch (\Throwable $e) {
                $ok = false;
                $reason = str_contains($e->getMessage(), 'cURL error 28') ? 'timeout: terminal tidak menjawab' : 'terputus: '.substr($e->getMessage(), 0, 120);
            }

            return ['ok' => $ok, 'reason' => $reason, 'latency_ms' => (int) round((microtime(true) - $start) * 1000)];
        });

        if ($probe['ok']) {
            $this->settings->markHikOk();
            $all = $this->settings->all();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'connected' => $probe['ok'],
                'ip' => $ip,
                'port' => $all['hik.port'] ?? '80',
                'model' => $all['hik.model'] ?? '',
                'reason' => $probe['reason'],
                'source' => 'isapi',
                'latency_ms' => $probe['latency_ms'],
                'last_ok_at' => $all['hik.last_ok_at'] ?? '',
            ],
        ]);
    }
}
