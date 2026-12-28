<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('number')->unique();
            $t->foreignUuid('client_id')->constrained('users');
            $t->foreignUuid('provider_id')->constrained();
            $t->enum('status', ['SENT', 'ACCEPTED', 'REFUSED', 'CANCELLED'])->default('SENT');
            $t->enum('inbound_mode', ['pickup', 'dropoff']);
            $t->enum('outbound_mode', ['delivery', 'collect']);
            $t->string('address')->nullable();
            $t->unsignedInteger('subtotal');
            $t->unsignedInteger('delivery_fee');
            $t->unsignedInteger('total');
            $t->unsignedSmallInteger('commission_rate');
            $t->string('refusal_reason')->nullable();
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('service_id')->constrained();
            $t->string('name');
            $t->unsignedInteger('unit_price');
            $t->unsignedSmallInteger('quantity');
        });
        Schema::create('order_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $t->string('status');
            $t->foreignUuid('actor_id')->constrained('users');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
