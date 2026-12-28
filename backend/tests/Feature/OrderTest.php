<?php
namespace Tests\Feature;

use App\Models\{Provider, Service, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};
use Illuminate\Support\Facades\DB;

class OrderTest extends TestCase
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
        $user = User::create(['phone' => $phone, 'full_name' => 'T', 'password' => 'secret-123']);
        $user->addRole($role);
        return $user;
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    private function setting(): array
    {
        config(['pricing.delivery_fee' => 1000]);
        $owner = $this->user('PRESSING', '+221771111111');
        $provider = Provider::create(['owner_id' => $owner->id, 'trade_name' => 'P', 'address' => 'Thiès',
            'zone_id' => Zone::create(['name' => 'Thiès', 'type' => 'commune'])->id]);
        $provider->forceFill(['validation_status' => 'approved'])->save();
        $service = new Service(['category_id' => DB::table('service_categories')->value('id'),
            'name' => 'Chemise', 'price' => 500, 'delay_hours' => 48, 'active' => true]);
        $service->provider_id = $provider->id;
        $service->save();
        $payload = ['provider_id' => $provider->id, 'inbound_mode' => 'pickup', 'outbound_mode' => 'delivery',
            'address' => 'Quartier test', 'items' => [['service_id' => $service->id, 'quantity' => 4]], 'expected_total' => 4000];
        return [$owner, $this->user('CLIENT', '+221772222222'), $service, $payload];
    }

    public function test_total_is_computed_by_the_server_and_prices_are_frozen(): void
    {
        [, $client, $service, $payload] = $this->setting();
        $this->as($client)->postJson('/api/orders', ['expected_total' => 10] + $payload)->assertStatus(409);
        $this->as($client)->postJson('/api/orders', $payload)->assertCreated()->assertJsonPath('total', 4000);
        $service->update(['price' => 900]);
        $this->as($client)->getJson('/api/orders')->assertJsonPath('0.total', 4000)->assertJsonPath('0.items.0.unit_price', 500);
    }

    public function test_pressing_decides_once_and_a_reason_is_required_to_refuse(): void
    {
        [$owner, $client,, $payload] = $this->setting();
        $id = $this->as($client)->postJson('/api/orders', $payload)->json('id');
        $url = "/api/pressing/orders/$id/decision";
        $this->as($owner)->postJson($url, ['decision' => 'REFUSED'])->assertJsonValidationErrors('reason');
        $this->as($owner)->postJson($url, ['decision' => 'ACCEPTED'])->assertOk();
        $this->as($owner)->postJson($url, ['decision' => 'REFUSED', 'reason' => 'x'])->assertStatus(409);
        $this->as($client)->postJson("/api/orders/$id/cancel")->assertStatus(409);
        $this->assertSame(2, DB::table('order_status_history')->count());
    }

    public function test_orders_are_private(): void
    {
        [, $client,, $payload] = $this->setting();
        $id = $this->as($client)->postJson('/api/orders', $payload)->json('id');
        $other = $this->user('CLIENT', '+221773333333');
        $this->as($other)->getJson('/api/orders')->assertJsonCount(0);
        $this->as($other)->postJson("/api/orders/$id/cancel")->assertNotFound();
        $this->as($other)->getJson('/api/pressing/orders')->assertForbidden();
    }
}
