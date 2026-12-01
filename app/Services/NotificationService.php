<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Notifications\ShipmentAlert;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /** Penerima: semua admin/operator dan pelanggan pemilik shipment. */
    private function recipients(Shipment $s)
    {
        return User::where('role', '!=', 'customer')->get()->push($s->customer)->unique('id');
    }

    public function delayed(Shipment $s): void
    {
        if (!$s->isDelayed()) {
            return;
        }
        $h = $s->delayHours();
        $sev = config('cargotrace.severities')[Shipment::severityFor($h)] ?? '-';
        Notification::send($this->recipients($s), new ShipmentAlert(
            "{$s->shipment_number} terlambat {$h} jam", "Tingkat keterlambatan: {$sev}", $s->id, 'amber'
        ));
    }

    public function exception(ShipmentException $e): void
    {
        $s = $e->shipment;
        Notification::send($this->recipients($s), new ShipmentAlert(
            $e->typeLabel().' pada '.$s->shipment_number, 'Tingkat: '.$e->severityLabel(), $s->id, 'red'
        ));
    }
}
