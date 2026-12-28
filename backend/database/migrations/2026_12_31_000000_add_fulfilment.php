<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_status_check');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('SENT','ACCEPTED','REFUSED','CANCELLED','RECEIVED','CHECKING','CLEANING','IRONING','CLEANED','READY','COMPLETED'))");
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedSmallInteger('received_count')->nullable();
            $t->text('pickup_code')->nullable();
            $t->unsignedSmallInteger('code_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['received_count', 'pickup_code', 'code_attempts']));
    }
};
