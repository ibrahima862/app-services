<?php
namespace Tests\Feature;

use App\Models\{CourierProfile, Provider, User, Zone};
use App\Services\Sms;
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private object $sms;
    private string $zone;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new class implements Sms {
            public string $code = '';
            public function send(string $phone, string $message): void { $this->code = substr($message, -6); }
        };
        $this->app->instance(Sms::class, $this->sms);
        $this->zone = Zone::create(['name' => 'Thiès', 'type' => 'commune'])->id;
    }

    private function signup(string $role, string $phone, array $extra = []): string
    {
        $base = ['role' => $role, 'phone' => $phone, 'full_name' => 'Test', 'password' => 'secret-123', 'zone_id' => $this->zone];
        $this->postJson('/api/auth/register', $base + $extra)->assertCreated();
        return $this->postJson('/api/auth/verify', ['phone' => $phone, 'password' => 'secret-123', 'code' => $this->sms->code])
            ->assertOk()->json('token');
    }

    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($token);
    }

    private function admin(): string
    {
        $admin = User::create(['phone' => '+221770000000', 'full_name' => 'Admin', 'password' => 'x-very-long-pass']);
        $admin->addRole('ADMIN');
        return $admin->createToken('t')->plainTextToken;
    }

    public function test_client_signs_up_and_logs_in_with_any_phone_format(): void
    {
        $token = $this->signup('CLIENT', '77 123 45 67');
        $this->as($token)->getJson('/api/me')->assertOk()->assertJsonPath('user.phone', '+221771234567')->assertJsonMissingPath('user.password');
        $this->postJson('/api/auth/login', ['phone' => '+221771234567', 'password' => 'secret-123'])->assertOk();
        $this->assertStringStartsWith('$argon2id$', User::first()->password);
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->postJson('/api/auth/register', ['role' => 'ADMIN', 'phone' => '771234567', 'full_name' => 'X', 'password' => 'secret-123'])
            ->assertJsonValidationErrors('role');
    }

    public function test_unverified_account_cannot_log_in_and_code_locks_after_five_tries(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->postJson('/api/auth/register', ['role' => 'CLIENT', 'phone' => '771234567', 'full_name' => 'X', 'password' => 'secret-123'])->assertCreated();
        $this->postJson('/api/auth/login', ['phone' => '771234567', 'password' => 'secret-123'])->assertForbidden();
        $good = $this->sms->code;
        $payload = ['phone' => '771234567', 'password' => 'secret-123'];
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/auth/verify', $payload + ['code' => '000000'])->assertStatus(422);
        }
        $this->travel(2)->minutes();
        $this->postJson('/api/auth/verify', $payload + ['code' => $good])->assertStatus(422);
    }

    public function test_roles_are_separated(): void
    {
        $token = $this->signup('CLIENT', '771234567');
        $this->as($token)->getJson('/api/admin/pending')->assertForbidden();
        $this->as($token)->getJson('/api/pressing/me')->assertForbidden();
        $this->as($token)->patchJson('/api/livreur/availability', ['available' => true])->assertForbidden();
    }

    public function test_courier_must_be_approved_before_being_available(): void
    {
        $courier = $this->signup('LIVREUR', '781234567', ['vehicle_type' => 'moto']);
        $this->as($courier)->patchJson('/api/livreur/availability', ['available' => true])->assertForbidden();
        $id = CourierProfile::first()->id;
        \Illuminate\Support\Facades\DB::table('documents')->insert(['user_id' => CourierProfile::first()->user_id, 'type' => 'piece_identite', 'path' => 'x']);
        $this->as($this->admin())->postJson("/api/admin/couriers/$id/decision", ['decision' => 'approved'])->assertOk();
        $this->as($courier)->patchJson('/api/livreur/availability', ['available' => true])->assertOk()->assertJsonPath('available', true);
    }

    public function test_admin_validates_a_pressing_and_suspension_cuts_access(): void
    {
        $owner = $this->signup('PRESSING', '761234567', ['trade_name' => 'Pressing Test', 'address' => 'Thiès']);
        $admin = $this->admin();
        $this->as($admin)->getJson('/api/admin/pending')->assertOk()->assertJsonCount(1, 'providers');
        $id = Provider::first()->id;
        \Illuminate\Support\Facades\DB::table('documents')->insert(['user_id' => Provider::first()->owner_id, 'type' => 'justificatif', 'path' => 'x']);
        $this->as($admin)->postJson("/api/admin/providers/$id/decision", ['decision' => 'approved'])->assertJsonPath('validation_status', 'approved');
        $this->as($admin)->postJson('/api/admin/users/'.Provider::first()->owner_id.'/suspend')->assertNoContent();
        $this->as($owner)->getJson('/api/pressing/me')->assertUnauthorized();
    }

    public function test_password_reset_revokes_old_sessions(): void
    {
        $token = $this->signup('CLIENT', '771234567');
        $this->postJson('/api/auth/forgot', ['phone' => '771234567'])->assertOk();
        $this->postJson('/api/auth/reset', ['phone' => '771234567', 'code' => $this->sms->code, 'password' => 'nouveau-secret'])->assertOk();
        $this->as($token)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['phone' => '771234567', 'password' => 'nouveau-secret'])->assertOk();
    }

    public function test_attempts_are_rate_limited_per_phone(): void
    {
        foreach (range(1, 6) as $i) {
            $this->postJson('/api/auth/login', ['phone' => '771234567', 'password' => 'faux'])->assertStatus(422);
        }
        $this->postJson('/api/auth/login', ['phone' => '+221771234567', 'password' => 'faux'])->assertStatus(429);
    }
}
