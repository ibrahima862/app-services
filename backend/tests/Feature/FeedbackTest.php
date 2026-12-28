<?php
namespace Tests\Feature;

use App\Models\{Order, Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class FeedbackTest extends TestCase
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

    public function test_only_participants_rate_a_completed_order_once_and_admin_resolves_disputes(): void
    {
        [$owner, $client, $stranger, $admin] = [$this->user('PRESSING'), $this->user('CLIENT'), $this->user('CLIENT'), $this->user('ADMIN')];
        $provider = Provider::create(['owner_id' => $owner->id, 'trade_name' => 'P', 'address' => 'Thiès',
            'zone_id' => Zone::create(['name' => 'Thiès', 'type' => 'commune'])->id]);
        $provider->forceFill(['validation_status' => 'approved'])->save();
        $order = Order::create(['number' => 'CMD-1', 'client_id' => $client->id, 'provider_id' => $provider->id,
            'status' => 'READY', 'inbound_mode' => 'dropoff', 'outbound_mode' => 'collect',
            'subtotal' => 2000, 'delivery_fee' => 0, 'total' => 2000, 'commission_rate' => 10]);
        $url = "/api/orders/$order->id/reviews";
        $review = ['target_id' => $owner->id, 'rating' => 4, 'comment' => 'Bien'];

        $this->as($client)->postJson($url, $review)->assertStatus(409);
        $order->update(['status' => 'COMPLETED']);
        $this->as($stranger)->postJson($url, $review)->assertNotFound();
        $this->as($owner)->postJson($url, $review)->assertForbidden();
        $this->as($client)->postJson($url, $review)->assertNoContent();
        $this->as($client)->postJson($url, $review)->assertStatus(409);
        $this->getJson('/api/pressings')->assertJsonPath('0.rating', 4);

        $this->as($client)->postJson("/api/orders/$order->id/disputes", ['reason' => 'Il manque une chemise'])->assertCreated();
        $id = $this->as($admin)->getJson('/api/admin/disputes')->assertJsonCount(1)->json('0.id');
        $this->as($admin)->postJson("/api/admin/disputes/$id/resolve", ['resolution' => 'Chemise retrouvée'])->assertNoContent();
        $this->as($client)->getJson("/api/orders/$order->id/feedback")->assertJsonPath('disputes.0.resolution', 'Chemise retrouvée');
    }
}
