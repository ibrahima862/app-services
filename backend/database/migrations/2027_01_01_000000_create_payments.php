<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('order_id')->unique()->constrained();
            $t->enum('method', ['wave', 'cash']);
            $t->enum('status', ['PENDING', 'DECLARED', 'CONFIRMED', 'REJECTED']);
            $t->unsignedInteger('amount');
            $t->string('reference', 60)->nullable()->unique();
            $t->foreignUuid('decided_by')->nullable()->constrained('users');
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
