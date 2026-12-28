<?php
namespace Tests\Feature;

use App\Models\{CourierProfile, Order, Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class FulfilmentTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;
    private Zone $zone;
    private User $owner;
    private User $client;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function user(string $role): User
    {
        $user = User::create(['phone' => '+22177000000'.$this->n++, 'full_name' => $role, 'password' => 'secret-123']);
        $user->addRole($role);
        return $user;
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    private function order(string $out): Order
    {
        $this->zone = Zone::create(['name' => 'Thiès', 'type' => 'commune']);
        $this->owner = $this->user('PRESSING');
        $this->client = $this->user('CLIENT');
        $provider = Provider::create(['owner_id' => $this->owner->id, 'trade_name' => 'P', 'address' => 'Thiès', 'zone_id' => $this->zone->id]);
        return Order::create(['number' => 'CMD-1', 'client_id' => $this->client->id, 'provider_id' => $provider->id,
            'status' => 'ACCEPTED', 'inbound_mode' => 'dropoff', 'outbound_mode' => $out, 'address' => 'A',
            'subtotal' => 2000, 'delivery_fee' => $out === 'delivery' ? 1000 : 0, 'total' => 3000, 'commission_rate' => 10]);
    }

    private function clean(Order $order): void
    {
        $base = "/api/pressing/orders/$order->id";
        $this->as($this->owner)->postJson("$base/received", ['received_count' => 4])->assertOk();
        $this->as($this->owner)->postJson("$base/status", ['status' => 'READY'])->assertStatus(409);
        foreach (['CHECKING', 'CLEANING', 'IRONING', 'CLEANED', 'READY'] as $status) {
            $this->as($this->owner)->postJson("$base/status", compact('status'))->assertOk();
        }
    }

    public function test_dropoff_then_collect_at_pressing_needs_the_client_code(): void
    {
        $order = $this->order('collect');
        $this->clean($order);
        $code = $this->as($this->client)->getJson('/api/orders')->json('0.pickup_code');
        $this->assertNull($this->as($this->owner)->getJson('/api/pressing/orders')->json('0.pickup_code'));
        $url = "/api/pressing/orders/$order->id/handover";
        $this->as($this->owner)->postJson($url, ['code' => $code])->assertStatus(409);
        \App\Models\Payment::create(['order_id' => $order->id, 'method' => 'cash', 'status' => 'PENDING', 'amount' => 3000]);
        $this->as($this->owner)->postJson($url, ['code' => $code === '1111' ? '2222' : '1111'])->assertStatus(422);
        $this->as($this->owner)->postJson($url, ['code' => $code])->assertOk()->assertJsonPath('status', 'COMPLETED');
        $this->as($this->owner)->getJson('/api/account/balance')->assertJsonPath('balance', 1800 - 3000);
        $admin = $this->user('ADMIN');
        $pay = "/api/admin/users/{$this->owner->id}/settlements";
        $this->as($admin)->postJson($pay, ['amount' => 5000, 'reference' => 'R1'])->assertStatus(422);
        $this->as($admin)->postJson($pay, ['amount' => 1200, 'reference' => 'R2'])->assertOk()->assertJsonPath('balance', 0);
    }

    public function test_return_delivery_completes_the_order(): void
    {
        $order = $this->order('delivery');
        $this->clean($order);
        \App\Models\Payment::create(['order_id' => $order->id, 'method' => 'cash', 'status' => 'PENDING', 'amount' => 3000]);
        $courier = $this->user('LIVREUR');
        CourierProfile::create(['user_id' => $courier->id, 'zone_id' => $this->zone->id, 'vehicle_type' => 'moto'])
            ->forceFill(['validation_status' => 'approved', 'available' => true])->save();

        $id = $this->as($this->owner)->postJson("/api/pressing/orders/$order->id/mission", ['scheduled_at' => now()->addDay()])
            ->assertCreated()->assertJsonPath('leg', 'RETURN')->assertJsonPath('fee', 1000)->json('id');
        $this->as($courier)->postJson("/api/livreur/missions/$id/apply")->assertNoContent();
        $application = $this->as($this->owner)->getJson('/api/pressing/orders')->json('0.mission.applications.0.id');
        $this->as($this->owner)->postJson("/api/pressing/missions/$id/select", ['application_id' => $application])->assertOk();

        $code = $this->as($this->client)->getJson('/api/orders')->json('0.mission.code');
        $deliver = "/api/livreur/missions/$id/deliver";
        $this->as($courier)->postJson($deliver, ['code' => $code])->assertStatus(409);
        $this->as($this->owner)->postJson("/api/pressing/missions/$id/handover")->assertOk();
        $this->as($courier)->postJson($deliver, ['code' => $code])->assertOk();
        $this->assertSame('COMPLETED', $order->refresh()->status);
    }
}
