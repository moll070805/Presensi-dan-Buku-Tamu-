<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HikEventService;
use Illuminate\Http\Request;

class HikEventController extends Controller
{
    protected $hikEvents;

    public function __construct(HikEventService $hikEvents)
    {
        $this->hikEvents = $hikEvents;
    }

    public function tap(Request $request)
    {
        $secret = env('HIK_EVENT_SECRET', '');
        if ($secret !== '') {
            $given = $request->header('X-Hik-Secret', $request->input('secret', ''));
            if (! hash_equals($secret, (string) $given)) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Secret tidak valid'],
                ], 401);
            }
        }

        if ($request->input('pre_decided') !== '1') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'NOT_VIA_FORWARDER', 'message' => 'Absen hanya dari tap wajah terminal via forwarder :8001'],
            ], 403);
        }

        try {
            $validated = $request->validate([
                'employee_no' => 'nullable|string|max:50',
                'employeeNoString' => 'nullable|string|max:50',
                'device_id' => 'nullable|string|max:100',
                'deviceId' => 'nullable|string|max:100',
                'occurred_at' => 'nullable|date',
                'occurTime' => 'nullable|string|max:50',
                'tujuan' => 'nullable|string|max:500',
                'bertemu' => 'nullable|string|max:100',
                'snapshot' => 'required|image|max:8192|mimes:jpg,jpeg,png',
                'wajah_id' => 'nullable|integer',
                'face_data_id' => 'nullable|string|max:36',
                'serial' => 'nullable|string|max:100',
                'pre_decided' => 'nullable|string|max:5',
                'keputusan_aksi' => 'nullable|string|max:20',
                'keputusan_status' => 'nullable|string|max:20',
                'keputusan_alasan' => 'nullable|string|max:500',
            ]);

            $data = [
                'employee_no' => $validated['employee_no'] ?? $validated['employeeNoString'] ?? '',
                'device_id' => $validated['device_id'] ?? $validated['deviceId'] ?? null,
                'occurred_at' => $validated['occurred_at'] ?? $validated['occurTime'] ?? null,
                'tujuan' => $validated['tujuan'] ?? null,
                'bertemu' => $validated['bertemu'] ?? null,
                'wajah_id' => $validated['wajah_id'] ?? null,
                'face_data_id' => $validated['face_data_id'] ?? null,
                'serial' => $validated['serial'] ?? null,
                'pre_decided' => $validated['pre_decided'] ?? null,
                'keputusan_aksi' => $validated['keputusan_aksi'] ?? null,
                'keputusan_status' => $validated['keputusan_status'] ?? null,
                'keputusan_alasan' => $validated['keputusan_alasan'] ?? null,
            ];

            $result = $this->hikEvents->handleTap($data, $request->file('snapshot'));

            return response()->json([
                'success' => true,
                'data' => [
                    'type' => $result['type'],
                    'action' => $result['action'],
                    'presensi_id' => $result['presensi']->id ?? null,
                    'kunjungan_id' => $result['kunjungan']->id ?? null,
                ],
                'message' => 'Event Hikvision diproses',
            ]);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();

            return response()->json([
                'success' => false,
                'error' => ['code' => 'HIK_EVENT_FAILED', 'message' => $e->getMessage()],
            ], in_array($code, [400, 401, 403, 404, 409, 422]) ? $code : 500);
        }
    }
}
