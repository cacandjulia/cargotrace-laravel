<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentException extends Model
{
    protected $table = 'shipment_exceptions';

    protected $fillable = ['shipment_id', 'type', 'severity', 'status', 'description', 'detected_at', 'resolved_at', 'reported_by'];

    protected function casts(): array
    {
        return ['detected_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function reporter() { return $this->belongsTo(User::class, 'reported_by'); }

    public function scopeUnresolved($q) { return $q->whereIn('status', ['OPEN', 'INVESTIGATING']); }

    public function typeLabel(): string { return config('cargotrace.exception_types')[$this->type] ?? $this->type; }
    public function severityLabel(): string { return config('cargotrace.severities')[$this->severity] ?? $this->severity; }
    public function statusLabel(): string { return config('cargotrace.exception_statuses')[$this->status] ?? $this->status; }
}
