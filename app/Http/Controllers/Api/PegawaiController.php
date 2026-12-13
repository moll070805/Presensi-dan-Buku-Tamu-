<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agama;
use App\Models\Jabatan;
use App\Models\PangkatGolongan;
use App\Models\Pegawai;
use App\Models\StatusPegawai;
use App\Models\UnitOrganisasi;
use App\Services\HikEnrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    public function references()
    {
        return response()->json(['success' => true, 'data' => [
            'agama' => Agama::orderBy('nama_agama')->get(),
            'jabatan' => Jabatan::orderBy('nama_jabatan')->get(),
            'unit' => UnitOrganisasi::orderBy('nama_unit')->get(),
            'status' => StatusPegawai::orderBy('nama_status')->get(),
            'pangkat' => PangkatGolongan::orderBy('nama_pangkat')->get(),
        ]]);
    }

    public function index(Request $request)
    {
        $query = Pegawai::with(['agama', 'jabatan', 'unit', 'statusPegawai', 'pangkat', 'user']);
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('employee_no', 'like', "%{$search}%");
            });
        }
        $items = $query->orderBy('nama')->paginate((int) $request->input('limit', 10));

        return response()->json(['success' => true, 'data' => $items->items(), 'pagination' => [
            'current_page' => $items->currentPage(), 'per_page' => $items->perPage(),
            'total' => $items->total(), 'last_page' => $items->lastPage(),
        ]]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        if (! isset($data['employee_no']) || empty($data['employee_no'])) {
            $data['employee_no'] = 'PG'.$data['nip'];
        }
        if ($request->hasFile('photo_profile')) {
            $data['photo_profile'] = Storage::disk('public')->putFile('pegawai', $request->file('photo_profile'));
        }
        $pegawai = Pegawai::create($data);

        return response()->json(['success' => true, 'data' => $pegawai->load(['agama', 'jabatan', 'unit', 'statusPegawai', 'pangkat']), 'message' => 'Pegawai ditambahkan'], 201);
    }

    public function update(Request $request, int $id)
    {
        $pegawai = Pegawai::find($id);
        if (! $pegawai) {
            return response()->json(['success' => false, 'message' => 'Pegawai tidak ditemukan'], 404);
        }
        $data = $this->validateData($request, $id);
        if ($request->hasFile('photo_profile')) {
            $data['photo_profile'] = Storage::disk('public')->putFile('pegawai', $request->file('photo_profile'));
        }
        $pegawai->update($data);

        return response()->json(['success' => true, 'data' => $pegawai->fresh()->load(['agama', 'jabatan', 'unit', 'statusPegawai']), 'message' => 'Pegawai diperbarui']);
    }

    public function destroy(int $id)
    {
        $pegawai = Pegawai::find($id);
        if (! $pegawai) {
            return response()->json(['success' => false, 'message' => 'Pegawai tidak ditemukan'], 404);
        }
        $pegawai->delete();

        return response()->json(['success' => true, 'message' => 'Pegawai dihapus']);
    }

    public function enroll(int $id, HikEnrollService $enroll)
    {
        $pegawai = Pegawai::find($id);
        if (! $pegawai) {
            return response()->json(['success' => false, 'message' => 'Pegawai tidak ditemukan'], 404);
        }
        if (! $pegawai->photo_profile) {
            return response()->json(['success' => false, 'message' => 'Foto wajah pegawai belum tersedia'], 422);
        }

        $result = $enroll->enrollPegawai($id);

        return response()->json($result, ($result['ok'] ?? false) ? 200 : 502);
    }

    protected function validateData(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'nip' => ['required', 'string', 'max:18', Rule::unique('pegawai', 'nip')->ignore($id, 'pegawai_id')],
            'photo_profile' => 'nullable|image|max:4096|mimes:jpg,jpeg,png',
            'employee_no' => ['nullable', 'string', 'max:32', Rule::unique('pegawai', 'employee_no')->ignore($id, 'pegawai_id')],
            'nama' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20', 'email' => 'nullable|email|max:100',
            'agama_id' => 'nullable|integer|exists:agama,agama_id',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan', 'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date', 'status_pegawai_id' => 'nullable|integer|exists:status_pegawai,status_pegawai_id',
            'jabatan_id' => 'nullable|integer|exists:jabatan,jabatan_id', 'unit_organisasi_id' => 'nullable|integer|exists:unit_organisasi,unit_organisasi_id',
            'pangkat_golongan_id' => 'nullable|integer|exists:pangkat_golongan,pangkat_golongan_id',
            'npwp' => 'nullable|string|max:30', 'notification_method' => 'nullable|string|max:20',
            'is_profile_complete' => 'sometimes|boolean',
        ]);
    }
}
