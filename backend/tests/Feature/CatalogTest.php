<?php
namespace Tests\Feature;

use App\Models\{Provider, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private array $item = ['name' => 'Chemise', 'price' => 500, 'delay_hours' => 48, 'active' => true];

    private function pressing(string $phone): array
    {
        $user = User::create(['phone' => $phone, 'full_name' => 'P', 'password' => 'secret-123']);
        $user->addRole('PRESSING');
        $provider = Provider::create(['owner_id' => $user->id, 'trade_name' => 'P', 'address' => 'Thiès',
            'zone_id' => Zone::create(['name' => 'Thiès', 'type' => 'commune'])->id]);
        return [$user, $provider];
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    public function test_catalogue_is_public_only_once_approved_and_hides_unavailable_items(): void
    {
        [$user, $provider] = $this->pressing('+221771111111');
        $this->as($user)->postJson('/api/pressing/services', $this->item)->assertCreated();
        $this->as($user)->postJson('/api/pressing/services', ['name' => 'Robe', 'active' => false] + $this->item)->assertCreated();
        $this->getJson("/api/pressings/$provider->id")->assertNotFound();

        $provider->forceFill(['validation_status' => 'approved'])->save();
        $this->getJson('/api/pressings')->assertJsonCount(1);
        $this->getJson("/api/pressings/$provider->id")->assertOk()->assertJsonCount(1, 'services')->assertJsonPath('services.0.price', 500);

        $user->forceFill(['status' => 'suspended'])->save();
        $this->getJson('/api/pressings')->assertJsonCount(0);
    }

    public function test_a_pressing_cannot_edit_another_catalogue(): void
    {
        [$a] = $this->pressing('+221771111111');
        [$b] = $this->pressing('+221772222222');
        $id = $this->as($a)->postJson('/api/pressing/services', $this->item)->json('id');
        $this->as($b)->putJson("/api/pressing/services/$id", ['price' => 1] + $this->item)->assertNotFound();
        $this->as($a)->putJson("/api/pressing/services/$id", ['price' => 600] + $this->item)->assertOk()->assertJsonPath('price', 600);
        $this->as($a)->postJson('/api/pressing/services', ['price' => -5] + $this->item)->assertJsonValidationErrors('price');
    }
}
