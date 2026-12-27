<?php
namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $region = Zone::firstOrCreate(['name' => 'Thiès', 'type' => 'region']);
        $dept = Zone::firstOrCreate(['name' => 'Thiès', 'type' => 'departement', 'parent_id' => $region->id]);
        Zone::firstOrCreate(['name' => 'Thiès', 'type' => 'commune', 'parent_id' => $dept->id]);
    }
}
