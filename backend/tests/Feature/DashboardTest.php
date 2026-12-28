<?php
namespace Tests\Feature;

use App\Models\{Order, Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function user(string $role, string $phone): User
    {
        $user = User::create(['phone' => $phone, 'full_name' => $role, 'password' => 'secret-123']);
        $user->addRole($role);
        return $user;
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    public function test_figures_come_from_orders_and_are_restricted_by_role(): void
    {
        [$owner, $client, $admin] = [$this->user('PRESSING', '+221771111111'), $this->user('CLIENT', '+221772222222'), $this->user('ADMIN', '+221773333333')];
        $provider = Provider::create(['owner_id' => $owner->id, 'trade_name' => 'P', 'address' => 'Thiès',
            'zone_id' => Zone::where('type', 'departement')->first()->id]);
        Order::create(['number' => 'CMD-1', 'client_id' => $client->id, 'provider_id' => $provider->id, 'status' => 'COMPLETED',
            'inbound_mode' => 'dropoff', 'outbound_mode' => 'collect', 'subtotal' => 2000, 'delivery_fee' => 0, 'total' => 2000, 'commission_rate' => 10]);

        $this->as($owner)->getJson('/api/pressing/dashboard')->assertOk()
            ->assertJsonPath('revenue', 2000)->assertJsonPath('commissions', 200)->assertJsonPath('by_status.COMPLETED', 1);
        $this->as($admin)->getJson('/api/admin/dashboard')->assertOk()->assertJsonPath('volume', 2000)->assertJsonPath('clients', 0);
        $this->as($owner)->getJson('/api/admin/dashboard')->assertForbidden();
        $this->as($client)->getJson('/api/pressing/dashboard')->assertForbidden();
    }
}
