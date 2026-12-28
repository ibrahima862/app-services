<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_status_check');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('SENT','ACCEPTED','REFUSED','CANCELLED','RECEIVED','CHECKING','CLEANING','IRONING','CLEANED','READY','COMPLETED','EXPIRED'))");
        Schema::create('mission_releases', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('mission_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('courier_id')->constrained('users');
            $t->foreignUuid('actor_id')->constrained('users');
            $t->string('reason', 255);
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_releases');
    }
};
