<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(private ShipmentService $shipments) {}

    public static function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:30'],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:1000'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }

    /** Menambah event baru. Event lama tidak pernah ditimpa; status divalidasi di sini. */
    public function add(Shipment $shipment, array $d, User $actor, bool $isException = false): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $d, $actor, $isException) {
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $type = $d['event_type'];
            $isStatus = array_key_exists($type, config('cargotrace.statuses'));

            if ($isStatus) {
                if (!$this->shipments->canTransition($shipment->status, $type)) {
                    throw ValidationException::withMessages([
                        'event_type' => "Transisi status {$shipment->status} ke {$type} tidak diizinkan.",
                    ]);
                }
            } elseif (!in_array($type, ['LOCATION_UPDATE', 'EXCEPTION'], true)) {
                throw ValidationException::withMessages(['event_type' => 'Jenis event tidak dikenal.']);
            } elseif (in_array($shipment->status, ['DELIVERED', 'CANCELLED'], true)) {
                throw ValidationException::withMessages(['event_type' => 'Shipment sudah selesai, tidak bisa menambah event lokasi.']);
            }

            $at = $d['occurred_at'] instanceof Carbon ? $d['occurred_at'] : Carbon::parse($d['occurred_at']);
            if ($at->gt(now()->addMinutes(5))) {
                throw ValidationException::withMessages(['occurred_at' => 'Waktu kejadian tidak boleh di masa depan.']);
            }
            $last = $shipment->events()->latest('occurred_at')->first();
            if ($last && $at->lt($last->occurred_at)) {
                throw ValidationException::withMessages(['occurred_at' => 'Waktu kejadian tidak boleh lebih awal dari event terakhir.']);
            }

            $lat = $d['latitude'] ?? null;
            $lng = $d['longitude'] ?? null;
            if (!empty($d['location_id'])) {
                $loc = Location::find($d['location_id']);
                $lat = $loc->latitude;
                $lng = $loc->longitude;
            }

            $event = $shipment->events()->create([
                'event_type' => $type,
                'occurred_at' => $at,
                'location_id' => $d['location_id'] ?? null,
                'latitude' => $lat,
                'longitude' => $lng,
                'description' => $d['description'] ?? null,
                'is_exception' => $isException || $type === 'EXCEPTION',
                'created_by' => $actor->id,
            ]);

            if ($isStatus) {
                $shipment->status = $type;
                if ($type === 'DELIVERED') {
                    $shipment->delivered_at = $at;
                    $shipment->estimated_arrival = $at;
                }
            }
            if (!empty($d['estimated_arrival']) && $type !== 'DELIVERED') {
                $shipment->estimated_arrival = Carbon::parse($d['estimated_arrival']);
            }
            $shipment->save();

            if (!empty($d['estimated_arrival']) && $type !== 'DELIVERED' && $shipment->isDelayed()) {
                app(NotificationService::class)->delayed($shipment);
            }

            AuditLog::record('tracking.add', $shipment, ['event' => $type, 'status' => $shipment->status]);

            return $event;
        });
    }
}
