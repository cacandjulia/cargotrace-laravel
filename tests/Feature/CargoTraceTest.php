<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CargoTraceTest extends TestCase
{
    use RefreshDatabase;

    private function makeShipment(User $customer, string $status = 'CREATED', array $over = []): Shipment
    {
        $carrier = Carrier::firstOrCreate(['code' => 'TST'], ['name' => 'Test Carrier', 'active' => true]);
        $a = Location::firstOrCreate(['name' => 'A'], ['city' => 'A', 'country' => 'X', 'country_code' => 'ID', 'type' => 'port', 'latitude' => -6, 'longitude' => 106]);
        $b = Location::firstOrCreate(['name' => 'B'], ['city' => 'B', 'country' => 'Y', 'country_code' => 'SG', 'type' => 'port', 'latitude' => 1, 'longitude' => 103]);

        return Shipment::create($over + [
            'shipment_number' => 'SHP-T-'.uniqid(), 'customer_id' => $customer->id, 'carrier_id' => $carrier->id,
            'origin_id' => $a->id, 'destination_id' => $b->id, 'cargo_type' => 'Tes', 'weight_kg' => 100, 'volume_cbm' => 1,
            'expected_departure' => now()->subDays(2), 'expected_arrival' => now()->addDays(2),
            'estimated_arrival' => now()->addDays(2), 'status' => $status,
        ]);
    }

    private function user(string $role, string $email): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $email, 'password' => 'rahasia123', 'role' => $role]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_valid_and_invalid_login(): void
    {
        $this->user('admin', 'caca@gmail.com');
        $this->post('/login', ['email' => 'caca@gmail.com', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'caca@gmail.com', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_customer_cannot_see_other_customers_shipment(): void
    {
        $c1 = $this->user('customer', 'c1@test.id');
        $c2 = $this->user('customer', 'c2@test.id');
        $s = $this->makeShipment($c1);

        Sanctum::actingAs($c2);
        $this->getJson("/api/shipments/{$s->id}")->assertForbidden();

        Sanctum::actingAs($c1);
        $this->getJson("/api/shipments/{$s->id}")->assertOk();
    }

    public function test_customer_cannot_add_tracking(): void
    {
        $c = $this->user('customer', 'c@test.id');
        $s = $this->makeShipment($c);
        Sanctum::actingAs($c);
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])->assertForbidden();
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $op = $this->user('operator', 'op@test.id');
        $s = $this->makeShipment($op);
        Sanctum::actingAs($op);

        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'DELIVERED', 'occurred_at' => now()->toIso8601String()])
            ->assertStatus(422)->assertJsonValidationErrors('event_type');

        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])
            ->assertCreated();
        $this->assertSame('BOOKED', $s->fresh()->status);
    }

    public function test_delay_rule_and_severity(): void
    {
        $c = $this->user('customer', 'c@test.id');
        $s = $this->makeShipment($c, 'IN_TRANSIT', ['estimated_arrival' => now()->addDays(2)->addHours(10)]);
        $s->refresh();

        $this->assertTrue($s->isDelayed());
        $this->assertEqualsWithDelta(10, $s->delayHours(), 0.2);
        $this->assertSame('MEDIUM', $s->severity());
        $this->assertSame('LOW', Shipment::severityFor(5));
        $this->assertSame('HIGH', Shipment::severityFor(30));
        $this->assertNull(Shipment::severityFor(0));
    }

    public function test_validation_error_on_shipment_create(): void
    {
        $op = $this->user('operator', 'op@test.id');
        Sanctum::actingAs($op);
        $this->postJson('/api/shipments', [])->assertStatus(422);
    }

    public function test_audit_and_user_pages_are_admin_only(): void
    {
        $admin = $this->user('admin', 'a@test.id');
        $op = $this->user('operator', 'o@test.id');

        $this->actingAs($op)->get('/audit')->assertForbidden();
        $this->actingAs($op)->get('/pengguna')->assertForbidden();
        $this->actingAs($admin)->get('/audit')->assertOk();
        $this->actingAs($admin)->get('/pengguna')->assertOk();
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->user('admin', 'a@test.id');
        $this->actingAs($admin)->patch("/pengguna/{$admin->id}", ['role' => 'customer'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_operator_can_edit_active_shipment_but_not_delivered(): void
    {
        $op = $this->user('operator', 'o@test.id');
        $c = $this->user('customer', 'c@test.id');
        $s = $this->makeShipment($c, 'BOOKED');

        $payload = [
            'carrier_id' => $s->carrier_id, 'cargo_type' => 'Tekstil', 'weight_kg' => 250, 'volume_cbm' => 3,
            'expected_departure' => now('Asia/Jakarta')->addDays(1)->format('Y-m-d\TH:i'),
            'expected_arrival' => now('Asia/Jakarta')->addDays(9)->format('Y-m-d\TH:i'),
        ];
        $this->actingAs($op)->put("/shipments/{$s->id}", $payload)->assertRedirect("/shipments/{$s->id}");
        $this->assertSame('Tekstil', $s->fresh()->cargo_type);

        $done = $this->makeShipment($c, 'DELIVERED');
        $this->actingAs($op)->put("/shipments/{$done->id}", $payload)->assertSessionHasErrors('status');
        $this->assertSame('Tes', $done->fresh()->cargo_type);
    }

    public function test_customer_cannot_edit_shipment(): void
    {
        $c = $this->user('customer', 'c@test.id');
        $s = $this->makeShipment($c, 'BOOKED');
        $this->actingAs($c)->get("/shipments/{$s->id}/edit")->assertForbidden();
    }

    public function test_exception_creates_notification_for_customer(): void
    {
        $op = $this->user('operator', 'o@test.id');
        $c = $this->user('customer', 'c@test.id');
        $s = $this->makeShipment($c, 'IN_TRANSIT');

        Sanctum::actingAs($op);
        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'WEATHER_DELAY', 'severity' => 'MEDIUM', 'description' => 'Badai'])
            ->assertCreated();

        $this->assertGreaterThanOrEqual(1, $c->unreadNotifications()->count());
        $this->assertDatabaseHas('shipment_exceptions', ['shipment_id' => $s->id, 'type' => 'WEATHER_DELAY']);
    }

    public function test_eta_service_explains_delay(): void
    {
        $c = $this->user('customer', 'c@test.id');
        $s = $this->makeShipment($c, 'IN_TRANSIT', ['estimated_arrival' => now()->addDays(2)->addHours(30)]);
        $text = app(\App\Services\EtaService::class)->explain($s->fresh());

        $this->assertStringContainsString('Tinggi', $text);
        $this->assertNull(app(\App\Services\EtaService::class)->explain($this->makeShipment($c, 'IN_TRANSIT')));
    }
}
