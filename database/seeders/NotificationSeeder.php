<?php

namespace Database\Seeders;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('notifications')->truncate();
        $svc = app(NotificationService::class);

        foreach (Shipment::delayed()->get() as $s) {
            $svc->delayed($s);
        }
        foreach (ShipmentException::unresolved()->with('shipment')->get() as $e) {
            $svc->exception($e);
        }
    }
}
