<?php
namespace Tests\Feature;

use App\Models\{User, Zone};
use App\Services\Zones;
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function as(string $role, string $phone): static
    {
        $user = User::create(['phone' => $phone, 'full_name' => $role, 'password' => 'secret-123']);
        $user->addRole($role);
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    public function test_senegal_is_seeded_and_only_admin_changes_fees(): void
    {
        $this->assertSame(14, Zone::where('type', 'region')->count());
        $this->assertSame(46, Zone::where('type', 'departement')->count());
        $mbour = Zone::where('name', 'Mbour')->first();

        $this->as('CLIENT', '+221771111111')->putJson("/api/admin/zones/$mbour->id", ['active' => true, 'delivery_fee' => 1])->assertForbidden();
        $admin = $this->as('ADMIN', '+221772222222');
        $admin->putJson("/api/admin/zones/$mbour->id", ['active' => true, 'delivery_fee' => 1500])->assertOk();
        $commune = $admin->postJson('/api/admin/zones', ['name' => 'Saly', 'parent_id' => $mbour->id])
            ->assertCreated()->assertJsonPath('type', 'commune')->json('id');
        $this->assertSame(1500, Zones::deliveryFee($commune));
        $this->assertSame($mbour->id, Zones::department($commune));
    }
}
