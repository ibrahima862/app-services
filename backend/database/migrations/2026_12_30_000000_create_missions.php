<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_status_check');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('SENT','ACCEPTED','REFUSED','CANCELLED','RECEIVED'))");
        Schema::create('missions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $t->enum('leg', ['PICKUP', 'RETURN']);
            $t->enum('status', ['PUBLISHED', 'ASSIGNED', 'COLLECTED', 'DELIVERED']);
            $t->foreignUuid('courier_id')->nullable()->constrained('users');
            $t->unsignedInteger('fee');
            $t->unsignedInteger('commission');
            $t->timestamp('scheduled_at');
            $t->text('code');
            $t->unsignedSmallInteger('code_attempts')->default(0);
            $t->unsignedSmallInteger('item_count')->nullable();
            $t->unsignedSmallInteger('received_count')->nullable();
            $t->string('anomalies', 500)->nullable();
            $t->timestamps();
            $t->unique(['order_id', 'leg']);
        });
        Schema::create('applications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('mission_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('courier_id')->constrained('users');
            $t->enum('status', ['PENDING', 'ACCEPTED', 'REFUSED'])->default('PENDING');
            $t->timestamps();
            $t->unique(['mission_id', 'courier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
        Schema::dropIfExists('missions');
    }
};
