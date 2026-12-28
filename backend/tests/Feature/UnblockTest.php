<?php
namespace Tests\Feature;

use App\Models\{Mission, Order, Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class UnblockTest extends TestCase
{
    use RefreshDatabase;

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

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    private function order(User $owner, string $status): Order
    {
        $provider = Provider::create(['owner_id' => $owner->id, 'trade_name' => 'P', 'address' => 'Thiès',
            'zone_id' => Zone::create(['name' => 'Thiès', 'type' => 'commune'])->id]);
        return Order::create(['number' => 'CMD-1', 'client_id' => $this->user('CLIENT')->id, 'provider_id' => $provider->id,
            'status' => $status, 'inbound_mode' => 'pickup', 'outbound_mode' => 'collect', 'address' => 'A',
            'subtotal' => 2000, 'delivery_fee' => 1000, 'total' => 3000, 'commission_rate' => 10]);
    }

    public function test_courier_can_withdraw_and_admin_unlocks_a_code(): void
    {
        [$owner, $courier, $admin] = [$this->user('PRESSING'), $this->user('LIVREUR'), $this->user('ADMIN')];
        $mission = Mission::create(['order_id' => $this->order($owner, 'ACCEPTED')->id, 'leg' => 'PICKUP', 'status' => 'ASSIGNED',
            'courier_id' => $courier->id, 'fee' => 1000, 'commission' => 100, 'scheduled_at' => now()->addDay(), 'code' => '1234']);
        $mission->forceFill(['code_attempts' => 5])->save();

        $this->as($admin)->getJson('/api/admin/locked')->assertJsonCount(1);
        $this->as($admin)->postJson("/api/admin/missions/$mission->id/unlock")->assertNoContent();
        $this->assertSame(0, (int) $mission->refresh()->code_attempts);

        $url = "/api/livreur/missions/$mission->id/withdraw";
        $this->as($this->user('LIVREUR'))->postJson($url, ['reason' => 'x'])->assertNotFound();
        $this->as($courier)->postJson($url, ['reason' => 'Panne'])->assertNoContent();
        $this->assertSame('PUBLISHED', $mission->refresh()->status);
        $this->assertNull($mission->courier_id);
    }

    public function test_unanswered_order_expires(): void
    {
        config(['pricing.expire_minutes' => 720]);
        $owner = $this->user('PRESSING');
        $order = $this->order($owner, 'SENT');
        $this->travel(13)->hours();
        $this->as($owner)->postJson("/api/pressing/orders/$order->id/decision", ['decision' => 'ACCEPTED'])->assertStatus(409);
        $this->assertSame('EXPIRED', $order->refresh()->status);
    }
}
