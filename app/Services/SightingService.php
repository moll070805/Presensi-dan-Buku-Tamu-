<?php

namespace App\Services;

use App\Models\CameraAbsensi;
use App\Models\HikvisionEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class SightingService
{
    protected $identity;

    public function __construct(IdentityService $identity)
    {
        $this->identity = $identity;
    }

    public function handleSighting(?string $cameraId, $file, ?string $occurredAt = null): array
    {
        $at = $occurredAt ? Carbon::parse($occurredAt) : Carbon::now();

        $path = null;
        if ($file) {
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $path = Storage::disk('public')->putFileAs('', $file, 'cctv/'.$at->format('Ymd_His').'_'.uniqid().'.'.$ext);
        }

        $result = $this->identity->identifyByFace($file);

        $cam = CameraAbsensi::where('device_identifier', $cameraId)->first()
            ?? CameraAbsensi::where('jenis_camera', 'cctv')->orderBy('camera_id')->first()
            ?? CameraAbsensi::orderBy('camera_id')->first();
        if (! $cam) {
            return ['sighting' => null, 'identity' => $result, 'alert' => null, 'warning' => 'tanpa_kamera'];
        }
        $cid = $cameraId ?: 'cctv';
        $serial = $cid.'-'.$at->format('YmdHis').'-'.substr(md5(json_encode([$cid, $result['id'], $at->format('U')])), 0, 8);

        $event = HikvisionEvent::updateOrCreate(
            ['camera_id' => (int) $cam->camera_id, 'serial_no' => $serial],
            [
                'employee_no' => null,
                'occurred_at' => $at,
                'processed_at' => Carbon::now(),
                'result' => $result['type'] === 'peserta' ? 'presensi' : ($result['type'] === 'tamu' ? 'tamu' : 'tidak_dikenal'),
                'error_message' => $path,
            ]
        );

        return ['sighting' => $event, 'identity' => $result, 'alert' => null];
    }
}
