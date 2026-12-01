<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(private TrackingService $tracking, private NotificationService $notifications) {}

    public static function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', array_keys(config('cargotrace.exception_types')))],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function create(Shipment $shipment, array $d, User $actor): ShipmentException
    {
        $ex = $shipment->exceptions()->create([
            'type' => $d['type'],
            'severity' => $d['severity'],
            'status' => 'OPEN',
            'description' => $d['description'] ?? null,
            'detected_at' => now(),
            'reported_by' => $actor->id,
        ]);

        // Catat juga di timeline sebagai event exception (tidak mengubah status shipment).
        if (!in_array($shipment->status, ['DELIVERED', 'CANCELLED'], true)) {
            $last = $shipment->events()->latest('occurred_at')->first();
            $at = $last && $last->occurred_at->gt(now()) ? $last->occurred_at : now();
            $this->tracking->add($shipment, [
                'event_type' => 'EXCEPTION',
                'occurred_at' => $at,
                'latitude' => $last?->latitude,
                'longitude' => $last?->longitude,
                'description' => $ex->typeLabel().($ex->description ? ': '.$ex->description : ''),
            ], $actor, true);
        }

        AuditLog::record('exception.create', $ex, ['shipment' => $shipment->shipment_number]);
        $this->notifications->exception($ex);

        return $ex;
    }

    public function changeStatus(ShipmentException $ex, string $to): ShipmentException
    {
        if (!in_array($to, config('cargotrace.exception_transitions')[$ex->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'Perubahan status exception tidak valid.']);
        }
        $ex->status = $to;
        $ex->resolved_at = $to === 'RESOLVED' ? now() : null;
        $ex->save();
        AuditLog::record('exception.status', $ex, ['to' => $to]);

        return $ex;
    }
}
