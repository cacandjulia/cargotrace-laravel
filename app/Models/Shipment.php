<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = [
        'shipment_number', 'customer_id', 'carrier_id', 'origin_id', 'destination_id', 'cargo_type', 'transport_mode',
        'weight_kg', 'volume_cbm', 'freight_cost_idr', 'expected_departure', 'expected_arrival', 'estimated_arrival',
        'status', 'delivered_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'delivered_at' => 'datetime',
            'weight_kg' => 'float',
            'volume_cbm' => 'float',
            'freight_cost_idr' => 'integer',
        ];
    }

    // ---- relasi ----
    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
    public function carrier() { return $this->belongsTo(Carrier::class); }
    public function origin() { return $this->belongsTo(Location::class, 'origin_id'); }
    public function destination() { return $this->belongsTo(Location::class, 'destination_id'); }
    public function items() { return $this->hasMany(ShipmentItem::class); }
    public function events() { return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id'); }
    public function exceptions() { return $this->hasMany(ShipmentException::class)->latest('detected_at'); }

    // ---- scope ----
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->role === 'customer' ? $q->where('customer_id', $u->id) : $q;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotIn('status', ['DELIVERED', 'CANCELLED']);
    }

    /** Terlambat = masih aktif dan ETA > expected arrival. */
    public function scopeDelayed(Builder $q): Builder
    {
        return $q->active()->whereColumn('estimated_arrival', '>', 'expected_arrival');
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        if (!empty($f['q'])) {
            $s = $f['q'];
            $q->where(function ($w) use ($s) {
                $w->where('shipment_number', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%"));
            });
        }
        foreach (['status', 'carrier_id', 'origin_id', 'destination_id', 'transport_mode'] as $k) {
            if (!empty($f[$k])) {
                $q->where($k, $f[$k]);
            }
        }
        if (!empty($f['delayed'])) {
            $q->delayed();
        }
        if (!empty($f['date_from'])) {
            $q->whereDate('expected_arrival', '>=', $f['date_from']);
        }
        if (!empty($f['date_to'])) {
            $q->whereDate('expected_arrival', '<=', $f['date_to']);
        }
        $sort = in_array($f['sort'] ?? '', ['shipment_number', 'expected_arrival', 'status', 'created_at'], true) ? $f['sort'] : 'created_at';
        $dir = ($f['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $q->orderBy($sort, $dir)->orderByDesc('id');
    }

    // ---- business rules (logikanya ada di App\Services\EtaService) ----
    public function isDelayed(): bool { return app(\App\Services\EtaService::class)->isDelayed($this); }

    public function delayHours(): float { return app(\App\Services\EtaService::class)->delayHours($this); }

    public function wasLate(): bool
    {
        return $this->status === 'DELIVERED' ? $this->delayHours() > 0 : $this->isDelayed();
    }

    public static function severityFor(float $hours): ?string
    {
        return app(\App\Services\EtaService::class)->severityFor($hours);
    }

    public function severity(): ?string { return self::severityFor($this->isDelayed() ? $this->delayHours() : 0); }

    public function isAir(): bool { return $this->transport_mode === 'air'; }

    public function modeLabel(): string { return $this->isAir() ? 'Udara' : 'Laut'; }

    public function statusLabel(): string { return config('cargotrace.statuses')[$this->status] ?? $this->status; }

    public function nextStatuses(): array { return config('cargotrace.transitions')[$this->status] ?? []; }

    /** Posisi terkini = event terbaru yang punya koordinat (events harus sudah di-load atau akan di-query). */
    public function currentEvent(): ?TrackingEvent
    {
        $events = $this->relationLoaded('events') ? $this->events : $this->events()->get();

        return $events->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)->last();
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'customer' => $this->customer?->name,
            'carrier' => $this->carrier?->name,
            'origin' => $this->origin?->name,
            'destination' => $this->destination?->name,
            'cargo_type' => $this->cargo_type,
            'transport_mode' => $this->transport_mode,
            'freight_cost_idr' => $this->freight_cost_idr,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,
            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'estimated_arrival' => $this->estimated_arrival?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'is_delayed' => $this->isDelayed(),
            'delay_hours' => $this->delayHours(),
            'delay_severity' => $this->severity(),
        ];
    }
}
