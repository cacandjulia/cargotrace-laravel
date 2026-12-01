<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes REST API: autentikasi, otorisasi per role, validasi, dan format error. */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create(['name' => ucfirst($role), 'email' => $email, 'password' => 'rahasia123', 'role' => $role]);
    }

    /** @return array{0: Carrier, 1: Location, 2: Location} */
    private function master(): array
    {
        $c = Carrier::firstOrCreate(['code' => 'TST'], ['name' => 'Test Carrier', 'active' => true]);
        $a = Location::firstOrCreate(['name' => 'A'], ['city' => 'A', 'country' => 'X', 'country_code' => 'ID', 'type' => 'port', 'latitude' => -6, 'longitude' => 106]);
        $b = Location::firstOrCreate(['name' => 'B'], ['city' => 'B', 'country' => 'Y', 'country_code' => 'SG', 'type' => 'port', 'latitude' => 1, 'longitude' => 103]);

        return [$c, $a, $b];
    }

    private function payload(User $customer): array
    {
        [$c, $a, $b] = $this->master();

        return [
            'customer_id' => $customer->id, 'carrier_id' => $c->id, 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'Elektronik', 'transport_mode' => 'sea', 'weight_kg' => 500, 'volume_cbm' => 3,
            'expected_departure' => now()->addDay()->toIso8601String(), 'expected_arrival' => now()->addDays(6)->toIso8601String(),
        ];
    }

    public function test_login_returns_token_and_rejects_wrong_password(): void
    {
        $this->user('operator', 'op@test.id');
        $this->postJson('/api/login', ['email' => 'op@test.id', 'password' => 'salah'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/login', ['email' => 'op@test.id', 'password' => 'rahasia123'])
            ->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_requests_without_token_get_401(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized();
        $this->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/shipments', [])->assertUnauthorized();
    }

    public function test_register_always_creates_customer_even_if_role_is_sent(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Budi', 'email' => 'budi@test.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin',
        ])->assertCreated();
        $this->assertSame('customer', User::where('email', 'budi@test.id')->value('role'));
    }

    public function test_customer_list_only_contains_own_shipments(): void
    {
        $c1 = $this->user('customer', 'c1@test.id');
        $c2 = $this->user('customer', 'c2@test.id');
        $p = $this->payload($c1);
        $op = $this->user('operator', 'op@test.id');
        Sanctum::actingAs($op);
        $this->postJson('/api/shipments', $p)->assertCreated();
        $this->postJson('/api/shipments', ['customer_id' => $c2->id] + $p)->assertCreated();

        Sanctum::actingAs($c1);
        $res = $this->getJson('/api/shipments')->assertOk();
        $this->assertSame(1, $res->json('meta.total'));
    }

    public function test_operator_creates_shipment_and_cost_is_estimated(): void
    {
        $op = $this->user('operator', 'op@test.id');
        $c = $this->user('customer', 'c@test.id');
        Sanctum::actingAs($op);

        $res = $this->postJson('/api/shipments', $this->payload($c))->assertCreated();
        $this->assertGreaterThan(0, $res->json('data.freight_cost_idr'));
        $this->assertSame('sea', $res->json('data.transport_mode'));
    }

    public function test_customer_cannot_create_or_delete_shipment(): void
    {
        $c = $this->user('customer', 'c@test.id');
        $s = Shipment::create($this->payload($c) + ['shipment_number' => 'SHP-T-1', 'status' => 'CREATED', 'estimated_arrival' => now()->addDays(6)]);

        Sanctum::actingAs($c);
        $this->postJson('/api/shipments', $this->payload($c))->assertForbidden();
        $this->deleteJson("/api/shipments/{$s->id}")->assertForbidden();
    }

    public function test_operator_cannot_delete_but_admin_can(): void
    {
        $c = $this->user('customer', 'c@test.id');
        $s = Shipment::create($this->payload($c) + ['shipment_number' => 'SHP-T-2', 'status' => 'CREATED', 'estimated_arrival' => now()->addDays(6)]);

        Sanctum::actingAs($this->user('operator', 'op@test.id'));
        $this->deleteJson("/api/shipments/{$s->id}")->assertForbidden();

        Sanctum::actingAs($this->user('admin', 'ad@test.id'));
        $this->deleteJson("/api/shipments/{$s->id}")->assertSuccessful();
    }

    public function test_create_shipment_validation_returns_422_json(): void
    {
        Sanctum::actingAs($this->user('operator', 'op@test.id'));
        $this->postJson('/api/shipments', [])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_id', 'carrier_id', 'origin_id', 'destination_id', 'cargo_type', 'weight_kg']);
    }

    public function test_arrival_must_be_after_departure_and_destination_differs_from_origin(): void
    {
        $c = $this->user('customer', 'c@test.id');
        Sanctum::actingAs($this->user('operator', 'op@test.id'));
        $p = $this->payload($c);

        $this->postJson('/api/shipments', ['expected_arrival' => now()->subDay()->toIso8601String()] + $p)
            ->assertStatus(422)->assertJsonValidationErrors('expected_arrival');
        $this->postJson('/api/shipments', ['destination_id' => $p['origin_id']] + $p)
            ->assertStatus(422)->assertJsonValidationErrors('destination_id');
    }

    public function test_unknown_shipment_returns_404(): void
    {
        Sanctum::actingAs($this->user('operator', 'op@test.id'));
        $this->getJson('/api/shipments/999999')->assertNotFound();
    }

    public function test_tracking_event_is_historical_and_transition_is_validated(): void
    {
        $op = $this->user('operator', 'op@test.id');
        $c = $this->user('customer', 'c@test.id');
        Sanctum::actingAs($op);
        $id = $this->postJson('/api/shipments', $this->payload($c))->json('data.id');

        $this->postJson("/api/shipments/{$id}/tracking", ['event_type' => 'IN_TRANSIT', 'occurred_at' => now()->toIso8601String()])
            ->assertStatus(422);
        $this->postJson("/api/shipments/{$id}/tracking", ['event_type' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])
            ->assertCreated();

        $count = count($this->getJson("/api/shipments/{$id}/tracking")->assertOk()->json('data'));
        $this->assertGreaterThanOrEqual(2, $count); // event CREATED lama tidak tertimpa
    }

    public function test_customer_cannot_create_carrier_but_operator_can(): void
    {
        Sanctum::actingAs($this->user('customer', 'c@test.id'));
        $this->postJson('/api/carriers', ['name' => 'Baru', 'code' => 'NEW'])->assertForbidden();

        Sanctum::actingAs($this->user('operator', 'op@test.id'));
        $this->postJson('/api/carriers', ['name' => 'Baru', 'code' => 'NEW'])->assertCreated();
        $this->postJson('/api/carriers', ['name' => 'Baru', 'code' => 'NEW'])->assertStatus(422);
    }

    public function test_logout_revokes_current_token(): void
    {
        $u = $this->user('operator', 'op@test.id');
        $token = $this->postJson('/api/login', ['email' => 'op@test.id', 'password' => 'rahasia123'])->json('token');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $u->tokens()->count());
    }

    public function test_demo_accounts_are_seeded_and_can_log_in(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        foreach (config('cargotrace.demo.accounts') as $a) {
            $this->postJson('/api/login', ['email' => $a['email'], 'password' => $a['password']])->assertOk();
        }
    }

    public function test_login_page_shows_demo_accounts_only_when_enabled(): void
    {
        config(['cargotrace.demo.enabled' => true]);
        $this->get('/login')->assertOk()->assertSee('caca@gmail.com');

        config(['cargotrace.demo.enabled' => false]);
        $this->get('/login')->assertOk()->assertDontSee('caca@gmail.com');
    }
}
