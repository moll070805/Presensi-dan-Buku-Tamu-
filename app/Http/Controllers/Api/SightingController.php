<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HikvisionEvent;
use App\Services\SightingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SightingController extends Controller
{
    protected $sightings;

    public function __construct(SightingService $sightings)
    {
        $this->sightings = $sightings;
    }

    public function store(Request $request)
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

        try {
            $request->validate([
                'camera_id' => 'nullable|string|max:50',
                'occurred_at' => 'nullable|date',
                'foto' => 'required|image|max:8192|mimes:jpg,jpeg,png',
            ]);

            $result = $this->sightings->handleSighting(
                $request->input('camera_id', 'cctv'),
                $request->file('foto'),
                $request->input('occurred_at')
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'type' => $result['identity']['type'],
                    'sighting_id' => $result['sighting']?->event_id,
                    'alert_id' => null,
                    'warning' => $result['warning'] ?? null,
                ],
                'message' => 'Sighting CCTV diproses',
            ]);
        } catch (\Exception $e) {
            $code = (int) $e->getCode();

            return response()->json([
                'success' => false,
                'error' => ['code' => 'SIGHTING_FAILED', 'message' => $e->getMessage()],
            ], in_array($code, [400, 404, 422]) ? $code : 500);
        }
    }

    protected function filteredQuery(Request $request)
    {
        $query = HikvisionEvent::with('presensi')->orderBy('occurred_at', 'desc');
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('occurred_at', [
                Carbon::parse($request->input('start_date'))->startOfDay(),
                Carbon::parse($request->input('end_date'))->endOfDay(),
            ]);
        }
        if ($request->filled('employee_no')) {
            $query->where('employee_no', 'LIKE', '%'.$request->input('employee_no').'%');
        }
        if ($request->filled('result')) {
            $query->where('result', $request->input('result'));
        }

        return $query;
    }

    public function index(Request $request)
    {
        $limit = (int) $request->input('limit', 20);
        $data = $this->filteredQuery($request)->paginate(min(100, max(1, $limit)));

        return response()->json(['success' => true, 'data' => $data->items(), 'pagination' => [
            'current_page' => $data->currentPage(), 'per_page' => $data->perPage(),
            'total' => $data->total(), 'last_page' => $data->lastPage(),
        ]]);
    }

    public function alerts(Request $request)
    {
        $limit = (int) $request->input('limit', 20);
        $query = $this->filteredQuery($request)
            ->whereIn('result', ['tidak_dikenal', 'gagal']);
        $data = $query->paginate(min(100, max(1, $limit)));

        return response()->json(['success' => true, 'data' => $data->items(), 'pagination' => [
            'current_page' => $data->currentPage(), 'per_page' => $data->perPage(),
            'total' => $data->total(), 'last_page' => $data->lastPage(),
        ]]);
    }

    public function readAlert(string $id)
    {
        $event = HikvisionEvent::where('event_id', $id)->first();
        if (! $event) {
            return response()->json([
                'success' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'Alert tidak ditemukan'],
            ], 404);
        }
        $event->update(['processed_at' => now()]);

        return response()->json(['success' => true, 'message' => 'Alert ditandai dibaca']);
    }
}
