<?php
namespace Tests\Feature;

use App\Models\{CourierProfile, User, Zone};
use Illuminate\Foundation\Testing\{RefreshDatabase, TestCase};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($user->createToken('t')->plainTextToken);
    }

    private function user(string $role, string $phone): User
    {
        $user = User::create(['phone' => $phone, 'full_name' => $role, 'password' => 'secret-123']);
        $user->addRole($role);
        return $user;
    }

    public function test_identity_is_required_private_and_admin_only(): void
    {
        Storage::fake('local');
        $courier = $this->user('LIVREUR', '+221771111111');
        $profile = CourierProfile::create(['user_id' => $courier->id, 'vehicle_type' => 'moto',
            'zone_id' => Zone::where('type', 'departement')->first()->id]);
        $admin = $this->user('ADMIN', '+221772222222');
        $decision = "/api/admin/couriers/$profile->id/decision";

        $this->as($admin)->postJson($decision, ['decision' => 'approved'])->assertStatus(422);
        $this->as($courier)->postJson('/api/documents', ['type' => 'piece_identite',
            'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertJsonValidationErrors('file');
        $this->as($courier)->postJson('/api/documents', ['type' => 'piece_identite',
            'file' => UploadedFile::fake()->create('cni.pdf', 100, 'application/pdf')])->assertCreated();
        $id = DB::table('documents')->value('id');
        $this->as($courier)->getJson("/api/admin/documents/$id")->assertForbidden();
        $this->as($admin)->get("/api/admin/documents/$id")->assertOk()->assertDownload('piece_identite.pdf');
        $this->as($admin)->postJson($decision, ['decision' => 'approved'])->assertOk();
    }
}
