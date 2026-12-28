<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Montant positif : la plateforme doit à la personne. Négatif : la personne doit à la plateforme.
        Schema::create('ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('user_id')->constrained();
            $t->foreignUuid('order_id')->nullable()->constrained();
            $t->enum('type', ['SHARE', 'CASH', 'PAYOUT', 'REPAYMENT']);
            $t->integer('amount');
            $t->string('key')->unique();
            $t->foreignUuid('recorded_by')->nullable()->constrained('users');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
