<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrackingEvent extends Model
{
    protected $fillable = ['shipment_id', 'event_type', 'occurred_at', 'location_id', 'latitude', 'longitude', 'description', 'is_exception', 'created_by'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_exception' => 'boolean',
        ];
    }

    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function label(): string
    {
        return config('cargotrace.statuses')[$this->event_type]
            ?? ['LOCATION_UPDATE' => 'Pembaruan Lokasi', 'EXCEPTION' => 'Exception'][$this->event_type]
            ?? $this->event_type;
    }
}
