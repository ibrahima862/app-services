<?php
namespace App\Services;

use App\Models\Zone;

class Zones
{
    /** La zone et ses parentes, de la plus précise à la région. */
    private static function chain(string $id): array
    {
        for ($chain = [], $zone = Zone::find($id); $zone && count($chain) < 4; $zone = $zone->parent_id ? Zone::find($zone->parent_id) : null) {
            $chain[] = $zone;
        }
        return $chain;
    }

    /** Pressing et livreur se rencontrent au niveau du département. */
    public static function department(string $id): string
    {
        return collect(self::chain($id))->firstWhere('type', 'departement')?->id ?? $id;
    }

    /** La zone et tout ce qu'elle contient. */
    public static function family(string $id): array
    {
        for ($all = $level = [$id]; $level = Zone::whereIn('parent_id', $level)->pluck('id')->all(); $all = [...$all, ...$level]);
        return $all;
    }

    public static function deliveryFee(string $id): int
    {
        return collect(self::chain($id))->whereNotNull('delivery_fee')->first()?->delivery_fee ?? Settings::get('delivery_fee');
    }
}
