<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('phone', 16)->unique();
            $t->string('email')->nullable()->unique();
            $t->string('full_name');
            $t->string('password');
            $t->string('status')->default('active');
            $t->timestamp('phone_verified_at')->nullable();
            $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->enum('role', ['CLIENT', 'PRESSING', 'LIVREUR', 'ADMIN']);
            $t->primary(['user_id', 'role']);
        });
        Schema::create('phone_codes', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 16);
            $t->string('purpose', 10);
            $t->string('code_hash');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
            $t->unique(['phone', 'purpose']);
        });
        Schema::create('zones', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->enum('type', ['region', 'departement', 'commune', 'quartier']);
            $t->uuid('parent_id')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('zones', fn (Blueprint $t) => $t->foreign('parent_id')->references('id')->on('zones'));
        Schema::create('providers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('owner_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('zone_id')->constrained();
            $t->string('trade_name');
            $t->string('address');
            $t->string('validation_status')->default('pending');
            $t->timestamps();
        });
        Schema::create('courier_profiles', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignUuid('zone_id')->constrained();
            $t->string('vehicle_type');
            $t->string('plate')->nullable();
            $t->boolean('available')->default(false);
            $t->string('validation_status')->default('pending');
            $t->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->uuidMorphs('tokenable');
            $t->text('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['personal_access_tokens', 'courier_profiles', 'providers', 'zones', 'phone_codes', 'user_roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
