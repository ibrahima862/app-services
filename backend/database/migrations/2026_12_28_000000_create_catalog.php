<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('code')->unique();
            $t->string('name');
        });
        DB::table('service_categories')->insert(['id' => (string) Str::uuid7(), 'code' => 'pressing', 'name' => 'Pressing']);
        Schema::create('services', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('provider_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('category_id')->constrained('service_categories');
            $t->string('name');
            $t->string('description', 500)->nullable();
            $t->unsignedInteger('price');
            $t->unsignedSmallInteger('delay_hours');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
    }
};
