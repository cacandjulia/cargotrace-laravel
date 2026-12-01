<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrier extends Model
{
    protected $fillable = ['name', 'code', 'contact_email', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function shipments() { return $this->hasMany(Shipment::class); }
}
