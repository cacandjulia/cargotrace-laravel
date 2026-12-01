<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->string('shipment_number', 30)->unique();
            $t->foreignId('customer_id')->constrained('users');
            $t->foreignId('carrier_id')->constrained('carriers');
            $t->foreignId('origin_id')->constrained('locations');
            $t->foreignId('destination_id')->constrained('locations');
            $t->string('cargo_type');
            $t->decimal('weight_kg', 12, 2);
            $t->decimal('volume_cbm', 10, 2)->default(0);
            $t->dateTime('expected_departure');
            $t->dateTime('expected_arrival');
            $t->dateTime('estimated_arrival')->nullable();
            $t->string('status', 20)->default('CREATED')->index();
            $t->dateTime('delivered_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('expected_arrival');
        });

        Schema::create('shipment_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('description');
            $t->unsignedInteger('quantity')->default(1);
            $t->decimal('weight_kg', 12, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
