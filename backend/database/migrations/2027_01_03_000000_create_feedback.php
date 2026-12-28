<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('order_id')->constrained();
            $t->foreignUuid('author_id')->constrained('users');
            $t->foreignUuid('target_id')->constrained('users');
            $t->unsignedSmallInteger('rating');
            $t->string('comment', 500)->nullable();
            $t->timestamp('created_at');
            $t->unique(['order_id', 'author_id', 'target_id']);
        });
        Schema::create('disputes', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('order_id')->constrained();
            $t->foreignUuid('opened_by')->constrained('users');
            $t->string('reason', 1000);
            $t->string('resolution', 1000)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('reviews');
    }
};
