<?php

namespace App\Services;

use App\Models\Shipment;
use App\Support\Fmt;

/** Aturan ETA dan keterlambatan. Deterministik, bisa diuji, batas jam dari config/.env. */
class EtaService
{
    public function thresholds(): array
    {
        return config('cargotrace.delay');
    }

    /** Terlambat = shipment masih aktif dan ETA terkini lebih lambat dari rencana tiba. */
    public function isDelayed(Shipment $s): bool
    {
        return !in_array($s->status, ['DELIVERED', 'CANCELLED'], true)
            && $s->estimated_arrival
            && $s->estimated_arrival->gt($s->expected_arrival);
    }

    /** Durasi keterlambatan (jam). Untuk shipment terkirim: delivered_at dibanding rencana tiba. */
    public function delayHours(Shipment $s): float
    {
        $ref = $s->status === 'DELIVERED' ? $s->delivered_at : $s->estimated_arrival;
        if (!$ref || $s->status === 'CANCELLED') {
            return 0.0;
        }
        $h = $s->expected_arrival->diffInMinutes($ref, false) / 60;

        return max(0.0, round($h, 1));
    }

    public function severityFor(float $hours): ?string
    {
        if ($hours <= 0) {
            return null;
        }
        $t = $this->thresholds();

        return $hours <= $t['low_max'] ? 'LOW' : ($hours <= $t['medium_max'] ? 'MEDIUM' : 'HIGH');
    }

    /** Kalimat alasan: nilai yang dipakai dan aturan yang berlaku (slide 8 PPT). */
    public function explain(Shipment $s): ?string
    {
        if (!$this->isDelayed($s)) {
            return null;
        }
        $h = $this->delayHours($s);
        $t = $this->thresholds();
        $label = config('cargotrace.severities')[$this->severityFor($h)] ?? '-';

        return sprintf(
            'ETA terkini %s lebih lambat %s jam dari rencana tiba %s. Aturan: 0 sampai %d jam = Rendah, lebih dari %d sampai %d jam = Sedang, lebih dari %d jam = Tinggi. Hasil: %s.',
            Fmt::dt($s->estimated_arrival, 'd M H:i'),
            str_replace('.', ',', (string) $h),
            Fmt::dt($s->expected_arrival, 'd M H:i'),
            $t['low_max'], $t['low_max'], $t['medium_max'], $t['medium_max'],
            $label
        );
    }
}
