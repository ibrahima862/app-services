<?php
namespace Tests\Feature;

use App\Models\{Order, Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class PaymentTest extends TestCase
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

    public function test_only_the_admin_confirms_a_wave_payment_before_the_mission(): void
    {
        [$owner, $client, $admin] = [$this->user('PRESSING'), $this->user('CLIENT'), $this->user('ADMIN')];
        $provider = Provider::create(['owner_id' => $owner->id, 'trade_name' => 'P', 'address' => 'Thiès',
            'zone_id' => Zone::create(['name' => 'Thiès', 'type' => 'commune'])->id]);
        $order = Order::create(['number' => 'CMD-1', 'client_id' => $client->id, 'provider_id' => $provider->id,
            'status' => 'ACCEPTED', 'inbound_mode' => 'pickup', 'outbound_mode' => 'collect', 'address' => 'A',
            'subtotal' => 2000, 'delivery_fee' => 1000, 'total' => 3000, 'commission_rate' => 10]);
        $mission = fn () => $this->as($owner)->postJson("/api/pressing/orders/$order->id/mission", ['scheduled_at' => now()->addDay()]);
        $pay = "/api/orders/$order->id/payment";

        $mission()->assertStatus(409);
        $id = $this->as($client)->postJson($pay, ['method' => 'wave', 'reference' => 'T_TEST123', 'amount' => 1])
            ->assertCreated()->assertJsonPath('amount', 3000)->assertJsonPath('status', 'DECLARED')->json('id');
        $mission()->assertStatus(409);
        $this->as($client)->postJson("/api/admin/payments/$id/decision", ['decision' => 'CONFIRMED'])->assertForbidden();
        $this->as($admin)->postJson("/api/admin/payments/$id/decision", ['decision' => 'CONFIRMED'])->assertOk();
        $mission()->assertCreated();
        $this->as($client)->postJson($pay, ['method' => 'cash'])->assertStatus(409);
    }
}
