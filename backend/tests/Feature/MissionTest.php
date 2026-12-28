<?php
namespace Tests\Feature;

use App\Models\{CourierProfile, Mission, Order, Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class MissionTest extends TestCase
{
    use RefreshDatabase;

    private Zone $zone;
    private int $n = 0;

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

    private function courier(): User
    {
        $user = $this->user('LIVREUR');
        CourierProfile::create(['user_id' => $user->id, 'zone_id' => $this->zone->id, 'vehicle_type' => 'moto'])
            ->forceFill(['validation_status' => 'approved', 'available' => true])->save();
        return $user;
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    private function published(): array
    {
        $this->zone = Zone::create(['name' => 'Thiès', 'type' => 'commune']);
        $owner = $this->user('PRESSING');
        $provider = Provider::create(['owner_id' => $owner->id, 'trade_name' => 'P', 'address' => 'Thiès', 'zone_id' => $this->zone->id]);
        $client = $this->user('CLIENT');
        $order = Order::create(['number' => 'CMD-1', 'client_id' => $client->id, 'provider_id' => $provider->id,
            'status' => 'ACCEPTED', 'inbound_mode' => 'pickup', 'outbound_mode' => 'delivery', 'address' => 'Adresse privée',
            'subtotal' => 2000, 'delivery_fee' => 2000, 'total' => 4000, 'commission_rate' => 10]);
        \App\Models\Payment::create(['order_id' => $order->id, 'method' => 'cash', 'status' => 'PENDING', 'amount' => 4000]);
        $id = $this->as($owner)->postJson("/api/pressing/orders/$order->id/mission", ['scheduled_at' => now()->addDay()])
            ->assertCreated()->assertJsonPath('fee', 1000)->assertJsonPath('commission', 100)->json('id');
        return [$owner, $client, Mission::find($id)];
    }

    public function test_pickup_from_application_to_reception(): void
    {
        [$owner, $client, $mission] = $this->published();
        [$a, $b] = [$this->courier(), $this->courier()];
        foreach ([$a, $b] as $courier) {
            $list = $this->as($courier)->getJson('/api/livreur/missions/available')->assertJsonPath('0.net', 900);
            $this->assertStringNotContainsString('Adresse privée', $list->getContent());
            $this->as($courier)->postJson("/api/livreur/missions/$mission->id/apply")->assertNoContent();
        }
        $apps = collect($this->as($owner)->getJson('/api/pressing/orders')->json('0.mission.applications'));
        $select = "/api/pressing/missions/$mission->id/select";
        $this->as($owner)->postJson($select, ['application_id' => $apps->firstWhere('courier_id', $a->id)['id']])->assertOk();
        $this->as($owner)->postJson($select, ['application_id' => $apps->firstWhere('courier_id', $b->id)['id']])->assertStatus(409);
        $this->assertDatabaseHas('applications', ['courier_id' => $b->id, 'status' => 'REFUSED']);

        $this->as($b)->postJson("/api/livreur/missions/$mission->id/collect", ['code' => '1234', 'item_count' => 4])->assertNotFound();
        $code = $this->as($client)->getJson('/api/orders')->json('0.mission.code');
        $this->as($a)->getJson('/api/livreur/missions')->assertJsonPath('0.client_address', 'Adresse privée');
        $this->as($a)->postJson("/api/livreur/missions/$mission->id/collect", ['code' => $code, 'item_count' => 4])->assertOk();
        $this->as($owner)->postJson("/api/pressing/missions/$mission->id/receive", ['received_count' => 4])->assertOk();
        $this->assertSame('RECEIVED', Order::first()->status);
        $this->as($a)->getJson('/api/livreur/missions')->assertJsonPath('0.client_address', null);
    }

    public function test_code_locks_and_unavailable_courier_cannot_apply(): void
    {
        [, , $mission] = $this->published();
        $courier = $this->courier();
        $mission->update(['status' => 'ASSIGNED', 'courier_id' => $courier->id]);
        $wrong = $mission->code === '1111' ? '2222' : '1111';
        $url = "/api/livreur/missions/$mission->id/collect";
        foreach (range(1, 5) as $i) {
            $this->as($courier)->postJson($url, ['code' => $wrong, 'item_count' => 1])->assertStatus(422);
        }
        $this->as($courier)->postJson($url, ['code' => $mission->code, 'item_count' => 1])->assertStatus(429);

        $other = $this->courier();
        CourierProfile::where('user_id', $other->id)->update(['available' => false]);
        $this->as($other)->postJson("/api/livreur/missions/$mission->id/apply")->assertForbidden();
    }
}
