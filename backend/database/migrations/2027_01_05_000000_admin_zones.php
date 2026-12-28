<?php
use App\Models\Zone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const SENEGAL = [
        'Dakar' => 'Dakar,Guédiawaye,Keur Massar,Pikine,Rufisque', 'Diourbel' => 'Bambey,Diourbel,Mbacké',
        'Fatick' => 'Fatick,Foundiougne,Gossas', 'Kaffrine' => 'Birkelane,Kaffrine,Koungheul,Malem Hodar',
        'Kaolack' => 'Guinguinéo,Kaolack,Nioro du Rip', 'Kédougou' => 'Kédougou,Salémata,Saraya',
        'Kolda' => 'Kolda,Médina Yoro Foulah,Vélingara', 'Louga' => 'Kébémer,Linguère,Louga',
        'Matam' => 'Kanel,Matam,Ranérou Ferlo', 'Saint-Louis' => 'Dagana,Podor,Saint-Louis',
        'Sédhiou' => 'Bounkiling,Goudomp,Sédhiou', 'Tambacounda' => 'Bakel,Goudiry,Koumpentoum,Tambacounda',
        'Thiès' => 'Mbour,Thiès,Tivaouane', 'Ziguinchor' => 'Bignona,Oussouye,Ziguinchor',
    ];

    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->integer('value');
        });
        Schema::table('zones', fn (Blueprint $t) => $t->unsignedInteger('delivery_fee')->nullable());
        Schema::table('orders', fn (Blueprint $t) => $t->unsignedSmallInteger('delivery_commission_rate')->default(10));

        foreach (self::SENEGAL as $region => $departments) {
            $parent = Zone::firstOrCreate(['name' => $region, 'type' => 'region', 'parent_id' => null]);
            foreach (explode(',', $departments) as $name) {
                Zone::firstOrCreate(['name' => $name, 'type' => 'departement', 'parent_id' => $parent->id]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::table('zones', fn (Blueprint $t) => $t->dropColumn('delivery_fee'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('delivery_commission_rate'));
    }
};
