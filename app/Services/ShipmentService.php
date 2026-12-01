<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public static function rules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'customer_id' => [$req, 'exists:users,id'],
            'carrier_id' => [$req, 'exists:carriers,id'],
            'origin_id' => [$req, 'exists:locations,id'],
            'destination_id' => [$req, 'exists:locations,id', 'different:origin_id'],
            'cargo_type' => [$req, 'string', 'max:100'],
            'transport_mode' => [$req, 'in:sea,air'],
            'weight_kg' => [$req, 'numeric', 'min:0.01', 'max:100000000'],
            'volume_cbm' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'freight_cost_idr' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'expected_departure' => [$req, 'date'],
            'expected_arrival' => [$req, 'date', 'after:expected_departure'],
            'items' => ['nullable', 'array'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public static function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute tidak valid.',
            'different' => 'Tujuan tidak boleh sama dengan asal.',
            'after' => 'Waktu tiba harus setelah waktu berangkat.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute terlalu kecil.',
            'in' => ':attribute tidak valid.',
        ];
    }

    /** Biaya dari input pengguna, atau estimasi otomatis (jarak + berat + moda) bila dikosongkan. */
    public function resolveCost(?float $given, Location $o, Location $d, float $kg, float $cbm, string $mode): int
    {
        if ($given !== null && $given > 0) {
            return (int) round($given);
        }

        return app(ShippingRateService::class)->estimateIdr(
            (float) $o->latitude, (float) $o->longitude, (float) $d->latitude, (float) $d->longitude, $kg, $cbm, $mode
        );
    }

    /** Cek jenis lokasi cocok dengan moda. Mengembalikan pesan error atau null. */
    public static function locationModeError(string $mode, Location $o, Location $d): ?string
    {
        $bad = fn (Location $l) => $mode === 'air' ? $l->type === 'port' : $l->type === 'airport';
        if ($bad($o) || $bad($d)) {
            return $mode === 'air'
                ? 'Pengiriman udara harus dari/ke bandara (atau gudang), bukan pelabuhan.'
                : 'Pengiriman laut harus dari/ke pelabuhan (atau gudang), bukan bandara.';
        }

        return null;
    }

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, config('cargotrace.transitions')[$from] ?? [], true);
    }

    public function nextNumber(): string
    {
        return 'SHP-'.now()->format('Y').'-'.str_pad((string) ((Shipment::max('id') ?? 0) + 1), 6, '0', STR_PAD_LEFT);
    }

    public function create(array $d, User $actor): Shipment
    {
        return DB::transaction(function () use ($d, $actor) {
            $o = Location::find($d['origin_id']);
            $dest = Location::find($d['destination_id']);
            $mode = $d['transport_mode'] ?? 'sea';
            $s = Shipment::create([
                'transport_mode' => $mode,
                'freight_cost_idr' => $this->resolveCost(isset($d['freight_cost_idr']) ? (float) $d['freight_cost_idr'] : null, $o, $dest, (float) $d['weight_kg'], (float) ($d['volume_cbm'] ?? 0), $mode),
                'shipment_number' => $this->nextNumber(),
                'customer_id' => $d['customer_id'],
                'carrier_id' => $d['carrier_id'],
                'origin_id' => $d['origin_id'],
                'destination_id' => $d['destination_id'],
                'cargo_type' => $d['cargo_type'],
                'weight_kg' => $d['weight_kg'],
                'volume_cbm' => $d['volume_cbm'] ?? 0,
                'expected_departure' => $d['expected_departure'],
                'expected_arrival' => $d['expected_arrival'],
                'estimated_arrival' => $d['expected_arrival'],
                'status' => 'CREATED',
                'created_by' => $actor->id,
            ]);

            foreach ($d['items'] ?? [] as $it) {
                $s->items()->create([
                    'description' => $it['description'],
                    'quantity' => $it['quantity'] ?? 1,
                    'weight_kg' => $it['weight_kg'] ?? 0,
                ]);
            }

            $s->events()->create([
                'event_type' => 'CREATED',
                'occurred_at' => now(),
                'location_id' => $o->id,
                'latitude' => $o->latitude,
                'longitude' => $o->longitude,
                'description' => 'Pengiriman dibuat dan menunggu pemesanan.',
                'created_by' => $actor->id,
            ]);

            AuditLog::record('shipment.create', $s, ['number' => $s->shipment_number]);

            return $s;
        });
    }

    public function update(Shipment $s, array $d): Shipment
    {
        $s->fill(collect($d)->only([
            'carrier_id', 'cargo_type', 'weight_kg', 'volume_cbm', 'expected_departure', 'expected_arrival',
        ])->all());
        if (isset($d['expected_arrival']) && in_array($s->status, ['CREATED', 'BOOKED', 'PICKED_UP'], true)) {
            $s->estimated_arrival = $d['expected_arrival'];
        }
        $s->freight_cost_idr = $this->resolveCost(
            isset($d['freight_cost_idr']) ? (float) $d['freight_cost_idr'] : null,
            $s->origin, $s->destination, (float) $s->weight_kg, (float) $s->volume_cbm, $s->transport_mode ?? 'sea'
        );
        $s->save();
        AuditLog::record('shipment.update', $s, array_keys($s->getChanges()));

        return $s;
    }

    /** Statistik dashboard, selalu dihitung dari database. */
    public function stats(User $user): array
    {
        $base = fn () => Shipment::visibleTo($user);
        $total = $base()->count();

        $late = 0;
        $perCarrier = [];
        foreach ($base()->with('carrier')->get() as $s) {
            $name = $s->carrier->name;
            $perCarrier[$name] ??= ['name' => $name, 'total' => 0, 'late' => 0];
            $perCarrier[$name]['total']++;
            if ($s->wasLate()) {
                $perCarrier[$name]['late']++;
                $late++;
            }
        }
        foreach ($perCarrier as &$c) {
            $c['rate'] = $c['total'] ? round($c['late'] / $c['total'] * 100, 1) : 0;
        }
        unset($c);

        $cost = (int) $base()->where('status', '!=', 'CANCELLED')->sum('freight_cost_idr');

        return [
            'total' => $total,
            'total_cost' => $cost,
            'avg_cost' => $total ? (int) round($cost / max(1, $base()->where('status', '!=', 'CANCELLED')->count())) : 0,
            'sea_count' => $base()->where('transport_mode', 'sea')->count(),
            'air_count' => $base()->where('transport_mode', 'air')->count(),
            'in_transit' => $base()->where('status', 'IN_TRANSIT')->count(),
            'delivered' => $base()->where('status', 'DELIVERED')->count(),
            'delayed' => $base()->delayed()->count(),
            'open_exceptions' => ShipmentException::unresolved()->whereHas('shipment', fn ($q) => $q->visibleTo($user))->count(),
            'delay_rate' => $total ? round($late / $total * 100, 1) : 0,
            'carriers' => array_values($perCarrier),
        ];
    }
}
