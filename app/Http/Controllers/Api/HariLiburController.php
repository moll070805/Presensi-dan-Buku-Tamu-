<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HariLiburController extends Controller
{
    public function index()
    {
        return response()->json(['success' => true, 'data' => HariLibur::orderBy('tanggal')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date|unique:hari_liburs,tanggal',
            'nama' => 'required|string|max:150',
            'jenis' => ['required', Rule::in(['nasional', 'cuti_bersama', 'khusus_kantor'])],
            'is_active' => 'sometimes|boolean',
        ]);
        $holiday = HariLibur::create($data);

        return response()->json(['success' => true, 'data' => $holiday, 'message' => 'Hari libur ditambahkan'], 201);
    }

    public function update(Request $request, int $id)
    {
        $holiday = HariLibur::find($id);
        if (! $holiday) {
            return response()->json(['success' => false, 'message' => 'Hari libur tidak ditemukan'], 404);
        }
        $data = $request->validate([
            'tanggal' => ['sometimes', 'date', Rule::unique('hari_liburs', 'tanggal')->ignore($id)],
            'nama' => 'sometimes|string|max:150',
            'jenis' => ['sometimes', Rule::in(['nasional', 'cuti_bersama', 'khusus_kantor'])],
            'is_active' => 'sometimes|boolean',
        ]);
        $holiday->update($data);

        return response()->json(['success' => true, 'data' => $holiday->fresh(), 'message' => 'Hari libur diperbarui']);
    }

    public function destroy(int $id)
    {
        $holiday = HariLibur::find($id);
        if (! $holiday) {
            return response()->json(['success' => false, 'message' => 'Hari libur tidak ditemukan'], 404);
        }
        $holiday->delete();

        return response()->json(['success' => true, 'message' => 'Hari libur dihapus']);
    }
}
