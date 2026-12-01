<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CameraService;
use App\Services\TamuService;
use Illuminate\Http\Request;

class TamuDashboardController extends Controller
{
    protected $tamu;

    protected $cameras;

    public function __construct(TamuService $tamu, CameraService $cameras)
    {
        $this->tamu = $tamu;
        $this->cameras = $cameras;
    }

    public function stats()
    {
        try {
            return response()->json(['success' => true, 'data' => $this->tamu->getDashboardStats()]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TAMU_STATS_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function today(Request $request)
    {
        try {
            $result = $this->tamu->getTodayList(
                (int) $request->input('limit', 10),
                (int) $request->input('page', 1)
            );

            return response()->json([
                'success' => true,
                'data' => $result->items(),
                'pagination' => [
                    'current_page' => $result->currentPage(),
                    'per_page' => $result->perPage(),
                    'total' => $result->total(),
                    'last_page' => $result->lastPage(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TAMU_TODAY_FAILED', 'message' => $e->getMessage()],
            ], 500);
        }
    }

    public function cameras()
    {
        return response()->json(['success' => true, 'data' => $this->cameras->list()]);
    }
}
